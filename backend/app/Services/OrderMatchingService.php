<?php

namespace App\Services;

use App\Events\OrderMatched;
use App\Models\Order;
use App\Models\Trade;
use Illuminate\Support\Facades\DB;

class OrderMatchingService
{
    private const COMMISSION_RATE = 0.015; // 1.5%

    public function matchOrder(Order $newOrder): ?Trade
    {
        if (!$newOrder->isOpen()) {
            return null;
        }

        return DB::transaction(function () use ($newOrder) {
            $counterOrder = $this->findMatchingOrder($newOrder);

            if (!$counterOrder) {
                return null;
            }

            return $this->executeMatch($newOrder, $counterOrder);
        });
    }

    private function findMatchingOrder(Order $order): ?Order
    {
        $query = Order::query()
            ->where('status', Order::STATUS_OPEN)
            ->where('symbol', $order->symbol)
            ->where('id', '!=', $order->id)
            ->lockForUpdate();

        if ($order->side === 'buy') {
            $query->where('side', 'sell')
                ->where('price', '<=', $order->price)
                ->orderBy('price', 'asc')
                ->orderBy('created_at', 'asc');
        } else {
            $query->where('side', 'buy')
                ->where('price', '>=', $order->price)
                ->orderBy('price', 'desc')
                ->orderBy('created_at', 'asc');
        }

        return $query->first();
    }

    private function executeMatch(Order $order1, Order $order2): Trade
    {
        // Determine which is buy and which is sell
        $buyOrder = $order1->side === 'buy' ? $order1 : $order2;
        $sellOrder = $order1->side === 'sell' ? $order1 : $order2;

        // Use the sell order price (maker price)
        $matchPrice = $sellOrder->price;
        $matchAmount = min($order1->amount, $order2->amount);
        $matchValue = $matchAmount * $matchPrice;
        $commission = $matchValue * self::COMMISSION_RATE;

        // Lock both orders for update
        $buyOrder = Order::lockForUpdate()->find($buyOrder->id);
        $sellOrder = Order::lockForUpdate()->find($sellOrder->id);

        // Verify both orders are still open
        if (!$buyOrder->isOpen() || !$sellOrder->isOpen()) {
            throw new \Exception('One or both orders are no longer open');
        }

        // Verify amounts are still sufficient
        if ($buyOrder->amount < $matchAmount || $sellOrder->amount < $matchAmount) {
            throw new \Exception('Insufficient order amounts');
        }

        // Update buyer: receive asset, pay USD (already locked), pay commission
        $buyer = $buyOrder->user;
        $buyer = \App\Models\User::lockForUpdate()->find($buyer->id);
        
        // Use firstOrCreate with lock to handle race conditions
        $buyerAsset = \App\Models\Asset::lockForUpdate()
            ->where('user_id', $buyer->id)
            ->where('symbol', $buyOrder->symbol)
            ->first();
        
        if (!$buyerAsset) {
            // Create if doesn't exist (within transaction, so safe)
            $buyerAsset = new \App\Models\Asset([
                'user_id' => $buyer->id,
                'symbol' => $buyOrder->symbol,
                'amount' => 0,
                'locked_amount' => 0,
            ]);
            $buyerAsset->save();
            // Re-fetch with lock
            $buyerAsset = \App\Models\Asset::lockForUpdate()->find($buyerAsset->id);
        }
        
        $buyerAsset->amount += $matchAmount;
        $buyerAsset->save();

        // Refund unused locked USD
        $lockedUsd = $buyOrder->amount * $buyOrder->price;
        $usedUsd = $matchAmount * $matchPrice;
        $refundUsd = $lockedUsd - $usedUsd;
        $buyer->balance += $refundUsd - $commission;
        $buyer->save();

        // Update seller: receive USD, release locked asset
        $seller = $sellOrder->user;
        $seller = \App\Models\User::lockForUpdate()->find($seller->id);
        
        $sellerAsset = \App\Models\Asset::lockForUpdate()
            ->where('user_id', $seller->id)
            ->where('symbol', $sellOrder->symbol)
            ->first();
        
        if ($sellerAsset) {
            $sellerAsset->locked_amount -= $matchAmount;
            $sellerAsset->save();
        }

        $seller->balance += $matchValue;
        $seller->save();

        // Update orders
        $buyOrder->amount -= $matchAmount;
        $sellOrder->amount -= $matchAmount;

        if ($buyOrder->amount <= 0) {
            $buyOrder->status = Order::STATUS_FILLED;
        }
        if ($sellOrder->amount <= 0) {
            $sellOrder->status = Order::STATUS_FILLED;
        }

        $buyOrder->save();
        $sellOrder->save();

        // Create trade record
        $trade = Trade::create([
            'buy_order_id' => $buyOrder->id,
            'sell_order_id' => $sellOrder->id,
            'symbol' => $buyOrder->symbol,
            'price' => $matchPrice,
            'amount' => $matchAmount,
            'commission' => $commission,
        ]);

        // Broadcast event
        event(new OrderMatched($trade, $buyOrder, $sellOrder));

        return $trade;
    }
}

