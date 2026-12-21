import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { NombrePipe } from '../../../core/pipes/nombre-pipe';
import {
    IIntrantResponse,
    IMouvementStockRequest,
    IMouvementStockResponse,
    IPageResponse,
    MOUVEMENTS_SAISISSABLES,
    TypeMouvementStock,
} from '../../../models';
import { IntrantService } from '../../../services/intrant/intrant-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Kpi } from '../../../shared/kpi/kpi';
import { Messages } from '../../../shared/messages/messages';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
  imports: [ArPipe, Badge, DatePipe, FormsModule, Icone, Kpi, LibellePipe, Messages, NombrePipe, Pagination, RouterLink],
  selector: 'app-intrants-details',
  styleUrl: './details.scss',
  templateUrl: './details.html',
})
export class Details implements OnInit {
  private readonly intrantService = inject(IntrantService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  protected readonly auth = inject(AuthService);

  protected readonly typesMouvement = MOUVEMENTS_SAISISSABLES;
  protected readonly TypeMouvementStock = TypeMouvementStock;

  protected readonly intrant = signal<IIntrantResponse | null>(null);
  protected readonly page = signal<IPageResponse<IMouvementStockResponse> | null>(null);
  protected readonly mouvements = signal<IMouvementStockResponse[]>([]);
  protected readonly enregistrement = signal(false);
  protected readonly succes = signal<string | null>(null);
  protected readonly erreur = signal<string | null>(null);

  protected mouvement: IMouvementStockRequest = this.mouvementVide();

  protected id = 0;

  ngOnInit(): void {
    this.id = Number(this.route.snapshot.paramMap.get('id'));
    this.charger();
  }

  private mouvementVide(): IMouvementStockRequest {
    return {
      type: TypeMouvementStock.ENTREE,
      quantite: null,
      cout_unitaire: null,
      date: null,
      date_peremption: null,
      motif: null,
      campagne_id: null,
      activite_id: null,
    };
  }

  protected charger(numeroPage = 1): void {
    this.intrantService.trouver(this.id).subscribe({
      next: (intrant) => this.intrant.set(intrant),
      error: () => this.erreur.set('Intrant introuvable.'),
    });
    this.intrantService.mouvements(this.id, numeroPage).subscribe({
      next: (page) => {
        this.page.set(page);
        this.mouvements.set(page.data ?? []);
      },
      error: () => this.mouvements.set([]),
    });
  }

  protected appliquerMouvement(): void {
    if (this.mouvement.quantite === null) {
      return;
    }
    this.enregistrement.set(true);
    this.succes.set(null);
    this.erreur.set(null);

    const donnees: IMouvementStockRequest = {
      ...this.mouvement,
      cout_unitaire:
        this.mouvement.type === TypeMouvementStock.ENTREE ? this.mouvement.cout_unitaire : null,
    };

    this.intrantService.mouvement(this.id, donnees).subscribe({
      next: ({ intrant }) => {
        this.intrant.set(intrant);
        this.mouvement = this.mouvementVide();
        this.enregistrement.set(false);
        this.succes.set('Mouvement enregistré.');
        this.charger();
      },
      error: (erreur: { error?: { message?: string } }) => {
        this.enregistrement.set(false);
        this.erreur.set(erreur.error?.message ?? 'Mouvement refusé.');
      },
    });
  }

  protected supprimer(): void {
    if (!confirm('Supprimer cet intrant ?')) {
      return;
    }
    this.intrantService.supprimer(this.id).subscribe({
      next: () => void this.router.navigate(['/intrants']),
      error: (erreur: { error?: { message?: string } }) =>
        this.erreur.set(erreur.error?.message ?? 'Suppression impossible.'),
    });
  }
}
