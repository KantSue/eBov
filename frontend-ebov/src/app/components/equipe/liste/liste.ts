import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { IPageResponse, IUtilisateurResponse, Role, ROLES_ASSIGNABLES } from '../../../models';
import { EquipeService } from '../../../services/equipe/equipe-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [Badge, FormsModule, Icone, LibellePipe, Messages, Pagination, RouterLink],
  selector: 'app-equipe-liste',
  styleUrl: './liste.scss',
  templateUrl: './liste.html',
})
export class Liste implements OnInit {
  private readonly equipeService = inject(EquipeService);
  protected readonly auth = inject(AuthService);

  protected readonly roles = ROLES_ASSIGNABLES;

  protected recherche = '';
  protected role = '';
  protected actifsSeulement = false;

  protected readonly page = signal<IPageResponse<IUtilisateurResponse> | null>(null);
  protected readonly membres = signal<IUtilisateurResponse[]>([]);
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
    this.role = '';
    this.actifsSeulement = false;
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.equipeService
      .lister(this.recherche, (this.role as Role) || undefined, this.actifsSeulement, numeroPage)
      .subscribe({
        next: (page) => {
          this.page.set(page);
          this.membres.set(page.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set("Impossible de charger l'équipe.");
          this.chargement.set(false);
        },
      });
  }

  protected estMoi(membre: IUtilisateurResponse): boolean {
    return this.auth.utilisateur()?.id === membre.id;
  }

  protected basculerActivation(membre: IUtilisateurResponse): void {
    const action = membre.actif ? 'Désactiver' : 'Réactiver';
    if (!confirm(`${action} le compte de ${membre.nom} ?`)) {
      return;
    }
    this.equipeService.modifier(membre.id, { actif: !membre.actif }).subscribe({
      next: () => {
        this.succes.set(membre.actif ? 'Compte désactivé.' : 'Compte réactivé.');
        this.charger(this.page()?.meta.current_page ?? 1);
      },
      error: (erreur: { error?: { message?: string } }) =>
        this.erreur.set(erreur.error?.message ?? 'Changement refusé.'),
    });
  }
}
