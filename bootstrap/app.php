<?php

use App\Console\Commands\AlpaOtomatisCommand;
use App\Console\Commands\CameraCaptureCommand;
use App\Console\Commands\PruneLogsCommand;
use App\Http\Middleware\JwtMiddleware;
use App\Http\Middleware\JwtTamuMiddleware;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/Api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'jwt.app' => JwtMiddleware::class,
            'jwt.tamu' => JwtTamuMiddleware::class,
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withCommands([
        CameraCaptureCommand::class,
        PruneLogsCommand::class,
        AlpaOtomatisCommand::class,
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
