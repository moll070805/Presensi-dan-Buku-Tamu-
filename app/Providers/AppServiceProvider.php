<?php

namespace App\Providers;

use App\Repositories\FaceRepository;
use App\Repositories\KunjunganRepository;
use App\Repositories\PesertaRepository;
use App\Repositories\TamuFaceRepository;
use App\Repositories\TamuRepository;
use App\Services\FaceService;
use App\Services\TamuService;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FaceService::class, function ($app) {
            return new FaceService(
                $app->make(FaceRepository::class),
                $app->make(PesertaRepository::class),
                $app->make(TamuFaceRepository::class),
                $app->make(TamuRepository::class)
            );
        });
        $this->app->bind(TamuService::class, function ($app) {
            return new TamuService(
                $app->make(TamuRepository::class),
                $app->make(KunjunganRepository::class),
                $app->make(FaceService::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Production assets must be same-origin relative URLs so they load
        // through localhost AND the Cloudflare Tunnel origin alike.
        // (Dev mode with the `hot` file keeps the Vite dev-server URLs.)
        if (! file_exists(public_path('hot'))) {
            Vite::createAssetPathsUsing(
                fn (string $path, ?bool $secure = null): string => '/'.ltrim($path, '/')
            );

            // asset() must also stay relative to the current origin in production.
            $this->app->extend('url', function ($url, $app) {
                return new class($app['router']->getRoutes(), $app['request']) extends UrlGenerator
                {
                    public function asset($path, $secure = null)
                    {
                        return '/'.ltrim($path, '/');
                    }
                };
            });
        }
    }
}
