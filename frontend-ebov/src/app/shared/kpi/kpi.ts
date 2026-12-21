import { Component, input } from '@angular/core';
import { Icone } from '../icone/icone';

@Component({
  imports: [Icone],
  selector: 'app-kpi',
  styleUrl: './kpi.scss',
  templateUrl: './kpi.html',
})
export class Kpi {
  readonly icone = input<string>('');
  readonly libelle = input<string>('');

  readonly couleur = input<string>('');
  readonly valeur = input<string | number | null>('');

  readonly note = input<string>('');
}
