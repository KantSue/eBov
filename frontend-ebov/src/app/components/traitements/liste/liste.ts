import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { IPageResponse, ITraitementResponse } from '../../../models';
import { TraitementService } from '../../../services/traitement/traitement-service';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [ArPipe, DatePipe, FormsModule, Icone, Messages, Pagination, RouterLink],
  selector: 'app-traitements-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly traitementService = inject(TraitementService);
  protected readonly auth = inject(AuthService);

  protected dateDebut = '';
  protected dateFin = '';
  protected sousDelaiAttente = false;

  protected readonly page = signal<IPageResponse<ITraitementResponse> | null>(null);
  protected readonly traitements = signal<ITraitementResponse[]>([]);
  protected readonly chargement = signal(false);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.charger();
  }

  protected appliquer(): void {
    this.charger(1);
  }

  protected reinitialiser(): void {
    this.dateDebut = '';
    this.dateFin = '';
    this.sousDelaiAttente = false;
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.traitementService
      .lister(
        {
          date_debut: this.dateDebut || undefined,
          date_fin: this.dateFin || undefined,
          sous_delai_attente: this.sousDelaiAttente,
        },
        numeroPage,
      )
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.traitements.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set('Impossible de charger les soins.');
          this.chargement.set(false);
        },
      });
  }
}
