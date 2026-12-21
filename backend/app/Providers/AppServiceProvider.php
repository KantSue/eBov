<?php

namespace App\Providers;

use App\Events\ProductionEnregistree;
use App\Events\RecetteEmise;
use App\Events\StockCritique;
use App\Listeners\InvaliderCacheTableauBord;
use App\Services\Crypto\Chiffrement;
use App\Services\Crypto\ChiffrementLocal;
use App\Services\Crypto\ChiffrementPython;
use App\Services\Crypto\GestionCles;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Chiffrement::class, function (): Chiffrement {
            if (config('ebov.crypto.pilote') === 'python') {
                return new ChiffrementPython(
                    rtrim((string) config('ebov.crypto.url'), '/'),
                    (int) config('ebov.crypto.timeout'),
                    config('ebov.crypto.jeton'),
                    (int) config('ebov.crypto.taille_rsa'),
                );
            }

            return new ChiffrementLocal(
                (int) config('ebov.crypto.taille_rsa'),
                config('ebov.crypto.openssl_conf'),
            );
        });

        $this->app->singleton(GestionCles::class);
    }

    public function boot(): void
    {

        Schema::defaultStringLength(191);

        $this->enregistrerEcouteurs();
    }

    private function enregistrerEcouteurs(): void
    {
        Event::listen(ProductionEnregistree::class, [InvaliderCacheTableauBord::class, 'surProduction']);
        Event::listen(RecetteEmise::class, [InvaliderCacheTableauBord::class, 'surRecette']);
        Event::listen(StockCritique::class, [InvaliderCacheTableauBord::class, 'surStock']);
    }
}
