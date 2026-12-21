import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { LibellePipe } from '../../core/pipes/libelle-pipe';
import {
    ActionAudit,
    IDetailLigneAuditResponse,
    ILigneAuditResponse,
    IListeAuditResponse,
} from '../../models';
import { JournalAuditService } from '../../services/journal-audit/journal-audit-service';
import { Badge } from '../../shared/badge/badge';
import { Icone } from '../../shared/icone/icone';
import { Messages } from '../../shared/messages/messages';

@Component({
  imports: [Badge, DatePipe, FormsModule, Icone, LibellePipe, Messages],
  selector: 'app-journal-audit',
  styleUrl: './journal-audit.scss',
  templateUrl: './journal-audit.html',
})
export class JournalAudit implements OnInit {
  private readonly journalService = inject(JournalAuditService);

  protected readonly actions = Object.values(ActionAudit);

  protected action = '';
  protected entiteType = '';
  protected depuis = '';
  protected jusqua = '';

  protected readonly liste = signal<IListeAuditResponse | null>(null);
  protected readonly lignes = signal<ILigneAuditResponse[]>([]);
  protected readonly detail = signal<IDetailLigneAuditResponse | null>(null);
  protected readonly chargement = signal(false);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.charger();
  }

  protected appliquer(): void {
    this.charger(1);
  }

  protected reinitialiser(): void {
    this.action = '';
    this.entiteType = '';
    this.depuis = '';
    this.jusqua = '';
    this.charger(1);
  }

  protected charger(numeroPage = 1): void {
    this.chargement.set(true);
    this.erreur.set(null);
    this.detail.set(null);
    this.journalService
      .lister(
        {
          action: (this.action as ActionAudit) || undefined,
          entite_type: this.entiteType || undefined,
          depuis: this.depuis || undefined,
          jusqua: this.jusqua || undefined,
        },
        numeroPage,
      )
      .subscribe({
        next: (liste) => {
          this.liste.set(liste);
          this.lignes.set(liste.data ?? []);
          this.chargement.set(false);
        },
        error: () => {
          this.erreur.set("Impossible de charger le journal d'audit.");
          this.chargement.set(false);
        },
      });
  }

  protected voir(ligne: ILigneAuditResponse): void {
    if (this.detail()?.id === ligne.id) {
      this.detail.set(null);
      return;
    }
    this.journalService.trouver(ligne.id).subscribe({
      next: (detail) => this.detail.set(detail),
      error: () => this.erreur.set('Ligne introuvable.'),
    });
  }

  protected json(valeurs: Record<string, unknown> | null): string {
    return valeurs === null ? '—' : JSON.stringify(valeurs, null, 2);
  }

  protected pageSuivante(): void {
    const meta = this.liste()?.meta;
    if (meta) {
      this.charger(meta.page_courante + 1);
    }
  }

  protected pagePrecedente(): void {
    const meta = this.liste()?.meta;
    if (meta && meta.page_courante > 1) {
      this.charger(meta.page_courante - 1);
    }
  }
}
