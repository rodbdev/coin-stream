<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BitcoinPrice;
use App\Events\BitcoinPriceUpdated;
use App\Jobs\FetchBitcoinPrice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\BitcoinPriceFetcher;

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
                return app(BitcoinPriceFetcher::class)->fetch();
            });

            // Guardar en base de datos
            $bitcoinPrice = BitcoinPrice::create([
                'price' => $price['price'],
                'currency' => $price['currency'],
                'source' => $price['source'],
            ]);

            // Disparar evento para WebSocket
            event(new BitcoinPriceUpdated($bitcoinPrice));

            // Disparar job para procesamiento en Redis (compatibilidad: job acepta payload opcional)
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

    // fetchFromAPI logic moved to App\Services\BitcoinPriceFetcher

}