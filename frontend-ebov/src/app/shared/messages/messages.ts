import { Component, effect, input, signal } from '@angular/core';
import { Icone } from '../icone/icone';

@Component({
  imports: [Icone],
  selector: 'app-messages',
  styleUrl: './messages.scss',
  templateUrl: './messages.html',
})
export class Messages {
  readonly succes = input<string | null>(null);
  readonly erreur = input<string | null>(null);

  protected readonly succesFerme = signal(false);
  protected readonly erreurFerme = signal(false);

  constructor() {
    effect(() => {
      this.succes();
      this.succesFerme.set(false);
    });
    effect(() => {
      this.erreur();
      this.erreurFerme.set(false);
    });
  }
}
