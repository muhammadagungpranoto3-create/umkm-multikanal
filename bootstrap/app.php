<?php

use App\Http\Middleware\CekAkses;
use App\Http\Middleware\CekLogin;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'login' => CekLogin::class,
            'akses' => CekAkses::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Pesan dari trigger/prosedur MySQL (SQLSTATE 45000), mis. "Stok tidak mencukupi"
        $exceptions->render(function (QueryException $e, Request $request) {
            $state = $e->errorInfo[0] ?? '';

            if ($state === '45000') {
                return back()->withInput()->with('galat', $e->errorInfo[2]);
            }
            if ($state === '23000') {
                return back()->withInput()->with('galat', 'Data tidak dapat disimpan karena duplikat atau masih terkait data lain.');
            }
        });
    })->create();
