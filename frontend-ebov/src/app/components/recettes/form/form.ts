import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { aujourdhuiIso, champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import { ArPipe } from '../../../core/pipes/ar-pipe';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import {
    IBovinResponse,
    ICampagneResponse,
    IClientResponse,
    IRecetteRequest,
    TypeRecette,
} from '../../../models';
import { BovinService } from '../../../services/bovin/bovin-service';
import { CampagneService } from '../../../services/campagne/campagne-service';
import { ClientService } from '../../../services/client/client-service';
import { RecetteService } from '../../../services/recette/recette-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [ArPipe, FormsModule, Icone, LibellePipe, RouterLink],
  selector: 'app-recettes-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly recetteService = inject(RecetteService);
  private readonly clientService = inject(ClientService);
  private readonly campagneService = inject(CampagneService);
  private readonly bovinService = inject(BovinService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly types = Object.values(TypeRecette);
  protected readonly TypeRecette = TypeRecette;

  protected readonly recetteId = signal<number | null>(null);
  protected readonly clients = signal<IClientResponse[]>([]);
  protected readonly campagnes = signal<ICampagneResponse[]>([]);
  protected readonly bovins = signal<IBovinResponse[]>([]);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected recette: IRecetteRequest = this.recetteVide();

  protected readonly montantCalcule = computed(() => {
    const quantite = this.recette.quantite;
    const prix = this.recette.prix_unitaire;
    return quantite != null && prix != null ? quantite * prix : null;
  });

  ngOnInit(): void {
    this.clientService.lister('', undefined, true, 1, 200).subscribe({
      next: (page) => this.clients.set(page.data ?? []),
      error: () => this.clients.set([]),
    });
    this.campagneService.lister(undefined, undefined, 1, 100).subscribe({
      next: (page) => this.campagnes.set(page.data ?? []),
      error: () => this.campagnes.set([]),
    });
    this.bovinService.lister({ presents: true }, 1, 200).subscribe({
      next: (page) => this.bovins.set(page.data ?? []),
      error: () => this.bovins.set([]),
    });

    const id = this.route.snapshot.paramMap.get('id');
    if (!id) {
      return;
    }
    this.recetteId.set(Number(id));
    this.charger(Number(id));
  }

  private recetteVide(): IRecetteRequest {
    return {
      client_id: null,
      campagne_id: null,
      bovin_id: null,
      type: TypeRecette.LAIT,
      date: aujourdhuiIso(),
      quantite: null,
      prix_unitaire: null,
      montant: null,
    };
  }

  protected charger(id: number): void {
    this.recetteService.trouver(id).subscribe({
      next: (recette) => {
        this.recette = {
          client_id: recette.client_id,
          campagne_id: recette.campagne_id,
          bovin_id: recette.bovin_id,
          type: recette.type,
          date: recette.date ?? '',
          quantite: recette.quantite,
          prix_unitaire: recette.prix_unitaire,
          montant: recette.montant,
        };
        this.soumis.set(false);
        this.erreurs.reinitialiser();
      },
      error: () => this.erreurs.global.set('Bon introuvable ou déjà émis.'),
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

    const id = this.recetteId();
    const requete = id
      ? this.recetteService.modifier(id, this.recette)
      : this.recetteService.creer(this.recette);

    requete.subscribe({
      next: (recette) => {
        this.enregistrement.set(false);
        void this.router.navigate(['/recettes', recette.id]);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.recette));
      },
    });
  }
}
