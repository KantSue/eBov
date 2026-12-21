import { Component, computed, inject } from '@angular/core';
import { Router } from '@angular/router';
import { AuthService } from '../../core/auth/auth-service';
import { LibellePipe } from '../../core/pipes/libelle-pipe';
import { Icone } from '../../shared/icone/icone';

@Component({
  imports: [Icone, LibellePipe],
  selector: 'app-compte',
  templateUrl: './compte.html',
})
export class Compte {
  protected readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly initiale = computed(() => (this.auth.utilisateur()?.nom ?? '?').charAt(0));

  protected deconnexion(): void {
    this.auth.deconnexion().subscribe({
      next: () => void this.router.navigate(['/connexion'], { queryParams: { sortie: '' } }),
      error: () => void this.router.navigate(['/connexion'], { queryParams: { sortie: '' } }),
    });
  }
}
