import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { aujourdhuiIso, champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import {
    ICampagneRequest,
    IUniteProductionResponse,
    StatutCampagne,
    TypeProduction,
} from '../../../models';
import { CampagneService } from '../../../services/campagne/campagne-service';
import { UniteProductionService } from '../../../services/unite-production/unite-production-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, LibellePipe, RouterLink],
  selector: 'app-campagnes-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly campagneService = inject(CampagneService);
  private readonly uniteService = inject(UniteProductionService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly typesProduction = Object.values(TypeProduction);
  protected readonly statuts = Object.values(StatutCampagne);

  protected readonly campagneId = signal<number | null>(null);
  protected readonly unites = signal<IUniteProductionResponse[]>([]);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected campagne: ICampagneRequest = this.campagneVide();

  protected readonly urlAnnulation = computed(() =>
    this.campagneId() ? ['/campagnes', this.campagneId()] : ['/campagnes'],
  );

  ngOnInit(): void {
    this.uniteService.lister(undefined, undefined, 1, 200).subscribe({
      next: (page) => this.unites.set(page.data ?? []),
      error: () => this.unites.set([]),
    });

    const id = this.route.snapshot.paramMap.get('id');
    if (!id) {
      return;
    }
    this.campagneId.set(Number(id));
    this.charger(Number(id));
  }

  private campagneVide(): ICampagneRequest {
    return {
      unite_production_id: null,
      nom: '',
      type_production: TypeProduction.LAIT,
      date_debut: aujourdhuiIso(),
      date_fin_prevue: '',
      statut: StatutCampagne.PLANIFIEE,
      objectif_litres: null,
    };
  }

  protected charger(id: number): void {
    this.campagneService.trouver(id).subscribe({
      next: (campagne) => {
        this.campagne = {
          unite_production_id: campagne.unite_production_id,
          nom: campagne.nom,
          type_production: campagne.type_production,
          date_debut: campagne.date_debut ?? '',
          date_fin_prevue: campagne.date_fin_prevue ?? '',
          statut: campagne.statut,
          objectif_litres: campagne.objectif_litres,
        };
        this.soumis.set(false);
        this.erreurs.reinitialiser();
      },
      error: () => this.erreurs.global.set('Campagne introuvable.'),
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

    const id = this.campagneId();
    const requete = id
      ? this.campagneService.modifier(id, this.campagne)
      : this.campagneService.creer(this.campagne);

    requete.subscribe({
      next: (campagne) => {
        this.enregistrement.set(false);
        void this.router.navigate(['/campagnes', campagne.id]);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.campagne));
      },
    });
  }
}
