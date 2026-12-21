import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { IEquipeRequest, Role, ROLES_ASSIGNABLES } from '../../../models';
import { EquipeService } from '../../../services/equipe/equipe-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, LibellePipe, RouterLink],
  selector: 'app-equipe-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly equipeService = inject(EquipeService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly roles = ROLES_ASSIGNABLES;

  protected readonly membreId = signal<number | null>(null);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected membre: IEquipeRequest = this.membreVide();

  ngOnInit(): void {
    const id = this.route.snapshot.paramMap.get('id');
    if (!id) {
      return;
    }
    this.membreId.set(Number(id));
    this.charger(Number(id));
  }

  private membreVide(): IEquipeRequest {
    return {
      nom: '',
      email: '',
      telephone: '',
      role: Role.TRAYEUR,
      actif: true,
      password: '',
      password_confirmation: '',
    };
  }

  protected charger(id: number): void {
    this.equipeService.trouver(id).subscribe({
      next: (membre) => {
        this.membre = {
          nom: membre.nom,
          email: membre.email,
          telephone: membre.telephone ?? '',
          role: membre.role,
          actif: membre.actif,
          password: '',
          password_confirmation: '',
        };
        this.soumis.set(false);
        this.erreurs.reinitialiser();
      },
      error: () => this.erreurs.global.set('Compte introuvable.'),
    });
  }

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

    const id = this.membreId();
    const donnees: Partial<IEquipeRequest> = { ...this.membre };
    if (id && !this.membre.password) {
      delete donnees.password;
      delete donnees.password_confirmation;
    }

    const requete = id
      ? this.equipeService.modifier(id, donnees)
      : this.equipeService.creer(this.membre);

    requete.subscribe({
      next: () => {
        this.enregistrement.set(false);
        void this.router.navigate(['/equipe']);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.membre));
      },
    });
  }
}
