<?php

namespace App\Events;

use App\Models\BitcoinPrice;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BitcoinPriceUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $bitcoinPrice;
    public $timestamp;

    /**
     * Create a new event instance.
     */
    public function __construct(BitcoinPrice $bitcoinPrice)
    {
        $this->bitcoinPrice = $bitcoinPrice;
        $this->timestamp = now()->toDateTimeString();
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('bitcoin-price'), // Canal público
        ];
    }

    /**
     * Nombre del evento para el frontend
     */
    public function broadcastAs(): string
    {
        return 'price.updated';
    }

    /**
     * Datos que se enviarán al frontend
     */
    public function broadcastWith(): array
    {
        return [
            'price' => (float) $this->bitcoinPrice->price,
            'formatted_price' => number_format($this->bitcoinPrice->price, 2) . ' USD',
            'currency' => $this->bitcoinPrice->currency,
            'source' => $this->bitcoinPrice->source,
            'timestamp' => $this->bitcoinPrice->created_at->toDateTimeString(),
            'updated_at' => $this->timestamp,
        ];
    }
}