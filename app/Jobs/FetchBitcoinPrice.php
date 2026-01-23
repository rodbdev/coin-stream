<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FetchBitcoinPrice implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue('bitcoin');
    }

    public function handle(): void
    {
        Log::info('🔄 Iniciando FetchBitcoinPriceJob...');
        
        // APIS que SÍ funcionan (sin CoinCap)
        $apis = [
            'coinbase' => fn() => $this->fetchCoinbase(),
            'binance' => fn() => $this->fetchBinance(),
            'coingecko' => fn() => $this->fetchCoinGecko(),
        ];
        
        foreach ($apis as $source => $fetcher) {
            try {
                Log::info("🔍 Intentando API: {$source}");
                $price = $fetcher();
                
                if ($price !== null) {
                    $this->saveAndBroadcast($price, $source);
                    return;
                }
            } catch (\Exception $e) {
                Log::warning("⚠️ {$source} falló: " . $e->getMessage());
                continue;
            }
        }
        
        Log::error('💥 Todas las APIs fallaron');
    }
    
    private function fetchCoinbase(): ?float
    {
        $response = Http::timeout(5)
            ->get('https://api.coinbase.com/v2/prices/BTC-USD/spot');
            
        if ($response->successful()) {
            $data = $response->json();
            return (float) $data['data']['amount'];
        }
        
        return null;
    }
    
    private function fetchBinance(): ?float
    {
        $response = Http::timeout(5)
            ->get('https://api.binance.com/api/v3/ticker/price?symbol=BTCUSDT');
            
        if ($response->successful()) {
            $data = $response->json();
            return (float) $data['price'];
        }
        
        return null;
    }
    
    private function fetchCoinGecko(): ?float
    {
        $response = Http::timeout(5)
            ->get('https://api.coingecko.com/api/v3/simple/price?ids=bitcoin&vs_currencies=usd');
            
        if ($response->successful()) {
            $data = $response->json();
            return (float) $data['bitcoin']['usd'];
        }
        
        return null;
    }
    
    private function saveAndBroadcast(float $price, string $source): void
    {
        $bitcoinPrice = \App\Models\BitcoinPrice::create([
            'price' => $price,
            'currency' => 'USD',
            'source' => $source,
        ]);
        
        Log::info("✅ Precio obtenido: \${$price} USD desde {$source}");
        
        // Disparar evento WebSocket
        event(new \App\Events\BitcoinPriceUpdated($bitcoinPrice));
        Log::info('📡 Evento WebSocket enviado');
    }
    
    public function retryUntil(): \DateTime
    {
        return now()->addMinutes(10);
    }
}