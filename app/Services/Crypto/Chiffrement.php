<?php

namespace App\Services\Crypto;

/**
 * Contrat des primitives cryptographiques du projet.
 *
 * Trois outils, trois questions :
 *  - le hachage repond a « les donnees ont-elles ete modifiees ? » ;
 *  - AES repond a « qui peut lire les donnees ? » ;
 *  - RSA repond a « qui a emis ce document ? ».
 *
 * Deux implementations respectent ce contrat : ChiffrementPython, qui
 * delegue au microservice FastAPI, et ChiffrementLocal, qui refait les
 * memes calculs avec openssl. Le format des messages est identique de part
 * et d'autre, ce qui rend les deux pilotes interchangeables.
 */
interface Chiffrement
{
    /**
     * Genere une cle AES-256 aleatoire, renvoyee en base64.
     */
    public function genererCleAes(): string;

    /**
     * Genere une paire RSA.
     *
     * @return array{privee: string, publique: string} PEM
     */
    public function genererPaireRsa(): array;

    /**
     * Chiffre un texte en AES-256-GCM.
     *
     * @param  string  $cleAes  cle en base64
     * @return string message « v1.<nonce>.<chiffre>.<tag> », parties en base64url
     */
    public function chiffrer(string $clair, string $cleAes): string;

    /**
     * Dechiffre un message produit par chiffrer().
     *
     * @param  string  $cleAes  cle en base64
     *
     * @throws ErreurCrypto si le tag d'authentification ne correspond pas
     */
    public function dechiffrer(string $chiffre, string $cleAes): string;

    /**
     * Enferme une cle AES dans la cle publique RSA maitre (RSA-OAEP SHA-256).
     *
     * @param  string  $cleAes  cle en base64
     * @return string enveloppe en base64
     */
    public function enveloppeCle(string $cleAes, string $pemPublique): string;

    /**
     * Ouvre une enveloppe produite par enveloppeCle().
     *
     * @return string cle AES en base64
     */
    public function ouvreEnveloppe(string $enveloppe, string $pemPrivee): string;

    /**
     * Signe un message avec une cle privee RSA.
     *
     * @return string « <algorithme>:<signature base64> », par exemple
     *                « rsa-pss-sha256:MEUCIQ... ». L'algorithme est inscrit
     *                dans la signature pour que la verification sache quoi
     *                appliquer, meme si le pilote a change depuis.
     */
    public function signer(string $message, string $pemPrivee): string;

    /**
     * Verifie une signature produite par signer().
     */
    public function verifier(string $message, string $signature, string $pemPublique): bool;

    /**
     * Empreinte HMAC-SHA256 d'un message, en hexadecimal minuscule.
     *
     * @param  string  $cle  cle en base64
     */
    public function empreinte(string $message, string $cle): string;

    /**
     * Racine de l'arbre de Merkle construit sur des empreintes hexadecimales.
     *
     * Les feuilles sont prises dans l'ordre recu ; une feuille orpheline est
     * dupliquee pour completer le niveau.
     *
     * @param  list<string>  $empreintes
     */
    public function racineMerkle(array $empreintes): string;
}
