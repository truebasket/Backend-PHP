<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WebsocketTestEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $channelName,
        public array $payload
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('ws-test.' . $this->channelName),
        ];
    }

    public function broadcastAs(): string
    {
        return 'backend.test.message';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
