import { Component, input, output } from '@angular/core';
import { FormsModule } from '@angular/forms';

export interface IPeriode {
    debut: string;
    fin: string;
}

@Component({
  imports: [FormsModule],
  selector: 'app-periode',
  styleUrl: './periode.scss',
  templateUrl: './periode.html',
})
export class Periode {
  readonly debut = input<string>('');
  readonly fin = input<string>('');
  readonly changement = output<IPeriode>();

  protected changerDebut(valeur: string): void {
    this.changement.emit({ debut: valeur, fin: this.fin() });
  }

  protected changerFin(valeur: string): void {
    this.changement.emit({ debut: this.debut(), fin: valeur });
  }

  protected aujourdhui(): void {
    const jour = this.iso(new Date());
    this.changement.emit({ debut: jour, fin: jour });
  }

  protected ceMois(): void {
    const premierDuMois = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
    this.changement.emit({ debut: this.iso(premierDuMois), fin: '' });
  }

  protected cetteAnnee(): void {
    const premierJanvier = new Date(new Date().getFullYear(), 0, 1);
    this.changement.emit({ debut: this.iso(premierJanvier), fin: '' });
  }

  private iso(date: Date): string {
    const mois = `${date.getMonth() + 1}`.padStart(2, '0');
    const jour = `${date.getDate()}`.padStart(2, '0');
    return `${date.getFullYear()}-${mois}-${jour}`;
  }
}
