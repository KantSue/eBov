import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { IClientRequest, TypeClient } from '../../../models';
import { ClientService } from '../../../services/client/client-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, LibellePipe, RouterLink],
  selector: 'app-clients-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly clientService = inject(ClientService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly types = Object.values(TypeClient);

  protected readonly clientId = signal<number | null>(null);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected client: IClientRequest = this.clientVide();

  ngOnInit(): void {
    const id = this.route.snapshot.paramMap.get('id');
    if (!id) {
      return;
    }
    this.clientId.set(Number(id));
    this.charger(Number(id));
  }

  private clientVide(): IClientRequest {
    return {
      nom: '',
      type: TypeClient.LAITERIE,
      telephone: '',
      adresse: '',
      actif: true,
    };
  }

  protected charger(id: number): void {
    this.clientService.trouver(id).subscribe({
      next: (client) => {
        this.client = {
          nom: client.nom,
          type: client.type,
          telephone: client.telephone ?? '',
          adresse: client.adresse,
          actif: client.actif,
        };
        this.soumis.set(false);
        this.erreurs.reinitialiser();
      },
      error: () => this.erreurs.global.set('Client introuvable.'),
    });
  }

  protected invalide(controle: NgModel): boolean {
    return champInvalide(controle, this.soumis(), this.erreurs);
  }

  protected message(controle: NgModel): string {
    return messageChamp(controle, this.soumis(), this.erreurs);
  }

  protected enregistrer(formulaire: NgForm): void {
    this.soumis.set(true);
    if (formulaire.invalid) {
      return;
    }

    this.enregistrement.set(true);
    this.erreurs.reinitialiser();

    const id = this.clientId();
    const requete = id
      ? this.clientService.modifier(id, this.client)
      : this.clientService.creer(this.client);

    requete.subscribe({
      next: () => {
        this.enregistrement.set(false);
        void this.router.navigate(['/clients']);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.client));
      },
    });
  }
}
