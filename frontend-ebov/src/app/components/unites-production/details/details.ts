import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { NombrePipe } from '../../../core/pipes/nombre-pipe';
import { IBovinResponse, IUniteProductionResponse } from '../../../models';
import { BovinService } from '../../../services/bovin/bovin-service';
import { UniteProductionService } from '../../../services/unite-production/unite-production-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';

@Component({
  imports: [Badge, DatePipe, Icone, LibellePipe, Messages, NombrePipe, RouterLink],
  selector: 'app-unites-production-details',
  styleUrl: './details.scss',
  templateUrl: './details.html',
})
export class Details implements OnInit {
  private readonly uniteService = inject(UniteProductionService);
  private readonly bovinService = inject(BovinService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  protected readonly auth = inject(AuthService);

  protected readonly unite = signal<IUniteProductionResponse | null>(null);
  protected readonly bovins = signal<IBovinResponse[]>([]);
  protected readonly erreur = signal<string | null>(null);

  protected id = 0;

  ngOnInit(): void {
    this.id = Number(this.route.snapshot.paramMap.get('id'));
    this.uniteService.trouver(this.id).subscribe({
      next: (unite) => this.unite.set(unite),
      error: () => this.erreur.set('Unité introuvable.'),
    });
    this.bovinService.lister({ unite_production_id: this.id, presents: true }, 1, 200).subscribe({
      next: (page) => this.bovins.set(page.data ?? []),
      error: () => this.bovins.set([]),
    });
  }

  protected supprimer(): void {
    if (!confirm('Supprimer cette unité de production ?')) {
      return;
    }
    this.uniteService.supprimer(this.id).subscribe({
      next: () => void this.router.navigate(['/unites-production']),
      error: (erreur: { error?: { message?: string } }) =>
        this.erreur.set(erreur.error?.message ?? 'Suppression impossible.'),
    });
  }
}
