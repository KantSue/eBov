import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/auth/auth-service';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { LitresPipe } from '../../../core/pipes/litres-pipe';
import { NombrePipe } from '../../../core/pipes/nombre-pipe';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { IDossierBovinResponse } from '../../../models';
import { BovinService } from '../../../services/bovin/bovin-service';
import { Badge } from '../../../shared/badge/badge';
import { Icone } from '../../../shared/icone/icone';
import { Messages } from '../../../shared/messages/messages';

@Component({
  imports: [ArPipe, Badge, DatePipe, Icone, LibellePipe, LitresPipe, Messages, NombrePipe, RouterLink],
  selector: 'app-bovins-details',
  styleUrl: './details.scss',
  templateUrl: './details.html',
})
export class Details implements OnInit {
  private readonly bovinService = inject(BovinService);
  private readonly route = inject(ActivatedRoute);
  protected readonly auth = inject(AuthService);

  protected readonly dossier = signal<IDossierBovinResponse | null>(null);
  protected readonly erreur = signal<string | null>(null);

  protected id = 0;

  ngOnInit(): void {
    this.id = Number(this.route.snapshot.paramMap.get('id'));
    this.bovinService.dossier(this.id).subscribe({
      next: (dossier) => this.dossier.set(dossier),
      error: () => this.erreur.set('Bovin introuvable.'),
    });
  }
}
