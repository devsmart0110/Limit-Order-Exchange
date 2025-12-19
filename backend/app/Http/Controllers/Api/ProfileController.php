<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function index(): JsonResponse
    {
        $user = Auth::user();
        
        $assets = $user->assets()->get()->map(function ($asset) {
            return [
                'symbol' => $asset->symbol,
                'amount' => (string) $asset->amount,
                'locked_amount' => (string) $asset->locked_amount,
                'available' => (string) $asset->available_amount,
            ];
        });

        return response()->json([
            'balance' => (string) $user->balance,
            'assets' => $assets,
        ]);
    }
}

