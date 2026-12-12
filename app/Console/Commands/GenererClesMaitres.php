<?php

namespace App\Console\Commands;

use App\Services\Crypto\Chiffrement;
use Illuminate\Console\Command;

/**
 * Cree la paire RSA maitre de l'application, celle qui enferme la cle AES
 * de chaque exploitation. A lancer une fois, juste apres l'installation.
 *
 * Perdre la cle privee maitre rend toutes les colonnes chiffrees
 * definitivement illisibles : la commande refuse donc d'ecraser une paire
 * existante sans --force.
 */
class GenererClesMaitres extends Command
{
    protected $signature = 'ebov:cles-maitres {--force : Remplacer une paire existante}';

    protected $description = 'Genere la paire RSA maitre qui protege les cles des exploitations';

    public function handle(Chiffrement $chiffrement): int
    {
        $cheminPrivee = (string) config('ebov.crypto.cle_maitre_privee');
        $cheminPublique = (string) config('ebov.crypto.cle_maitre_publique');

        if (is_file($cheminPrivee) && ! $this->option('force')) {
            $this->error('Une paire maitre existe deja. Utiliser --force pour la remplacer.');
            $this->warn('Attention : les donnees chiffrees avec l\'ancienne cle deviendront illisibles.');

            return self::FAILURE;
        }

        $dossier = dirname($cheminPrivee);

        if (! is_dir($dossier)) {
            mkdir($dossier, 0700, true);
        }

        $paire = $chiffrement->genererPaireRsa();

        file_put_contents($cheminPrivee, $paire['privee']);
        file_put_contents($cheminPublique, $paire['publique']);

        // Sans effet sur Windows, mais indispensable en production Linux.
        @chmod($cheminPrivee, 0600);
        @chmod($cheminPublique, 0644);

        $this->info('Paire maitre generee.');
        $this->line('  privee   : '.$cheminPrivee);
        $this->line('  publique : '.$cheminPublique);
        $this->newLine();
        $this->warn('Sauvegarder la cle privee hors du depot. Elle n\'est pas versionnee.');

        return self::SUCCESS;
    }
}
