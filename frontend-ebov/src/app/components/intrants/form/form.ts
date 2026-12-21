import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule, NgForm, NgModel } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { champInvalide, ErreursServeur, messageChamp } from '../../../core/formulaires';
import { LibellePipe } from '../../../core/pipes/libelle-pipe';
import { CategorieIntrant, IIntrantRequest } from '../../../models';
import { IntrantService } from '../../../services/intrant/intrant-service';
import { Icone } from '../../../shared/icone/icone';

@Component({
  imports: [FormsModule, Icone, LibellePipe, RouterLink],
  selector: 'app-intrants-form',
  styleUrl: './form.scss',
  templateUrl: './form.html',
})
export class Form implements OnInit {
  private readonly intrantService = inject(IntrantService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly categories = Object.values(CategorieIntrant);

  protected readonly intrantId = signal<number | null>(null);
  protected readonly enregistrement = signal(false);
  protected readonly soumis = signal(false);
  protected readonly erreurs = new ErreursServeur();

  protected intrant: IIntrantRequest = this.intrantVide();

  protected readonly urlAnnulation = computed(() =>
    this.intrantId() ? ['/intrants', this.intrantId()] : ['/intrants'],
  );

  ngOnInit(): void {
    const id = this.route.snapshot.paramMap.get('id');
    if (!id) {
      return;
    }
    this.intrantId.set(Number(id));
    this.charger(Number(id));
  }

  private intrantVide(): IIntrantRequest {
    return {
      nom: '',
      categorie: CategorieIntrant.ALIMENT,
      unite: '',
      seuil_alerte: null,
      delai_attente_lait_jours: null,
    };
  }

  protected charger(id: number): void {
    this.intrantService.trouver(id).subscribe({
      next: (intrant) => {
        this.intrant = {
          nom: intrant.nom,
          categorie: intrant.categorie,
          unite: intrant.unite,
          seuil_alerte: intrant.seuil_alerte,
          delai_attente_lait_jours: intrant.delai_attente_lait_jours,
        };
        this.soumis.set(false);
        this.erreurs.reinitialiser();
      },
      error: () => this.erreurs.global.set('Intrant introuvable.'),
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

    const id = this.intrantId();
    const requete = id
      ? this.intrantService.modifier(id, this.intrant)
      : this.intrantService.creer(this.intrant);

    requete.subscribe({
      next: (intrant) => {
        this.enregistrement.set(false);
        void this.router.navigate(['/intrants', intrant.id]);
      },
      error: (erreur: HttpErrorResponse) => {
        this.enregistrement.set(false);
        this.erreurs.appliquer(erreur, Object.keys(this.intrant));
      },
    });
  }
}
