import { Component, computed, inject } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { Icone } from '../../shared/icone/icone';

@Component({
  imports: [Icone, RouterLink],
  selector: 'app-erreur',
  styleUrl: './erreur.scss',
  templateUrl: './erreur.html',
})
export class Erreur {
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  private readonly donnees = this.route.snapshot.data;

  protected readonly statut = computed(() => this.donnees['statut'] ?? 404);
  protected readonly titre = computed(() => this.donnees['titre'] ?? 'Page introuvable');
  protected readonly message = computed(
    () => this.donnees['message'] ?? "Cette page n'existe pas ou a été déplacée.",
  );

  protected retour(): void {
    if (typeof history !== 'undefined' && history.length > 1) {
      history.back();
      return;
    }
    void this.router.navigate(['/']);
  }
}
