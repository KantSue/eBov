import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { IClientResponse, IPageResponse, TypeClient } from '../../../models';
import { ClientService } from '../../../services/client/client-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [Badge, FormsModule, Icone, LibellePipe, Messages, Pagination, RouterLink],
  selector: 'app-clients-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly clientService = inject(ClientService);
  protected readonly auth = inject(AuthService);

  protected readonly types = Object.values(TypeClient);

  protected recherche = '';
  protected type = '';
  protected actifsSeulement = false;

  protected readonly page = signal<IPageResponse<IClientResponse> | null>(null);
  protected readonly clients = signal<IClientResponse[]>([]);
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
    this.actifsSeulement = false;
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.clientService
      .lister(this.recherche, (this.type as TypeClient) || undefined, this.actifsSeulement, numeroPage)
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.clients.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set('Impossible de charger les clients.');
          this.chargement.set(false);
        },
      });
  }

  protected supprimer(client: IClientResponse): void {
    if (!confirm('Supprimer ce client ?')) {
      return;
    }
    this.clientService.supprimer(client.id).subscribe({
      next: () => {
        this.succes.set('Client supprimé.');
        this.charger(this.page()?.meta.current_page ?? 1);
      },
      error: (erreur: { error?: { message?: string } }) =>
        this.erreur.set(erreur.error?.message ?? 'Suppression impossible.'),
    });
  }
}
