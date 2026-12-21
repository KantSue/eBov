import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { NombrePipe } from '../../../core/pipes/nombre-pipe';
import {
    IClientResponse,
    IPageResponse,
    IRecetteResponse,
    StatutRecette,
    TypeRecette,
} from '../../../models';
import { ClientService } from '../../../services/client/client-service';
import { RecetteService } from '../../../services/recette/recette-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [ArPipe, Badge, DatePipe, FormsModule, Icone, LibellePipe, Messages, NombrePipe, Pagination, RouterLink],
  selector: 'app-recettes-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly recetteService = inject(RecetteService);
  private readonly clientService = inject(ClientService);
  protected readonly auth = inject(AuthService);

  protected readonly statuts = Object.values(StatutRecette);
  protected readonly StatutRecette = StatutRecette;
  protected readonly types = Object.values(TypeRecette);

  protected statut = '';
  protected type = '';
  protected clientId: number | '' = '';
  protected dateDebut = '';
  protected dateFin = '';

  protected readonly clients = signal<IClientResponse[]>([]);
  protected readonly page = signal<IPageResponse<IRecetteResponse> | null>(null);
  protected readonly recettes = signal<IRecetteResponse[]>([]);
  protected readonly chargement = signal(false);
  protected readonly succes = signal<string | null>(null);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.clientService.lister('', undefined, true, 1, 200).subscribe({
      next: (page) => this.clients.set(page.data ?? []),
      error: () => this.clients.set([]),
    });
    this.charger();
  }

  protected appliquer(): void {
    this.charger(1);
  }

  protected reinitialiser(): void {
    this.statut = '';
    this.type = '';
    this.clientId = '';
    this.dateDebut = '';
    this.dateFin = '';
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.recetteService
      .lister(
        {
          statut: (this.statut as StatutRecette) || undefined,
          type: (this.type as TypeRecette) || undefined,
          client_id: this.clientId === '' ? undefined : this.clientId,
          date_debut: this.dateDebut || undefined,
          date_fin: this.dateFin || undefined,
        },
        numeroPage,
      )
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.recettes.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set('Impossible de charger les bons de livraison.');
          this.chargement.set(false);
        },
      });
  }

  protected emettre(recette: IRecetteResponse): void {
    if (!confirm('Émettre ce bon ? Il sera signé et ne pourra plus être modifié.')) {
      return;
    }
    this.recetteService.emettre(recette.id).subscribe({
      next: () => {
        this.succes.set('Bon émis et signé.');
        this.charger(this.page()?.meta.current_page ?? 1);
      },
      error: (erreur: { error?: { message?: string } }) =>
        this.erreur.set(erreur.error?.message ?? "L'émission a été refusée."),
    });
  }
}
