<?php

namespace App\Listeners;

use App\Events\BitcoinPriceUpdated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class ProcessBitcoinPrice
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(BitcoinPriceUpdated $event): void
    {
        //
    }
}
