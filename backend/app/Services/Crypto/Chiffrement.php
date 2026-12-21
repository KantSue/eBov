<?php

namespace App\Services\Crypto;

interface Chiffrement
{
    public function genererCleAes(): string;

    public function genererPaireRsa(): array;

    public function chiffrer(string $clair, string $cleAes): string;

    public function dechiffrer(string $chiffre, string $cleAes): string;

    public function enveloppeCle(string $cleAes, string $pemPublique): string;

    public function ouvreEnveloppe(string $enveloppe, string $pemPrivee): string;

    public function signer(string $message, string $pemPrivee): string;

    public function verifier(string $message, string $signature, string $pemPublique): bool;

    public function empreinte(string $message, string $cle): string;

    public function racineMerkle(array $empreintes): string;
}
