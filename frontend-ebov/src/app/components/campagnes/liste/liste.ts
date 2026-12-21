import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { LitresPipe } from '../../../core/pipes/litres-pipe';
import { ICampagneResponse, IPageResponse, StatutCampagne } from '../../../models';
import { CampagneService } from '../../../services/campagne/campagne-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [Badge, DatePipe, FormsModule, Icone, LibellePipe, LitresPipe, Messages, Pagination, RouterLink],
  selector: 'app-campagnes-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly campagneService = inject(CampagneService);
  private readonly auth = inject(AuthService);

  protected readonly statuts = Object.values(StatutCampagne);
  protected readonly estEleveur = this.auth.estEleveur;

  protected statut = '';

  protected readonly page = signal<IPageResponse<ICampagneResponse> | null>(null);
  protected readonly campagnes = signal<ICampagneResponse[]>([]);
  protected readonly chargement = signal(false);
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
    this.campagneService
      .lister((this.statut as StatutCampagne) || undefined, undefined, numeroPage)
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.campagnes.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set('Impossible de charger les campagnes.');
          this.chargement.set(false);
        },
      });
  }
}
