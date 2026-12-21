import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { aujourdhuiIso, champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { NombrePipe } from '../../../core/pipes/nombre-pipe';
import {
    CategorieIntrant,
    IActiviteRequest,
    IBovinResponse,
    ICampagneResponse,
    IIntrantResponse,
    StatutCampagne,
    TypeActivite,
    TYPES_INDIVIDUELS,
} from '../../../models';
import { ActiviteService } from '../../../services/activite/activite-service';
import { BovinService } from '../../../services/bovin/bovin-service';
import { CampagneService } from '../../../services/campagne/campagne-service';
import { IntrantService } from '../../../services/intrant/intrant-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [ArPipe, FormsModule, Icone, LibellePipe, NombrePipe, RouterLink],
  selector: 'app-activites-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly activiteService = inject(ActiviteService);
  private readonly bovinService = inject(BovinService);
  private readonly campagneService = inject(CampagneService);
  private readonly intrantService = inject(IntrantService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  protected readonly auth = inject(AuthService);

  protected readonly types = Object.values(TypeActivite);

  protected readonly activiteId = signal<number | null>(null);
  protected readonly bovins = signal<IBovinResponse[]>([]);
  protected readonly campagnes = signal<ICampagneResponse[]>([]);
  protected readonly aliments = signal<IIntrantResponse[]>([]);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected activite: IActiviteRequest = this.activiteVide();

  protected get bovinRequis(): boolean {
    return TYPES_INDIVIDUELS.includes(this.activite.type);
  }

  protected get estAlimentation(): boolean {
    return this.activite.type === TypeActivite.ALIMENTATION;
  }

  protected get alimentChoisi(): IIntrantResponse | undefined {
    return this.aliments().find((aliment) => aliment.id === this.activite.intrant_id);
  }

  protected get coutEstime(): number | null {
    const aliment = this.alimentChoisi;
    if (!aliment || aliment.cout_unitaire_moyen === undefined || !this.activite.quantite) {
      return null;
    }
    return Math.round(this.activite.quantite * aliment.cout_unitaire_moyen);
  }

  ngOnInit(): void {
    this.bovinService.lister({ presents: true }, 1, 200).subscribe({
      next: (page) => this.bovins.set(page.data ?? []),
      error: () => this.bovins.set([]),
    });

    this.campagneService.lister(StatutCampagne.EN_COURS, undefined, 1, 100).subscribe({
      next: (page) => {
        const campagnes = page.data ?? [];
        this.campagnes.set(campagnes);
        if (campagnes.length === 1 && this.activite.campagne_id === null) {
          this.activite.campagne_id = campagnes[0].id;
        }
      },
      error: () => this.campagnes.set([]),
    });

    this.intrantService.lister('', CategorieIntrant.ALIMENT, false, 1, 100).subscribe({
      next: (page) => this.aliments.set(page.data ?? []),
      error: () => this.aliments.set([]),
    });

    const bovin = this.route.snapshot.queryParamMap.get('bovin');
    if (bovin) {
      this.activite.bovin_id = Number(bovin);
    }

    const id = this.route.snapshot.paramMap.get('id');
    if (!id) {
      return;
    }
    this.activiteId.set(Number(id));
    this.charger(Number(id));
  }

  private activiteVide(): IActiviteRequest {
    return {
      campagne_id: null,
      bovin_id: null,
      type: TypeActivite.ALIMENTATION,
      date: aujourdhuiIso(),
      description: '',
      valeur_numerique: null,
      cout: null,
      intrant_id: null,
      quantite: null,
    };
  }

  protected charger(id: number): void {
    this.activiteService.trouver(id).subscribe({
      next: (activite) => {
        this.activite = {
          campagne_id: activite.campagne_id,
          bovin_id: activite.bovin_id,
          type: activite.type,
          date: activite.date ?? '',
          description: activite.description,
          valeur_numerique: activite.valeur_numerique,
          cout: activite.cout ?? null,
          intrant_id: activite.intrant_id,
          quantite: activite.quantite,
        };
        this.soumis.set(false);
        this.erreurs.reinitialiser();
      },
      error: () => this.erreurs.global.set('Activité introuvable.'),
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

    const donnees: IActiviteRequest = this.estAlimentation
      ? { ...this.activite, cout: this.activite.intrant_id ? null : this.activite.cout }
      : { ...this.activite, intrant_id: null, quantite: null };

    const id = this.activiteId();
    const requete = id
      ? this.activiteService.modifier(id, donnees)
      : this.activiteService.creer(donnees);

    requete.subscribe({
      next: () => {
        this.enregistrement.set(false);
        void this.router.navigate(['/activites']);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.activite));
      },
    });
  }
}
