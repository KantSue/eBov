import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { NombrePipe } from '../../../core/pipes/nombre-pipe';
import { IActiviteResponse, IPageResponse, TypeActivite } from '../../../models';
import { ActiviteService } from '../../../services/activite/activite-service';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [ArPipe, DatePipe, FormsModule, Icone, LibellePipe, Messages, NombrePipe, Pagination, RouterLink],
  selector: 'app-activites-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly activiteService = inject(ActiviteService);
  protected readonly auth = inject(AuthService);

  protected readonly types = Object.values(TypeActivite);

  protected recherche = '';
  protected type = '';
  protected dateDebut = '';
  protected dateFin = '';
  protected tri = 'date,desc';

  protected readonly page = signal<IPageResponse<IActiviteResponse> | null>(null);
  protected readonly activites = signal<IActiviteResponse[]>([]);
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
    this.recherche = '';
    this.type = '';
    this.dateDebut = '';
    this.dateFin = '';
    this.tri = 'date,desc';
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    const [colonne, ordre] = this.tri.split(',') as [string, 'asc' | 'desc'];
    this.activiteService
      .lister(
        {
          recherche: this.recherche,
          type: (this.type as TypeActivite) || undefined,
          date_debut: this.dateDebut || undefined,
          date_fin: this.dateFin || undefined,
        },
        numeroPage,
        25,
        colonne,
        ordre,
      )
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.activites.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set('Impossible de charger les activités.');
          this.chargement.set(false);
        },
      });
  }

  protected supprimer(activite: IActiviteResponse): void {
    if (!confirm('Supprimer cette activité ?')) {
      return;
    }
    this.activiteService.supprimer(activite.id).subscribe({
      next: () => {
        this.succes.set('Activité supprimée.');
        this.charger(this.page()?.meta.current_page ?? 1);
      },
      error: () => this.erreur.set('Suppression impossible.'),
    });
  }
}
