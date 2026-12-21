import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { NombrePipe } from '../../../core/pipes/nombre-pipe';
import { CategorieIntrant, IIntrantResponse, IPageResponse } from '../../../models';
import { IntrantService } from '../../../services/intrant/intrant-service';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [ArPipe, FormsModule, Icone, LibellePipe, Messages, NombrePipe, Pagination, RouterLink],
  selector: 'app-intrants-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly intrantService = inject(IntrantService);
  protected readonly auth = inject(AuthService);

  protected readonly categories = Object.values(CategorieIntrant);

  protected recherche = '';
  protected categorie = '';
  protected enAlerte = false;

  protected readonly page = signal<IPageResponse<IIntrantResponse> | null>(null);
  protected readonly intrants = signal<IIntrantResponse[]>([]);
  protected readonly chargement = signal(false);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.charger();
  }

  protected appliquer(): void {
    this.charger(1);
  }

  protected reinitialiser(): void {
    this.recherche = '';
    this.categorie = '';
    this.enAlerte = false;
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.intrantService
      .lister(
        this.recherche,
        (this.categorie as CategorieIntrant) || undefined,
        this.enAlerte,
        numeroPage,
      )
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.intrants.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set('Impossible de charger les stocks.');
          this.chargement.set(false);
        },
      });
  }
}
