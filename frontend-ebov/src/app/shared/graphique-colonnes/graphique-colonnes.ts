import { Component, computed, input } from '@angular/core';

export interface ISerieColonnes {
  nom: string;
  couleur: string;
}

export interface IColonne {
  libelle: string;
  valeurs: number[];
}

function pasLisible(valeur: number): number {
  if (valeur <= 0) {
    return 1;
  }
  const exposant = Math.pow(10, Math.floor(Math.log10(valeur)));
  const fraction = valeur / exposant;
  const arrondi = fraction <= 1 ? 1 : fraction <= 2 ? 2 : fraction <= 5 ? 5 : 10;
  return arrondi * exposant;
}

@Component({
  selector: 'app-graphique-colonnes',
  styleUrl: './graphique-colonnes.scss',
  templateUrl: './graphique-colonnes.html',
})
export class GraphiqueColonnes {
  readonly series = input<ISerieColonnes[]>([]);
  readonly colonnes = input<IColonne[]>([]);
  readonly unite = input<string>('');
  readonly titre = input<string>('');

  protected readonly largeur = 640;
  protected readonly hauteur = 240;
  private readonly gauche = 46;
  private readonly droite = 8;
  private readonly haut = 12;
  private readonly bas = 30;

  private get hauteurUtile(): number {
    return this.hauteur - this.haut - this.bas;
  }

  protected readonly vide = computed(() =>
    this.colonnes().every((colonne) => colonne.valeurs.every((valeur) => valeur === 0)),
  );

  protected readonly maximum = computed(() => {
    const plusGrand = Math.max(
      0,
      ...this.colonnes().map((colonne) => colonne.valeurs.reduce((somme, valeur) => somme + valeur, 0)),
    );
    return pasLisible(plusGrand / 4) * 4;
  });

  protected readonly graduations = computed(() =>
    [0, 1, 2, 3, 4].map((indice) => {
      const valeur = (this.maximum() * indice) / 4;
      return {
        texte: new Intl.NumberFormat('fr-FR').format(valeur),
        y: this.haut + this.hauteurUtile - (indice / 4) * this.hauteurUtile,
      };
    }),
  );

  protected readonly barres = computed(() => {
    const colonnes = this.colonnes();
    const series = this.series();
    const pas = (this.largeur - this.gauche - this.droite) / Math.max(colonnes.length, 1);
    const largeurBarre = pas * 0.62;

    return colonnes.map((colonne, indice) => {
      let cumul = 0;
      const segments = colonne.valeurs.map((valeur, rang) => {
        const hauteurSegment = (valeur / this.maximum()) * this.hauteurUtile;
        const y = this.haut + this.hauteurUtile - cumul - hauteurSegment;
        cumul += hauteurSegment;
        return { y, hauteur: hauteurSegment, couleur: series[rang]?.couleur ?? 'var(--vert)' };
      });

      const detail = colonne.valeurs
        .map((valeur, rang) => `${series[rang]?.nom ?? ''} : ${new Intl.NumberFormat('fr-FR').format(valeur)} ${this.unite()}`)
        .join(' · ');

      return {
        x: this.gauche + indice * pas + (pas - largeurBarre) / 2,
        centre: this.gauche + indice * pas + pas / 2,
        largeur: largeurBarre,
        libelle: colonne.libelle,
        afficherLibelle: colonnes.length <= 8 || indice % 2 === 0,
        segments,
        info: `${colonne.libelle} — ${detail}`,
      };
    });
  });

  protected get ligneBase(): number {
    return this.haut + this.hauteurUtile;
  }

  protected get debutGrille(): number {
    return this.gauche;
  }

  protected get finGrille(): number {
    return this.largeur - this.droite;
  }

  protected get yLibelles(): number {
    return this.hauteur - 8;
  }
}
