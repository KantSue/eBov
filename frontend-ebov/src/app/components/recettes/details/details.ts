import { DatePipe } from '@angular/common';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { NombrePipe } from '../../../core/pipes/nombre-pipe';
import {
    IEncaissementRequest,
    IRecetteResponse,
    ModePaiement,
    StatutRecette,
} from '../../../models';
import { RecetteService } from '../../../services/recette/recette-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';
import { PreuveBon } from '../../../shared/preuve-bon/preuve-bon';

@Component({
  imports: [ArPipe, Badge, DatePipe, FormsModule, Icone, LibellePipe, Messages, NombrePipe, PreuveBon, RouterLink],
  selector: 'app-recettes-details',
  styleUrl: './details.scss',
  templateUrl: './details.html',
})
export class Details implements OnInit {
  private readonly recetteService = inject(RecetteService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  protected readonly auth = inject(AuthService);

  protected readonly modesPaiement = Object.values(ModePaiement);

  protected readonly recette = signal<IRecetteResponse | null>(null);
  protected readonly succes = signal<string | null>(null);
  protected readonly erreur = signal<string | null>(null);

  protected readonly estBrouillon = computed(
    () => this.recette()?.statut === StatutRecette.BROUILLON,
  );
  protected readonly estEmise = computed(() => this.recette()?.statut === StatutRecette.EMISE);

  protected readonly lienVerification = computed(() => {
    const code = this.recette()?.qr_code;
    if (!code || typeof location === 'undefined') {
      return null;
    }
    return `${location.origin}/verifier/${code}`;
  });

  protected encaissement: IEncaissementRequest = {
    mode_paiement: ModePaiement.ESPECES,
    reference_paiement: '',
  };

  protected id = 0;

  ngOnInit(): void {
    this.id = Number(this.route.snapshot.paramMap.get('id'));
    this.charger();
  }

  protected charger(): void {
    this.recetteService.trouver(this.id, this.auth.estFinancier).subscribe({
      next: (recette) => this.recette.set(recette),
      error: () => this.erreur.set('Bon introuvable.'),
    });
  }

  protected emettre(): void {
    if (!confirm('Émettre ce bon ? Il sera signé et ne pourra plus être modifié.')) {
      return;
    }
    this.recetteService.emettre(this.id).subscribe({
      next: (recette) => {
        this.recette.set(recette);
        this.succes.set('Bon émis et signé.');
      },
      error: (erreur: { error?: { message?: string } }) =>
        this.erreur.set(erreur.error?.message ?? "L'émission a été refusée."),
    });
  }

  protected encaisser(): void {
    this.recetteService.encaisser(this.id, this.encaissement).subscribe({
      next: (recette) => {
        this.recette.set(recette);
        this.succes.set('Paiement enregistré.');
      },
      error: (erreur: { error?: { message?: string } }) =>
        this.erreur.set(erreur.error?.message ?? "L'encaissement a été refusé."),
    });
  }

  protected supprimer(): void {
    if (!confirm('Supprimer ce brouillon ?')) {
      return;
    }
    this.recetteService.supprimer(this.id).subscribe({
      next: () => void this.router.navigate(['/recettes']),
      error: (erreur: { error?: { message?: string } }) =>
        this.erreur.set(erreur.error?.message ?? 'Suppression impossible.'),
    });
  }
}
