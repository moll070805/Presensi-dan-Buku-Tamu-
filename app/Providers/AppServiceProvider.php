<?php

namespace App\Providers;

use App\Repositories\FaceRepository;
use App\Repositories\KunjunganRepository;
use App\Repositories\PesertaRepository;
use App\Repositories\TamuFaceRepository;
use App\Repositories\TamuRepository;
use App\Services\FaceService;
use App\Services\TamuService;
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
        //
    }
}
