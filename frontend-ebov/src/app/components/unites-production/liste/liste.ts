import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { NombrePipe } from '../../../core/pipes/nombre-pipe';
import {
    EtatUniteProduction,
    IPageResponse,
    IUniteProductionResponse,
    TypeUniteProduction,
} from '../../../models';
import { UniteProductionService } from '../../../services/unite-production/unite-production-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [Badge, FormsModule, Icone, LibellePipe, Messages, NombrePipe, Pagination, RouterLink],
  selector: 'app-unites-production-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly uniteService = inject(UniteProductionService);
  private readonly auth = inject(AuthService);

  protected readonly types = Object.values(TypeUniteProduction);
  protected readonly etats = Object.values(EtatUniteProduction);
  protected readonly estEleveur = this.auth.estEleveur;

  protected type = '';
  protected etat = '';

  protected readonly page = signal<IPageResponse<IUniteProductionResponse> | null>(null);
  protected readonly unites = signal<IUniteProductionResponse[]>([]);
  protected readonly chargement = signal(false);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.charger();
  }

  protected appliquer(): void {
    this.charger(1);
  }

  protected reinitialiser(): void {
    this.type = '';
    this.etat = '';
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.uniteService
      .lister(
        (this.type as TypeUniteProduction) || undefined,
        (this.etat as EtatUniteProduction) || undefined,
        numeroPage,
        25,
        true,
      )
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.unites.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set('Impossible de charger les unités de production.');
          this.chargement.set(false);
        },
      });
  }
}
