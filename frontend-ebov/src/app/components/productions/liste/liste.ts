import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { aujourdhuiIso } from '../../../core/formulaires';
import { LitresPipe } from '../../../core/pipes/litres-pipe';
import { IPageResponse, IProductionResponse, Role } from '../../../models';
import { ProductionService } from '../../../services/production/production-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Kpi } from '../../../shared/kpi/kpi';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [Badge, DatePipe, FormsModule, Icone, Kpi, LitresPipe, Messages, Pagination, RouterLink],
  selector: 'app-productions-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly productionService = inject(ProductionService);
  protected readonly auth = inject(AuthService);

  protected readonly peutAnnuler = this.auth.aRole(Role.SUPER_ADMIN, Role.GERANT, Role.RESPONSABLE_ELEVAGE);

  protected date = aujourdhuiIso();
  protected seulementCollectable = false;

  protected readonly page = signal<IPageResponse<IProductionResponse> | null>(null);
  protected readonly productions = signal<IProductionResponse[]>([]);
  protected readonly volumeDuJour = signal<number | null>(null);
  protected readonly chargement = signal(false);
  protected readonly succes = signal<string | null>(null);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.charger();
  }

  protected appliquer(): void {
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.productionService
      .lister(
        { date: this.date || undefined, seulement_collectable: this.seulementCollectable },
        numeroPage,
      )
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.productions.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set('Impossible de charger les traites.');
          this.chargement.set(false);
        },
      });

    this.productionService.volumeDuJour(this.date || undefined).subscribe({
      next: ({ litres_collectables }) => this.volumeDuJour.set(litres_collectables),
      error: () => this.volumeDuJour.set(null),
    });
  }

  protected annuler(production: IProductionResponse): void {
    const motif = prompt('Motif de l\'annulation ?');
    if (motif === null || motif.trim() === '') {
      return;
    }
    this.productionService.annuler(production.id, { motif: motif.trim() }).subscribe({
      next: () => {
        this.succes.set('Traite annulée.');
        this.charger(this.page()?.meta.current_page ?? 1);
      },
      error: () => this.erreur.set("L'annulation a été refusée."),
    });
  }
}
