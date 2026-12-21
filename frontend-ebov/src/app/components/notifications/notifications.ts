import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { IListeNotificationsResponse, INotificationResponse } from '../../models';
import { NotificationService } from '../../services/notification/notification-service';
import { Icone } from '../../shared/icone/icone';
import { Messages } from '../../shared/messages/messages';

@Component({
  imports: [DatePipe, FormsModule, Icone, Messages],
  selector: 'app-notifications',
  styleUrl: './notifications.scss',
  templateUrl: './notifications.html',
})
export class Notifications implements OnInit {
  private readonly notificationService = inject(NotificationService);

  protected nonLuesSeulement = false;

  protected readonly liste = signal<IListeNotificationsResponse | null>(null);
  protected readonly notifications = signal<INotificationResponse[]>([]);
  protected readonly chargement = signal(false);
  protected readonly succes = signal<string | null>(null);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.charger();
  }

  protected charger(page = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.notificationService.lister(this.nonLuesSeulement, page).subscribe({
      next: (liste) => {
        this.liste.set(liste);
        this.notifications.set(liste.data ?? []);
        this.chargement.set(false);
      },
      error: () => {
        this.erreur.set('Impossible de charger les alertes.');
        this.chargement.set(false);
      },
    });
  }

  protected lire(notification: INotificationResponse): void {
    if (notification.lue_le !== null) {
      return;
    }
    this.notificationService.lire(notification.id).subscribe({
      next: () => this.charger(this.liste()?.meta.page_courante ?? 1),
      error: () => this.erreur.set('Impossible de marquer cette alerte.'),
    });
  }

  protected toutLire(): void {
    this.notificationService.toutLire().subscribe({
      next: ({ nombre }) => {
        this.succes.set(`${nombre} alerte(s) marquée(s) comme lue(s).`);
        this.charger();
      },
      error: () => this.erreur.set('Impossible de marquer les alertes.'),
    });
  }

  protected texte(notification: INotificationResponse): string {
    const donnees = notification.donnees;
    const message = donnees['message'] ?? donnees['titre'] ?? null;
    return typeof message === 'string' ? message : JSON.stringify(donnees);
  }
}
