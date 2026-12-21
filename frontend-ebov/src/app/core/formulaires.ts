import { HttpErrorResponse } from '@angular/common/http';
import { signal } from '@angular/core';
import { NgModel } from '@angular/forms';
import { IApiErrorResponse } from '../models';

export class ErreursServeur {
    private readonly parChamp = signal<Record<string, string>>({});

    readonly global = signal<string | null>(null);

    de(champ: string): string {
        return this.parChamp()[champ] ?? '';
    }

    reinitialiser(): void {
        this.parChamp.set({});
        this.global.set(null);
    }

    appliquer(erreur: HttpErrorResponse, champsAffiches: string[] = []): void {
        const corps = erreur.error as IApiErrorResponse | null;
        const details = corps?.errors ?? null;

        if (!details) {
            this.parChamp.set({});
            this.global.set(corps?.message ?? "L'enregistrement a échoué.");
            return;
        }

        const parChamp: Record<string, string> = {};
        const orphelines: string[] = [];
        for (const [champ, messages] of Object.entries(details)) {
            const message = messages.join(' ');
            if (champsAffiches.includes(champ)) {
                parChamp[champ] = message;
            } else {
                orphelines.push(message);
            }
        }
        this.parChamp.set(parChamp);
        this.global.set(orphelines.length > 0 ? orphelines.join(' ') : null);
    }
}

export function messageChamp(controle: NgModel, soumis: boolean, erreurs: ErreursServeur): string {
    const serveur = erreurs.de(controle.name);
    if (serveur) {
        return serveur;
    }
    if (!controle.errors || !(controle.touched || controle.dirty || soumis)) {
        return '';
    }
    const locales = controle.errors;
    if (locales['required']) {
        return 'Ce champ est obligatoire.';
    }
    if (locales['email']) {
        return 'Adresse email invalide.';
    }
    if (locales['min']) {
        return `Valeur minimale : ${locales['min'].min}.`;
    }
    if (locales['max']) {
        return `Valeur maximale : ${locales['max'].max}.`;
    }
    if (locales['minlength']) {
        return `Au moins ${locales['minlength'].requiredLength} caractères.`;
    }
    return 'Valeur invalide.';
}

export function champInvalide(
    controle: NgModel,
    soumis: boolean,
    erreurs: ErreursServeur,
): boolean {
    return messageChamp(controle, soumis, erreurs) !== '';
}

export function aujourdhuiIso(): string {
    const maintenant = new Date();
    const mois = `${maintenant.getMonth() + 1}`.padStart(2, '0');
    const jour = `${maintenant.getDate()}`.padStart(2, '0');
    return `${maintenant.getFullYear()}-${mois}-${jour}`;
}
