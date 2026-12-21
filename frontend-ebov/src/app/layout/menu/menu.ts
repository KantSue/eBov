import { Component, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { NavigationEnd, Router, RouterLink } from '@angular/router';
import { filter, map } from 'rxjs';
import { AuthService } from '../../core/auth/auth-service';
import { Icone } from '../../shared/icone/icone';

@Component({
  imports: [Icone, RouterLink],
  selector: 'app-menu',
  styleUrl: './menu.scss',
  templateUrl: './menu.html',
})
export class Menu {
  protected readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly reduit = signal(false);

  private readonly url = toSignal(
    this.router.events.pipe(
      filter((evenement): evenement is NavigationEnd => evenement instanceof NavigationEnd),
      map((evenement) => evenement.urlAfterRedirects.split('?')[0]),
    ),
    { initialValue: this.router.url.split('?')[0] },
  );

  protected basculer(): void {
    this.reduit.update((valeur) => !valeur);
  }

  protected commencePar(prefixe: string): boolean {
    return this.url().startsWith(prefixe);
  }

  protected estExactement(chemin: string): boolean {
    return this.url() === chemin;
  }

  protected deconnexion(): void {
    this.auth.deconnexion().subscribe({
      next: () => void this.router.navigate(['/connexion'], { queryParams: { sortie: '' } }),
      error: () => void this.router.navigate(['/connexion'], { queryParams: { sortie: '' } }),
    });
  }
}
