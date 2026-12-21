import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import {
    IBovinRequest,
    IBovinResponse,
    IUniteProductionResponse,
    SexeBovin,
    StatutBovin,
} from '../../../models';
import { BovinService } from '../../../services/bovin/bovin-service';
import { UniteProductionService } from '../../../services/unite-production/unite-production-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, LibellePipe, RouterLink],
  selector: 'app-bovins-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly bovinService = inject(BovinService);
  private readonly uniteService = inject(UniteProductionService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly statuts = Object.values(StatutBovin);
  protected readonly sexes = Object.values(SexeBovin);

  protected readonly bovinId = signal<number | null>(null);
  protected readonly unites = signal<IUniteProductionResponse[]>([]);
  protected readonly meres = signal<IBovinResponse[]>([]);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected bovin: IBovinRequest = this.bovinVide();

  protected readonly urlAnnulation = computed(() =>
    this.bovinId() ? ['/bovins', this.bovinId()] : ['/bovins'],
  );

  ngOnInit(): void {
    this.uniteService.lister(undefined, undefined, 1, 200).subscribe({
      next: (page) => this.unites.set(page.data ?? []),
      error: () => this.unites.set([]),
    });

    this.bovinService.lister({ presents: true }, 1, 200).subscribe({
      next: (page) => this.meres.set((page.data ?? []).filter((b) => b.sexe === SexeBovin.FEMELLE)),
      error: () => this.meres.set([]),
    });

    const id = this.route.snapshot.paramMap.get('id');
    if (!id) {
      return;
    }
    this.bovinId.set(Number(id));
    this.charger(Number(id));
  }

  private bovinVide(): IBovinRequest {
    return {
      unite_production_id: null,
      mere_id: null,
      numero_boucle: '',
      nom: '',
      race: '',
      sexe: SexeBovin.FEMELLE,
      date_naissance: '',
      statut: StatutBovin.VEAU,
      rang_lactation: 0,
      date_dernier_velage: null,
      prix_acquisition: null,
    };
  }

  protected charger(id: number): void {
    this.bovinService.trouver(id).subscribe({
      next: (bovin) => {
        this.bovin = {
          unite_production_id: bovin.unite_production_id,
          mere_id: bovin.mere_id,
          numero_boucle: bovin.numero_boucle,
          nom: bovin.nom,
          race: bovin.race,
          sexe: bovin.sexe,
          date_naissance: bovin.date_naissance ?? '',
          statut: bovin.statut,
          rang_lactation: bovin.rang_lactation,
          date_dernier_velage: bovin.date_dernier_velage,
          prix_acquisition: null,
        };
        this.soumis.set(false);
        this.erreurs.reinitialiser();
      },
      error: () => this.erreurs.global.set('Bovin introuvable.'),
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

    const id = this.bovinId();
    const requete = id
      ? this.bovinService.modifier(id, this.bovin)
      : this.bovinService.creer(this.bovin);

    requete.subscribe({
      next: (bovin) => {
        this.enregistrement.set(false);
        void this.router.navigate(['/bovins', bovin.id]);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.bovin));
      },
    });
  }
}
