import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { CategorieDepense, IDepenseResponse, IPageResponse } from '../../../models';
import { DepenseService } from '../../../services/depense/depense-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [ArPipe, Badge, DatePipe, FormsModule, Icone, LibellePipe, Messages, Pagination, RouterLink],
  selector: 'app-depenses-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly depenseService = inject(DepenseService);
  protected readonly auth = inject(AuthService);

  protected readonly categories = Object.values(CategorieDepense);

  protected categorie = '';
  protected depuis = '';
  protected jusqua = '';
  protected saisiesManuelles = false;

  protected readonly page = signal<IPageResponse<IDepenseResponse> | null>(null);
  protected readonly depenses = signal<IDepenseResponse[]>([]);
  protected readonly chargement = signal(false);
  protected readonly succes = signal<string | null>(null);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.charger();
  }

  protected appliquer(): void {
    this.charger(1);
  }

  protected reinitialiser(): void {
    this.categorie = '';
    this.depuis = '';
    this.jusqua = '';
    this.saisiesManuelles = false;
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.depenseService
      .lister(
        {
          categorie: (this.categorie as CategorieDepense) || undefined,
          depuis: this.depuis || undefined,
          jusqua: this.jusqua || undefined,
          saisies_manuelles: this.saisiesManuelles,
        },
        numeroPage,
      )
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.depenses.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set('Impossible de charger les dépenses.');
          this.chargement.set(false);
        },
      });
  }

  protected supprimer(depense: IDepenseResponse): void {
    if (!confirm('Supprimer cette dépense ?')) {
      return;
    }
    this.depenseService.supprimer(depense.id).subscribe({
      next: () => {
        this.succes.set('Dépense supprimée.');
        this.charger(this.page()?.meta.current_page ?? 1);
      },
      error: () => this.erreur.set('Suppression impossible.'),
    });
  }
}
