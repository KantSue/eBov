import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { aujourdhuiIso, champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import {
    IBovinResponse,
    ICampagneResponse,
    IProductionRequest,
    MomentTraite,
    StatutCampagne,
} from '../../../models';
import { BovinService } from '../../../services/bovin/bovin-service';
import { CampagneService } from '../../../services/campagne/campagne-service';
import { ProductionService } from '../../../services/production/production-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, LibellePipe, RouterLink],
  selector: 'app-productions-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly productionService = inject(ProductionService);
  private readonly bovinService = inject(BovinService);
  private readonly campagneService = inject(CampagneService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly moments = Object.values(MomentTraite);

  protected readonly bovins = signal<IBovinResponse[]>([]);
  protected readonly campagnes = signal<ICampagneResponse[]>([]);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected production: IProductionRequest = {
    campagne_id: null,
    bovin_id: null,
    date: aujourdhuiIso(),
    moment: new Date().getHours() < 14 ? MomentTraite.MATIN : MomentTraite.SOIR,
    litres: null,
    taux_matiere_grasse: null,
    taux_proteine: null,
  };

  ngOnInit(): void {
    this.bovinService.lister({ en_lactation: true, presents: true }, 1, 200).subscribe({
      next: (page) => this.bovins.set(page.data ?? []),
      error: () => this.bovins.set([]),
    });

    this.campagneService.lister(StatutCampagne.EN_COURS, undefined, 1, 100).subscribe({
      next: (page) => {
        const campagnes = page.data ?? [];
        this.campagnes.set(campagnes);
        if (campagnes.length === 1) {
          this.production.campagne_id = campagnes[0].id;
        }
      },
      error: () => this.campagnes.set([]),
    });

    const bovin = this.route.snapshot.queryParamMap.get('bovin');
    if (bovin) {
      this.production.bovin_id = Number(bovin);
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

    this.productionService.creer(this.production).subscribe({
      next: () => {
        this.enregistrement.set(false);
        void this.router.navigate(['/productions'], {
          queryParams: { date: this.production.date },
        });
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.production));
      },
    });
  }
}
