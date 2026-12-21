import { Component, computed, input } from '@angular/core';

export interface IPartAnneau {
  libelle: string;
  valeur: number;
  couleur: string;
  texte?: string;
}

const RAYON = 44;
const CIRCONFERENCE = 2 * Math.PI * RAYON;

@Component({
  selector: 'app-graphique-anneau',
  styleUrl: './graphique-anneau.scss',
  templateUrl: './graphique-anneau.html',
})
export class GraphiqueAnneau {
  readonly parts = input<IPartAnneau[]>([]);
  readonly centreLibelle = input<string>('');
  readonly centreValeur = input<string | number>('');
  readonly titre = input<string>('');

  protected readonly rayon = RAYON;

  protected readonly total = computed(() =>
    this.parts().reduce((somme, part) => somme + Math.max(part.valeur, 0), 0),
  );

  protected readonly segments = computed(() => {
    const total = this.total();
    let decalage = 0;
    return this.parts()
      .filter((part) => part.valeur > 0)
      .map((part) => {
        const longueur = total > 0 ? (part.valeur / total) * CIRCONFERENCE : 0;
        const segment = {
          ...part,
          longueur,
          decalage: -decalage,
          pourcentage: total > 0 ? Math.round((part.valeur / total) * 100) : 0,
        };
        decalage += longueur;
        return segment;
      });
  });

  protected readonly circonference = CIRCONFERENCE;
}
