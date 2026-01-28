<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use App\Jobs\FetchBitcoinPrice;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->withSchedule(function (Schedule $schedule) {
        // Bitcoin price fetch cada 30 segundos
        $schedule->job(new FetchBitcoinPrice())
                 ->everyThirtySeconds()
                 ->withoutOverlapping()
                 //->onQueue('bitcoin')
                 ->name('fetch-bitcoin-price')
                 ->description('Obtener precio de Bitcoin desde API');
        
        // Alternativa: comando personalizado cada minuto
        // El comando `bitcoin:fetch` no está definido en este proyecto
        // (provocaba errores en los logs). Si necesitas un comando
        // programado, crea un Artisan command y registra su nombre aquí.
        // $schedule->command('bitcoin:fetch')
        //         ->everyMinute()
        //         ->runInBackground();
                 
        // Limpiar registros antiguos (más de 1 día)
        $schedule->call(function () {
            \App\Models\BitcoinPrice::where('created_at', '<', now()->subDay())->delete();
        })->daily();
    })->create();
