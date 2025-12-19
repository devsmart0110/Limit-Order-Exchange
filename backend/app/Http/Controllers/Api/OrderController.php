<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderMatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(
        private OrderMatchingService $matchingService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Order::query()
            ->where('status', Order::STATUS_OPEN)
            ->orderBy('price', 'asc')
            ->orderBy('created_at', 'asc');

        if ($request->has('symbol')) {
            $query->where('symbol', $request->input('symbol'));
        }

        $orders = $query->get()->map(function ($order) {
            return [
                'id' => $order->id,
                'user_id' => $order->user_id,
                'symbol' => $order->symbol,
                'side' => $order->side,
                'price' => (string) $order->price,
                'amount' => (string) $order->amount,
                'status' => $order->status,
                'created_at' => $order->created_at->toISOString(),
            ];
        });

        return response()->json($orders);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'symbol' => ['required', 'string', 'in:BTC,ETH'],
            'side' => ['required', 'string', 'in:buy,sell'],
            'price' => ['required', 'numeric', 'min:0.00000001'],
            'amount' => ['required', 'numeric', 'min:0.00000001'],
        ]);

        $user = Auth::user();

        try {
            DB::beginTransaction();

            if ($validated['side'] === 'buy') {
                $requiredBalance = $validated['amount'] * $validated['price'];
                
                if ($user->balance < $requiredBalance) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Insufficient balance',
                    ], 400);
                }

                $user->balance -= $requiredBalance;
                $user->save();
            } else {
                $asset = $user->assets()->where('symbol', $validated['symbol'])->first();
                
                if (!$asset || $asset->amount < $validated['amount']) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Insufficient asset amount',
                    ], 400);
                }

                $asset->locked_amount += $validated['amount'];
                $asset->save();
            }

            $order = Order::create([
                'user_id' => $user->id,
                'symbol' => $validated['symbol'],
                'side' => $validated['side'],
                'price' => $validated['price'],
                'amount' => $validated['amount'],
                'status' => Order::STATUS_OPEN,
            ]);

            DB::commit();

            // Attempt to match the order
            $this->matchingService->matchOrder($order);

            return response()->json([
                'message' => 'Order placed successfully',
                'order' => [
                    'id' => $order->id,
                    'symbol' => $order->symbol,
                    'side' => $order->side,
                    'price' => (string) $order->price,
                    'amount' => (string) $order->amount,
                    'status' => $order->status,
                ],
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to place order: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function cancel(int $id): JsonResponse
    {
        $user = Auth::user();

        try {
            DB::beginTransaction();

            $order = Order::where('id', $id)
                ->where('user_id', $user->id)
                ->where('status', Order::STATUS_OPEN)
                ->lockForUpdate()
                ->first();

            if (!$order) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Order not found or cannot be cancelled',
                ], 404);
            }

            if ($order->side === 'buy') {
                $refundAmount = $order->amount * $order->price;
                $user->balance += $refundAmount;
                $user->save();
            } else {
                $asset = $user->assets()
                    ->where('symbol', $order->symbol)
                    ->lockForUpdate()
                    ->first();
                
                if ($asset) {
                    $asset->locked_amount -= $order->amount;
                    $asset->save();
                }
            }

            $order->status = Order::STATUS_CANCELLED;
            $order->save();

            DB::commit();

            return response()->json([
                'message' => 'Order cancelled successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to cancel order: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function userOrders(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        $query = $user->orders()->orderBy('created_at', 'desc');

        if ($request->has('symbol')) {
            $query->where('symbol', $request->input('symbol'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->get()->map(function ($order) {
            return [
                'id' => $order->id,
                'symbol' => $order->symbol,
                'side' => $order->side,
                'price' => (string) $order->price,
                'amount' => (string) $order->amount,
                'status' => $order->status,
                'created_at' => $order->created_at->toISOString(),
            ];
        });

        return response()->json($orders);
    }
}

