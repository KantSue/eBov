import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { aujourdhuiIso, champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { CategorieDepense, ICampagneResponse, IDepenseRequest } from '../../../models';
import { CampagneService } from '../../../services/campagne/campagne-service';
import { DepenseService } from '../../../services/depense/depense-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, LibellePipe, RouterLink],
  selector: 'app-depenses-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly depenseService = inject(DepenseService);
  private readonly campagneService = inject(CampagneService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly categories = Object.values(CategorieDepense);

  protected readonly depenseId = signal<number | null>(null);
  protected readonly campagnes = signal<ICampagneResponse[]>([]);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected depense: IDepenseRequest = this.depenseVide();

  ngOnInit(): void {
    this.campagneService.lister(undefined, undefined, 1, 100).subscribe({
      next: (page) => this.campagnes.set(page.data ?? []),
      error: () => this.campagnes.set([]),
    });

    const id = this.route.snapshot.paramMap.get('id');
    if (!id) {
      return;
    }
    this.depenseId.set(Number(id));
    this.charger(Number(id));
  }

  private depenseVide(): IDepenseRequest {
    return {
      campagne_id: null,
      categorie: CategorieDepense.ALIMENTATION,
      date: aujourdhuiIso(),
      montant: null,
      description: '',
    };
  }

  protected charger(id: number): void {
    this.depenseService.trouver(id).subscribe({
      next: (depense) => {
        this.depense = {
          campagne_id: depense.campagne_id,
          categorie: depense.categorie,
          date: depense.date ?? '',
          montant: depense.montant,
          description: depense.description,
        };
        this.soumis.set(false);
        this.erreurs.reinitialiser();
      },
      error: () => this.erreurs.global.set('Dépense introuvable.'),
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

    const id = this.depenseId();
    const requete = id
      ? this.depenseService.modifier(id, this.depense)
      : this.depenseService.creer(this.depense);

    requete.subscribe({
      next: () => {
        this.enregistrement.set(false);
        void this.router.navigate(['/depenses']);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.depense));
      },
    });
  }
}
