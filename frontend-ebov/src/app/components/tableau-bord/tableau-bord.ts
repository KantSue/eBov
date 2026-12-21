import { DatePipe, formatDate } from '@angular/common';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../core/auth/auth-service';
import { formatAr, formatLitres, formatNombre, libelleDe } from '../../core/libelles';
import { LibellePipe } from '../../core/pipes/libelle-pipe';
import { ArPipe } from '../../core/pipes/ar-pipe';
import { ITableauBordResponse } from '../../models';
import { TableauBordService } from '../../services/tableau-bord/tableau-bord-service';
import { GraphiqueAnneau, IPartAnneau } from '../../shared/graphique-anneau/graphique-anneau';
import { GraphiqueColonnes, IColonne, ISerieColonnes } from '../../shared/graphique-colonnes/graphique-colonnes';
import { Icone } from '../../shared/icone/icone';
import { Kpi } from '../../shared/kpi/kpi';
import { Messages } from '../../shared/messages/messages';

@Component({
  imports: [ArPipe, DatePipe, GraphiqueAnneau, GraphiqueColonnes, Icone, Kpi, LibellePipe, Messages, RouterLink],
  selector: 'app-tableau-bord',
  styleUrl: './tableau-bord.scss',
  templateUrl: './tableau-bord.html',
})
export class TableauBord implements OnInit {
  private readonly tableauBordService = inject(TableauBordService);
  protected readonly auth = inject(AuthService);

  protected readonly donnees = signal<ITableauBordResponse | null>(null);
  protected readonly chargement = signal(false);
  protected readonly erreur = signal<string | null>(null);

  protected readonly categories = computed(() => {
    const parCategorie = this.donnees()?.depenses_par_categorie ?? {};
    const total = Object.values(parCategorie).reduce((somme, montant) => somme + montant, 0);
    return Object.entries(parCategorie)
      .map(([categorie, montant]) => ({
        categorie,
        montant,
        part: total > 0 ? Math.round((montant / total) * 100) : 0,
      }))
      .sort((a, b) => b.montant - a.montant);
  });

  protected readonly seriesProduction: ISerieColonnes[] = [
    { nom: 'Lait collectable', couleur: 'var(--vert)' },
    { nom: 'Lait écarté', couleur: 'var(--ambre)' },
  ];

  protected readonly colonnesProduction = computed<IColonne[]>(() =>
    (this.donnees()?.production_quotidienne ?? []).map((jour) => ({
      libelle: formatDate(jour.date, 'dd/MM', 'en-US'),
      valeurs: [jour.litres_collectables, jour.litres_ecartes],
    })),
  );

  protected readonly partsTroupeau = computed<IPartAnneau[]>(() => {
    const troupeau = this.donnees()?.troupeau;
    if (!troupeau) {
      return [];
    }
    const autres = Math.max(troupeau.effectif - troupeau.en_lactation - troupeau.gestantes - troupeau.veaux, 0);
    return [
      { libelle: 'En lactation', valeur: troupeau.en_lactation, couleur: 'var(--vert)' },
      { libelle: 'Gestantes', valeur: troupeau.gestantes, couleur: 'var(--vert-clair)' },
      { libelle: 'Veaux', valeur: troupeau.veaux, couleur: 'var(--ambre)' },
      { libelle: 'Autres', valeur: autres, couleur: 'var(--pale)' },
    ];
  });

  private static readonly COULEURS_DEPENSES = [
    'var(--vert)',
    'var(--vert-clair)',
    'var(--ambre)',
    'var(--st-indigo)',
    'var(--st-sarcelle)',
    'var(--gris-neutre)',
  ];

  protected readonly partsDepenses = computed<IPartAnneau[]>(() =>
    this.categories().map((ligne, indice) => ({
      libelle: libelleDe(ligne.categorie),
      valeur: ligne.montant,
      texte: formatAr(ligne.montant),
      couleur: TableauBord.COULEURS_DEPENSES[indice % TableauBord.COULEURS_DEPENSES.length],
    })),
  );

  protected readonly comparaison = computed(() => {
    const finances = this.donnees()?.finances;
    if (!finances) {
      return [];
    }
    const plusGrand = Math.max(finances.recettes, finances.depenses, 1);
    return [
      { libelle: 'Recettes', montant: finances.recettes, part: (finances.recettes / plusGrand) * 100, couleur: 'var(--vert)' },
      { libelle: 'Dépenses', montant: finances.depenses, part: (finances.depenses / plusGrand) * 100, couleur: 'var(--ambre)' },
    ];
  });

  ngOnInit(): void {
    this.charger();
  }

  protected charger(): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.tableauBordService.indicateurs().subscribe({
      next: (donnees) => {
        this.donnees.set(donnees);
        this.chargement.set(false);
      },
      error: () => {
        this.erreur.set('Impossible de charger le tableau de bord.');
        this.chargement.set(false);
      },
    });
  }

  protected litres(valeur: number | null | undefined): string {
    return formatLitres(valeur);
  }

  protected nombre(valeur: number | null | undefined): string {
    return formatNombre(valeur);
  }

  protected ariary(valeur: number | null | undefined): string {
    return formatAr(valeur);
  }
}
