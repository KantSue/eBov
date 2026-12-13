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
use App\Services\ML\ClientPrevision;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Le pilote de chiffrement est choisi par la configuration : « python »
     * pour le microservice de reference, « local » pour openssl. Le reste de
     * l'application ne connait que l'interface Chiffrement et ignore lequel
     * des deux repond.
     */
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

        $this->app->singleton(ClientPrevision::class, fn (): ClientPrevision => new ClientPrevision(
            (bool) config('ebov.ml.actif'),
            rtrim((string) config('ebov.ml.url'), '/'),
            (int) config('ebov.ml.timeout'),
            config('ebov.ml.jeton'),
        ));
    }

    public function boot(): void
    {
        // MySQL anterieur a 5.7.7 limite la longueur des index.
        Schema::defaultStringLength(191);

        $this->enregistrerEcouteurs();
    }

    /**
     * Laravel decouvre seul les listeners dont la methode s'appelle handle.
     * InvaliderCacheTableauBord en expose trois, une par evenement : elle
     * doit donc etre branchee explicitement.
     */
    private function enregistrerEcouteurs(): void
    {
        Event::listen(ProductionEnregistree::class, [InvaliderCacheTableauBord::class, 'surProduction']);
        Event::listen(RecetteEmise::class, [InvaliderCacheTableauBord::class, 'surRecette']);
        Event::listen(StockCritique::class, [InvaliderCacheTableauBord::class, 'surStock']);
    }
}
