<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BitcoinPriceFetcher
{
    /**
     * Intenta múltiples fuentes para obtener el precio de Bitcoin.
     * Lanza excepción si todas las fuentes fallan.
     *
     * @return array
     * @throws \Exception
     */
    public function fetch(): array
    {
        $sources = [
            'coincap' => 'https://api.coincap.io/v2/assets/bitcoin',
            'coinbase' => 'https://api.coinbase.com/v2/prices/BTC-USD/spot',
            'binance' => 'https://api.binance.com/api/v3/ticker/price?symbol=BTCUSDT',
        ];

        foreach ($sources as $source => $url) {
            try {
                $response = Http::timeout(8)->get($url);

                if ($response->successful()) {
                    $data = $response->json();

                    switch ($source) {
                        case 'coincap':
                            $price = $data['data']['priceUsd'] ?? null;
                            break;
                        case 'coinbase':
                            $price = $data['data']['amount'] ?? null;
                            break;
                        case 'binance':
                            $price = $data['price'] ?? null;
                            break;
                        default:
                            $price = null;
                    }

                    if ($price !== null) {
                        Log::info("Bitcoin price fetched from {$source}: {$price} USD");

                        return [
                            'price' => (float) $price,
                            'currency' => 'USD',
                            'source' => $source,
                            'fetched_at' => now()->toDateTimeString(),
                        ];
                    }
                }
            } catch (\Exception $e) {
                Log::warning("Failed to fetch from {$source}: " . $e->getMessage());
                continue;
            }
        }

        throw new \Exception('All Bitcoin API sources failed');
    }
}
