<?php

namespace App\Events;

use App\DTOs\TradeDTO;
use App\Models\Trade;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TradeExecuted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Trade $trade,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('trades.'.$this->trade->symbol),
            new PrivateChannel('user.'.$this->trade->buyer_id),
            new PrivateChannel('user.'.$this->trade->seller_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'trade.executed';
    }

    public function broadcastWith(): array
    {
        return [
            'trade' => TradeDTO::fromModel($this->trade)->toArray(),
        ];
    }
}
