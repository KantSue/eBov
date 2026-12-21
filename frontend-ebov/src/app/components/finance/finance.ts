import { DecimalPipe } from '@angular/common';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ArPipe } from '../../core/pipes/ar-pipe';
import { LibellePipe } from '../../core/pipes/libelle-pipe';
import { LitresPipe } from '../../core/pipes/litres-pipe';
import { NombrePipe } from '../../core/pipes/nombre-pipe';
import { ICoutAlimentaireResponse, ILigneClassementResponse, IMargeResponse } from '../../models';
import { FinanceService } from '../../services/finance/finance-service';
import { Badge } from '../../shared/badge/badge';
import { Icone } from '../../shared/icone/icone';
import { Kpi } from '../../shared/kpi/kpi';
import { Messages } from '../../shared/messages/messages';
import { IPeriode, Periode } from '../../shared/periode/periode';

@Component({
  imports: [ArPipe, Badge, DecimalPipe, Icone, Kpi, LibellePipe, LitresPipe, Messages, NombrePipe, Periode, RouterLink],
  selector: 'app-finance',
  styleUrl: './finance.scss',
  templateUrl: './finance.html',
})
export class Finance implements OnInit {
  private readonly financeService = inject(FinanceService);

  protected debut = '';
  protected fin = '';

  protected readonly marge = signal<IMargeResponse | null>(null);
  protected readonly categories = signal<Record<string, number>>({});
  protected readonly classement = signal<ILigneClassementResponse[]>([]);
  protected readonly alimentation = signal<ICoutAlimentaireResponse | null>(null);
  protected readonly chargement = signal(false);
  protected readonly erreur = signal<string | null>(null);

  protected readonly lignesCategories = computed(() => {
    const parCategorie = this.categories();
    const total = Object.values(parCategorie).reduce((somme, montant) => somme + montant, 0);
    return Object.entries(parCategorie)
      .map(([categorie, montant]) => ({
        categorie,
        montant,
        part: total > 0 ? Math.round((montant / total) * 100) : 0,
      }))
      .sort((a, b) => b.montant - a.montant);
  });

  ngOnInit(): void {
    this.charger();
  }

  protected changerPeriode(periode: IPeriode): void {
    this.debut = periode.debut;
    this.fin = periode.fin;
    this.charger();
  }

  protected charger(): void {
    this.chargement.set(true);
    this.erreur.set(null);
    const depuis = this.debut || undefined;
    const jusqua = this.fin || undefined;

    this.financeService.marge(depuis, jusqua).subscribe({
      next: (marge) => {
        this.marge.set(marge);
        this.chargement.set(false);
      },
      error: () => {
        this.erreur.set('Impossible de charger la marge.');
        this.chargement.set(false);
      },
    });

    this.financeService.depensesParCategorie(depuis, jusqua).subscribe({
      next: ({ categories }) => this.categories.set(categories),
      error: () => this.categories.set({}),
    });

    this.financeService.alimentation(depuis, jusqua).subscribe({
      next: (alimentation) => this.alimentation.set(alimentation),
      error: () => this.alimentation.set(null),
    });

    this.financeService.classementCampagnes(10).subscribe({
      next: ({ campagnes }) => this.classement.set(campagnes),
      error: () => this.classement.set([]),
    });
  }
}
