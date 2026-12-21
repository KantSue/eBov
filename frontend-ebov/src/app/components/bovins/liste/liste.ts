import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import {
    IBovinResponse,
    IPageResponse,
    IUniteProductionResponse,
    StatutBovin,
} from '../../../models';
import { BovinService } from '../../../services/bovin/bovin-service';
import { UniteProductionService } from '../../../services/unite-production/unite-production-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [Badge, FormsModule, Icone, LibellePipe, Messages, Pagination, RouterLink],
  selector: 'app-bovins-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly bovinService = inject(BovinService);
  private readonly uniteService = inject(UniteProductionService);
  private readonly auth = inject(AuthService);

  protected readonly statuts = Object.values(StatutBovin);
  protected readonly estEleveur = this.auth.estEleveur;

  protected recherche = '';
  protected statut = '';
  protected uniteProductionId: number | '' = '';
  protected presents = true;

  protected readonly unites = signal<IUniteProductionResponse[]>([]);
  protected readonly page = signal<IPageResponse<IBovinResponse> | null>(null);
  protected readonly bovins = signal<IBovinResponse[]>([]);
  protected readonly chargement = signal(false);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.uniteService.lister(undefined, undefined, 1, 200).subscribe({
      next: (page) => this.unites.set(page.data ?? []),
      error: () => this.unites.set([]),
    });
    this.charger();
  }

  protected appliquer(): void {
    this.charger(1);
  }

  protected reinitialiser(): void {
    this.recherche = '';
    this.statut = '';
    this.uniteProductionId = '';
    this.presents = true;
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.bovinService
      .lister(
        {
          recherche: this.recherche,
          statut: (this.statut as StatutBovin) || undefined,
          unite_production_id: this.uniteProductionId === '' ? undefined : this.uniteProductionId,
          presents: this.presents,
        },
        numeroPage,
      )
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.bovins.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set('Impossible de charger le troupeau.');
          this.chargement.set(false);
        },
      });
  }
}
