<?php

namespace App\Jobs;

use App\Models\BitcoinPrice;
use App\Events\BitcoinPriceUpdated;
use App\Services\BitcoinPriceFetcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FetchBitcoinPrice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    /**
     * Create a new job instance.
     */
    public function __construct($payload = null)
    {
        // Job se ejecuta en cola 'bitcoin'
        $this->onQueue('bitcoin');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('FetchBitcoinPrice job started');

        // Usar el servicio centralizado que implementa failover entre fuentes
        $fetcher = app(BitcoinPriceFetcher::class);

        $data = $fetcher->fetch();

        $bitcoinPrice = BitcoinPrice::create([
            'price' => $data['price'],
            'currency' => $data['currency'],
            'source' => $data['source'],
        ]);

        Log::info("Bitcoin price saved: {$bitcoinPrice->price} USD (source: {$bitcoinPrice->source})");

        event(new BitcoinPriceUpdated($bitcoinPrice));

        Log::info('BitcoinPriceUpdated event fired');
    }

    /**
     * Número de intentos
     */
    public int $tries = 4;

    /**
     * Tiempo de retry entre intentos
     */
    public array $backoff = [60, 120, 300, 600];

    /**
     * Manejar falla del job
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('FetchBitcoinPrice job failed: ' . $exception->getMessage());
    }
}