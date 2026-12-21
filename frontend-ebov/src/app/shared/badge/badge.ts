import { Component, input } from '@angular/core';
import { LibellePipe } from '../../core/pipes/libelle-pipe';

@Component({
  imports: [LibellePipe],
  selector: 'app-badge',
  styleUrl: './badge.scss',
  templateUrl: './badge.html',
})
export class Badge {
  readonly statut = input<string>('');
}
