import { DatePipe } from '@angular/common';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { LibellePipe } from '../../core/pipes/libelle-pipe';
import { ChaineIntegrite, IEtatIntegriteResponse, IRapportChaineResponse } from '../../models';
import { IntegriteService } from '../../services/integrite/integrite-service';
import { Icone } from '../../shared/icone/icone';
import { Kpi } from '../../shared/kpi/kpi';
import { Messages } from '../../shared/messages/messages';

@Component({
  imports: [DatePipe, FormsModule, Icone, Kpi, LibellePipe, Messages],
  selector: 'app-integrite',
  styleUrl: './integrite.scss',
  templateUrl: './integrite.html',
})
export class Integrite implements OnInit {
  private readonly integriteService = inject(IntegriteService);

  protected readonly etat = signal<IEtatIntegriteResponse | null>(null);
  protected readonly chargement = signal(false);
  protected readonly succes = signal<string | null>(null);
  protected readonly erreur = signal<string | null>(null);

  protected dateScellement = '';

  protected readonly chaines = computed<{ nom: string; rapport: IRapportChaineResponse }[]>(() => {
    const etat = this.etat();
    if (!etat) {
      return [];
    }
    return Object.entries(etat.chaines).map(([nom, rapport]) => ({ nom, rapport }));
  });

  protected readonly lignesControlees = computed(() =>
    this.chaines().reduce((somme, { rapport }) => somme + rapport.total, 0),
  );

  protected readonly defauts = computed(() =>
    this.chaines().reduce(
      (somme, { rapport }) => somme + rapport.lignes_modifiees.length + rapport.maillons_rompus.length,
      0,
    ),
  );

  ngOnInit(): void {
    this.charger();
  }

  protected charger(): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.integriteService.etat().subscribe({
      next: (etat) => {
        this.etat.set(etat);
        this.chargement.set(false);
      },
      error: () => {
        this.erreur.set("Impossible de vérifier l'intégrité.");
        this.chargement.set(false);
      },
    });
  }

  protected sceller(): void {
    if (!this.dateScellement) {
      return;
    }
    this.succes.set(null);
    this.erreur.set(null);
    this.integriteService.sceller({ date: this.dateScellement }).subscribe({
      next: (racine) => {
        this.succes.set(
          `Journée scellée : ${racine.nombre_feuilles} traite(s) sous la racine ${racine.racine.slice(0, 16)}…`,
        );
        this.charger();
      },
      error: (erreur: { error?: { message?: string; errors?: Record<string, string[]> } }) => {
        const details = erreur.error?.errors;
        const premier = details ? Object.values(details)[0]?.[0] : null;
        this.erreur.set(premier ?? erreur.error?.message ?? 'Scellement refusé.');
      },
    });
  }

  protected libelleChaine(nom: string): string {
    return nom as ChaineIntegrite;
  }
}
