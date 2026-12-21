import { Component, computed, input, output } from '@angular/core';
import { IPageResponse } from '../../models';

@Component({
  imports: [],
  selector: 'app-pagination',
  styleUrl: './pagination.scss',
  templateUrl: './pagination.html',
})
export class Pagination {
  readonly page = input<IPageResponse<unknown> | null>(null);
  readonly changement = output<number>();

  readonly numerosVisibles = computed<number[]>(() => {
    const p = this.page();
    if (!p) {
      return [];
    }
    const numeros: number[] = [];
    for (let i = 1; i <= p.meta.last_page; i++) {
      if (i >= p.meta.current_page - 3 && i <= p.meta.current_page + 3) {
        numeros.push(i);
      }
    }
    return numeros;
  });

  aller(evenement: Event, numero: number): void {
    evenement.preventDefault();
    this.changement.emit(numero);
  }
}
