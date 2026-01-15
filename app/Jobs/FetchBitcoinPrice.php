<?php

namespace App\Jobs;

use App\Models\BitcoinPrice;
use App\Events\BitcoinPriceUpdated;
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
    
  //  public $queue = 'bitcoin';
    public $tries = 3;        // Intentos máximos
    public $backoff = 60;     // Esperar 60 segundos entre reintentos
    public $timeout = 30; 

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        // Job se ejecuta en cola 'bitcoin'
        $this->onQueue('bitcoin');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('FetchBitcoinPrice job started');
            
            // Usar CoinCap.io como fuente principal
            $response = Http::timeout(10)->get('https://api.coincap.io/v2/assets/bitcoin');
            
            if ($response->successful()) {
                $data = $response->json();
                $price = $data['data']['priceUsd'];
                
                // Guardar en base de datos
                $bitcoinPrice = BitcoinPrice::create([
                    'price' => $price,
                    'currency' => 'USD',
                    'source' => 'coincap',
                ]);
                
                Log::info("Bitcoin price saved: {$price} USD");
                
                // Disparar evento para WebSocket
                event(new BitcoinPriceUpdated($bitcoinPrice));
                
                Log::info('BitcoinPriceUpdated event fired');
            } else {
                Log::error('Failed to fetch Bitcoin price from API');
            }
            
        } catch (\Exception $e) {
            Log::error('Error in FetchBitcoinPrice job: ' . $e->getMessage());
            // Reintentar el job después de 60 segundos
            $this->release(60);
        }
    }

    /**
     * Número de intentos
     */
    public function tries(): int
    {
        return 3;
    }

    /**
     * Tiempo de retry entre intentos
     */
    public function backoff(): array
    {
        return [30, 60, 120];
    }

    /**
     * Manejar falla del job
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('FetchBitcoinPrice job failed: ' . $exception->getMessage());
    }
}