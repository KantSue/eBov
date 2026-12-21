import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../../core/auth/auth-service';
import { champInvalide, ErreursServeur, messageChamp } from '../../core/formulaires';
import { IInscriptionRequest } from '../../models';
import { Icone } from '../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, RouterLink],
  selector: 'app-inscription',
  styleUrl: './inscription.scss',
  templateUrl: './inscription.html',
})
export class Inscription {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected inscription: IInscriptionRequest = {
    exploitation_nom: '',
    exploitation_adresse: '',
    exploitation_nif: '',
    exploitation_telephone: '',
    nom: '',
    email: '',
    telephone: '',
    password: '',
    password_confirmation: '',
  };

  protected invalide(controle: NgModel): boolean {
    return champInvalide(controle, this.soumis(), this.erreurs);
  }

  protected message(controle: NgModel): string {
    return messageChamp(controle, this.soumis(), this.erreurs);
  }

  protected enregistrer(formulaire: NgForm): void {
    this.soumis.set(true);
    if (formulaire.invalid) {
      return;
    }

    this.enregistrement.set(true);
    this.erreurs.reinitialiser();

    this.auth.inscription(this.inscription).subscribe({
      next: () => {
        this.enregistrement.set(false);
        void this.router.navigate(['/tableau-bord']);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.inscription));
      },
    });
  }
}
