import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { aujourdhuiIso, champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import {
    CategorieIntrant,
    IBovinResponse,
    ICampagneResponse,
    IIntrantResponse,
    IProductionResponse,
    ITraitementRequest,
    StatutCampagne,
} from '../../../models';
import { BovinService } from '../../../services/bovin/bovin-service';
import { CampagneService } from '../../../services/campagne/campagne-service';
import { IntrantService } from '../../../services/intrant/intrant-service';
import { TraitementService } from '../../../services/traitement/traitement-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, RouterLink],
  selector: 'app-traitements-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly traitementService = inject(TraitementService);
  private readonly bovinService = inject(BovinService);
  private readonly campagneService = inject(CampagneService);
  private readonly intrantService = inject(IntrantService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly bovins = signal<IBovinResponse[]>([]);
  protected readonly campagnes = signal<ICampagneResponse[]>([]);
  protected readonly intrants = signal<IIntrantResponse[]>([]);
  protected readonly productionsARisque = signal<IProductionResponse[]>([]);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected traitement: ITraitementRequest = {
    bovin_id: null,
    campagne_id: null,
    intrant_id: null,
    date: aujourdhuiIso(),
    motif: '',
    diagnostic: '',
    dose: '',
    cout: null,
    quantite_utilisee: null,
    delai_attente_jours: null,
  };

  ngOnInit(): void {
    this.bovinService.lister({ presents: true }, 1, 200).subscribe({
      next: (page) => this.bovins.set(page.data ?? []),
      error: () => this.bovins.set([]),
    });

    this.campagneService.lister(StatutCampagne.EN_COURS, undefined, 1, 100).subscribe({
      next: (page) => this.campagnes.set(page.data ?? []),
      error: () => this.campagnes.set([]),
    });

    this.intrantService.lister('', undefined, false, 1, 200).subscribe({
      next: (page) =>
        this.intrants.set(
          (page.data ?? []).filter(
            (i) =>
              i.categorie === CategorieIntrant.MEDICAMENT ||
              i.categorie === CategorieIntrant.VACCIN ||
              i.categorie === CategorieIntrant.SEMENCE,
          ),
        ),
      error: () => this.intrants.set([]),
    });

    const bovin = this.route.snapshot.queryParamMap.get('bovin');
    if (bovin) {
      this.traitement.bovin_id = Number(bovin);
    }
  }

  protected changerIntrant(): void {
    const intrant = this.intrants().find((i) => i.id === this.traitement.intrant_id);
    if (intrant?.delai_attente_lait_jours != null) {
      this.traitement.delai_attente_jours = intrant.delai_attente_lait_jours;
    }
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
    this.productionsARisque.set([]);

    this.traitementService.creer(this.traitement).subscribe({
      next: ({ productions_a_risque }) => {
        this.enregistrement.set(false);
        if (productions_a_risque.length > 0) {
          this.productionsARisque.set(productions_a_risque);
          return;
        }
        void this.router.navigate(['/traitements']);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.traitement));
      },
    });
  }
}
