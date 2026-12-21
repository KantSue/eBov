import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { aujourdhuiIso, champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import {
    EtatUniteProduction,
    IUniteProductionRequest,
    TypeUniteProduction,
} from '../../../models';
import { UniteProductionService } from '../../../services/unite-production/unite-production-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, LibellePipe, RouterLink],
  selector: 'app-unites-production-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly uniteService = inject(UniteProductionService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly types = Object.values(TypeUniteProduction);
  protected readonly etats = Object.values(EtatUniteProduction);

  protected readonly uniteId = signal<number | null>(null);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected unite: IUniteProductionRequest = this.uniteVide();

  protected readonly urlAnnulation = computed(() =>
    this.uniteId() ? ['/unites-production', this.uniteId()] : ['/unites-production'],
  );

  ngOnInit(): void {
    const id = this.route.snapshot.paramMap.get('id');
    if (!id) {
      return;
    }
    this.uniteId.set(Number(id));
    this.charger(Number(id));
  }

  private uniteVide(): IUniteProductionRequest {
    return {
      code: '',
      nom: '',
      type: TypeUniteProduction.ETABLE,
      capacite: null,
      superficie_ha: null,
      localisation: '',
      etat: EtatUniteProduction.ACTIVE,
      date_creation: aujourdhuiIso(),
    };
  }

  protected charger(id: number): void {
    this.uniteService.trouver(id).subscribe({
      next: (unite) => {
        this.unite = {
          code: unite.code,
          nom: unite.nom,
          type: unite.type,
          capacite: unite.capacite,
          superficie_ha: unite.superficie_ha,
          localisation: unite.localisation,
          etat: unite.etat,
          date_creation: unite.date_creation ?? '',
        };
        this.soumis.set(false);
        this.erreurs.reinitialiser();
      },
      error: () => this.erreurs.global.set('Unité introuvable.'),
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

    const id = this.uniteId();
    const requete = id
      ? this.uniteService.modifier(id, this.unite)
      : this.uniteService.creer(this.unite);

    requete.subscribe({
      next: (unite) => {
        this.enregistrement.set(false);
        void this.router.navigate(['/unites-production', unite.id]);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.unite));
      },
    });
  }
}
