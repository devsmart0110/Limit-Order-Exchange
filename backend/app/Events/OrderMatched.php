<?php

namespace App\Events;

use App\Models\Order;
use App\Models\Trade;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderMatched implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Trade $trade,
        public Order $buyOrder,
        public Order $sellOrder
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('private-user.' . $this->buyOrder->user_id),
            new Channel('private-user.' . $this->sellOrder->user_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'order.matched';
    }

    public function broadcastWith(): array
    {
        return [
            'trade' => [
                'id' => $this->trade->id,
                'symbol' => $this->trade->symbol,
                'price' => (string) $this->trade->price,
                'amount' => (string) $this->trade->amount,
                'commission' => (string) $this->trade->commission,
            ],
            'buy_order' => [
                'id' => $this->buyOrder->id,
                'user_id' => $this->buyOrder->user_id,
                'status' => $this->buyOrder->status,
                'remaining_amount' => (string) $this->buyOrder->amount,
            ],
            'sell_order' => [
                'id' => $this->sellOrder->id,
                'user_id' => $this->sellOrder->user_id,
                'status' => $this->sellOrder->status,
                'remaining_amount' => (string) $this->sellOrder->amount,
            ],
        ];
    }
}

