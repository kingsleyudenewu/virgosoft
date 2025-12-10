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

class OrderMatched implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $symbol,
        public ?Trade $trade = null,
    ) {}

    public function broadcastOn(): array
    {
        $channels = [
            new Channel('orderbook.'.$this->symbol),
        ];

        // Also broadcast to both parties' private channels
        if ($this->trade) {
            $channels[] = new PrivateChannel('user.'.$this->trade->buyer_id);
            $channels[] = new PrivateChannel('user.'.$this->trade->seller_id);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'order.matched';
    }

    public function broadcastWith(): array
    {
        $data = [
            'symbol' => $this->symbol,
        ];

        if ($this->trade) {
            $data['trade'] = TradeDTO::fromModel($this->trade)->toArray();
        }

        return $data;
    }
}
