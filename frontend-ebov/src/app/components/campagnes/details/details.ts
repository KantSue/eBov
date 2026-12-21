import { DatePipe } from '@angular/common';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { LitresPipe } from '../../../core/pipes/litres-pipe';
import { ICampagneResponse, IResultatCampagneResponse, StatutCampagne } from '../../../models';
import { CampagneService } from '../../../services/campagne/campagne-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Kpi } from '../../../shared/kpi/kpi';
import { Messages } from '../../../shared/messages/messages';

@Component({
  imports: [ArPipe, Badge, DatePipe, Icone, Kpi, LibellePipe, LitresPipe, Messages, RouterLink],
  selector: 'app-campagnes-details',
  styleUrl: './details.scss',
  templateUrl: './details.html',
})
export class Details implements OnInit {
  private readonly campagneService = inject(CampagneService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  protected readonly auth = inject(AuthService);

  protected readonly campagne = signal<ICampagneResponse | null>(null);
  protected readonly resultats = signal<IResultatCampagneResponse | null>(null);
  protected readonly succes = signal<string | null>(null);
  protected readonly erreur = signal<string | null>(null);

  protected readonly estOuverte = computed(() => {
    const statut = this.campagne()?.statut;
    return statut === StatutCampagne.PLANIFIEE || statut === StatutCampagne.EN_COURS;
  });

  protected id = 0;

  ngOnInit(): void {
    this.id = Number(this.route.snapshot.paramMap.get('id'));
    this.charger();
  }

  protected charger(): void {
    this.campagneService.trouver(this.id).subscribe({
      next: (campagne) => this.campagne.set(campagne),
      error: () => this.erreur.set('Campagne introuvable.'),
    });

    if (this.auth.estFinancier) {
      this.campagneService.resultats(this.id).subscribe({
        next: ({ resultats }) => this.resultats.set(resultats),
        error: () => this.resultats.set(null),
      });
    }
  }

  protected cloturer(): void {
    if (!confirm('Clôturer cette campagne ? Sa date de fin réelle sera figée.')) {
      return;
    }
    this.campagneService.cloturer(this.id).subscribe({
      next: (campagne) => {
        this.campagne.set(campagne);
        this.succes.set('Campagne clôturée.');
      },
      error: () => this.erreur.set('La clôture a été refusée.'),
    });
  }

  protected supprimer(): void {
    if (!confirm('Supprimer cette campagne ?')) {
      return;
    }
    this.campagneService.supprimer(this.id).subscribe({
      next: () => void this.router.navigate(['/campagnes']),
      error: (erreur: { error?: { message?: string } }) =>
        this.erreur.set(erreur.error?.message ?? 'Suppression impossible.'),
    });
  }
}
