import { Component, input } from '@angular/core';

@Component({
  imports: [],
  selector: 'app-icone',
  styleUrl: './icone.scss',
  templateUrl: './icone.html',
})
export class Icone {
  readonly nom = input<string>('');
}
