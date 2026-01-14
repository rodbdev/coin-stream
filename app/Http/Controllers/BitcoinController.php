<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BitcoinPrice;
use App\Events\BitcoinPriceUpdated;
use App\Jobs\FetchBitcoinPrice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BitcoinController extends Controller
{
    /**
     * Muestra la vista principal del precio de Bitcoin
     * Vista protegida por auth middleware
     */
    public function index()
    {
        // Obtener último precio desde cache o base de datos
        $latestPrice = Cache::remember('bitcoin_latest_price', 60, function () {
            return BitcoinPrice::latest()->first();
        });

        // Si no hay datos, obtener precio inicial
        if (!$latestPrice) {
            dispatch(new FetchBitcoinPrice());
            $latestPrice = (object) ['price' => 0, 'currency' => 'USD'];
        }

        return view('bitcoin.index', [
            'latestPrice' => $latestPrice,
        ]);
    }

    /**
     * API endpoint para obtener precio actual
     * Usado por AJAX si es necesario
     */
    public function getPrice(Request $request)
    {
        try {
            // Intentar obtener de cache primero
            $price = Cache::remember('bitcoin_current_price', 30, function () {
                return $this->fetchFromAPI();
            });

            // Guardar en base de datos
            $bitcoinPrice = BitcoinPrice::create([
                'price' => $price['price'],
                'currency' => $price['currency'],
                'source' => $price['source'],
            ]);

            // Disparar evento para WebSocket
            event(new BitcoinPriceUpdated($bitcoinPrice));

            // Disparar job para procesamiento en Redis
            FetchBitcoinPrice::dispatch($bitcoinPrice)->onQueue('bitcoin');

            return response()->json([
                'success' => true,
                'price' => $price['price'],
                'currency' => $price['currency'],
                'timestamp' => now()->toDateTimeString(),
                'source' => $price['source'],
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching Bitcoin price: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error obteniendo precio de Bitcoin',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Método para forzar actualización manual
     */
    public function forceUpdate(Request $request)
    {
        $this->authorize('forceUpdate', BitcoinPrice::class);
        
        dispatch(new FetchBitcoinPrice())->onQueue('bitcoin');
        
        return response()->json([
            'success' => true,
            'message' => 'Actualización forzada enviada a la cola'
        ]);
    }

    /**
     * Historial de precios (opcional)
     */
    public function history(Request $request)
    {
        $prices = BitcoinPrice::orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
            
        return response()->json([
            'success' => true,
            'data' => $prices
        ]);
    }

    /**
     * Método privado para conectar a APIs de Bitcoin
     * Conecta vía WebSocket simulado (HTTP polling para simplicidad inicial)
     */
    private function fetchFromAPI()
    {
        // MULTIPLES FUENTES para confiabilidad
        $sources = [
            'coincap' => 'https://api.coincap.io/v2/assets/bitcoin',
            'coinbase' => 'https://api.coinbase.com/v2/prices/BTC-USD/spot',
            'binance' => 'https://api.binance.com/api/v3/ticker/price?symbol=BTCUSDT',
        ];

        foreach ($sources as $source => $url) {
            try {
                $response = Http::timeout(5)->get($url);
                
                if ($response->successful()) {
                    $data = $response->json();
                    
                    switch ($source) {
                        case 'coincap':
                            $price = $data['data']['priceUsd'];
                            break;
                        case 'coinbase':
                            $price = $data['data']['amount'];
                            break;
                        case 'binance':
                            $price = $data['price'];
                            break;
                        default:
                            continue 2; // Continue to next source
                    }

                    Log::info("Bitcoin price fetched from {$source}: {$price} USD");
                    
                    return [
                        'price' => (float) $price,
                        'currency' => 'USD',
                        'source' => $source,
                        'fetched_at' => now()->toDateTimeString(),
                    ];
                }
            } catch (\Exception $e) {
                Log::warning("Failed to fetch from {$source}: " . $e->getMessage());
                continue;
            }
        }

        throw new \Exception('All Bitcoin API sources failed');
    }

    /**
     * Método para simular WebSocket (testing)
     */
    public function simulateWebsocket(Request $request)
    {
        $price = rand(40000, 50000) + (rand(0, 99) / 100);
        
        $bitcoinPrice = BitcoinPrice::create([
            'price' => $price,
            'currency' => 'USD',
            'source' => 'simulated',
        ]);

        event(new BitcoinPriceUpdated($bitcoinPrice));
        
        return response()->json([
            'success' => true,
            'message' => 'Precio simulado enviado via WebSocket',
            'price' => $price
        ]);
    }
}