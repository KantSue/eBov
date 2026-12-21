import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { API } from '../../core/api';
import { AuthService } from '../../core/auth/auth-service';
import { Icone } from '../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, RouterLink],
  selector: 'app-connexion',
  styleUrl: './connexion.scss',
  templateUrl: './connexion.html',
})
export class Connexion {
  protected readonly comptesDemo = [
    {
      exploitation: 'Plateforme',
      emails: ['admin@ebov.mg'],
    },
    {
      exploitation: 'Ferme Ambatolampy',
      emails: [
        'gerant@ambatolampy.mg',
        'responsable@ambatolampy.mg',
        'trayeur@ambatolampy.mg',
        'veterinaire@ambatolampy.mg',
        'comptable@ambatolampy.mg',
      ],
    },
    {
      exploitation: 'Ferme Antsirabe',
      emails: [
        'gerant@antsirabe.mg',
        'responsable@antsirabe.mg',
        'trayeur@antsirabe.mg',
        'veterinaire@antsirabe.mg',
        'comptable@antsirabe.mg',
      ],
    },
  ];

  protected readonly motDePasseDemo = 'motdepasse';

  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected email = '';
  protected motDePasse = '';
  protected readonly chargement = signal(false);
  protected readonly erreur = signal<string | null>(null);
  protected readonly deconnecte = signal(false);
  protected readonly visible = signal(false);
  protected readonly demoOuvert = signal(false);

  constructor() {
    const route = inject(ActivatedRoute);
    if (route.snapshot.queryParamMap.has('sortie')) {
      this.deconnecte.set(true);
    }
  }

  private messageDErreur(erreur: HttpErrorResponse): string {
    if (erreur.status === 0) {
      return "Serveur injoignable. Vérifiez que l'API tourne sur " + API + '.';
    }
    if (erreur.status === 401 || erreur.status === 422) {
      return 'Identifiants incorrects.';
    }
    if (erreur.status === 429 || erreur.status === 403) {
      return erreur.error?.message ?? 'Connexion refusée.';
    }
    return erreur.error?.message ?? 'La connexion a échoué.';
  }

  protected remplir(email: string): void {
    this.email = email;
    this.motDePasse = this.motDePasseDemo;
    this.demoOuvert.set(false);
  }

  protected connexion(): void {
    if (!this.email || !this.motDePasse) {
      return;
    }
    this.chargement.set(true);
    this.erreur.set(null);
    this.deconnecte.set(false);
    this.auth.connexion({ email: this.email, password: this.motDePasse }).subscribe({
      next: () => {
        this.chargement.set(false);
        void this.router.navigate(['/tableau-bord']);
      },
      error: (erreur: HttpErrorResponse) => {
        this.chargement.set(false);
        this.erreur.set(this.messageDErreur(erreur));
      },
    });
  }
}
