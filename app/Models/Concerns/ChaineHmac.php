<?php

namespace App\Models\Concerns;

use App\Services\Crypto\Chiffrement;
use App\Services\Crypto\GestionCles;
use Illuminate\Database\Eloquent\Model;

trait ChaineHmac
{
    protected static function bootChaineHmac(): void
    {
        static::creating(function (Model $modele): void {
            $precedente = $modele->empreintePrecedente();
            $modele->previous_hash = $precedente;
            $modele->hash = $modele->calculerEmpreinte($precedente);
        });
    }

    abstract public function donneesAChainer(): array;

    public function calculerEmpreinte(?string $precedente): string
    {
        $donnees = $this->donneesAChainer();
        ksort($donnees);
        $message = json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            .'|'.($precedente ?? 'origine');

        return app(Chiffrement::class)->empreinte($message, $this->cleChainage());
    }

    protected function cleChainage(): string
    {
        $id = $this->identifiantChaine();

        return $id === null
            ? app(GestionCles::class)->cleSysteme()
            : app(GestionCles::class)->cleAes($id);
    }

    protected function identifiantChaine(): ?int
    {
        $id = $this->getAttributes()['exploitation_id'] ?? null;

        return $id === null ? null : (int) $id;
    }

    public function empreinteEstCoherente(): bool
    {
        return hash_equals(
            (string) $this->hash,
            $this->calculerEmpreinte($this->previous_hash),
        );
    }

    protected function empreintePrecedente(): ?string
    {
        $id = $this->identifiantChaine();
        $derniere = static::withoutGlobalScopes()
            ->when($id === null,
                fn ($query) => $query->whereNull('exploitation_id'),
                fn ($query) => $query->where('exploitation_id', $id),
            )
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('hash');

        return $derniere === null ? null : (string) $derniere;
    }
}
