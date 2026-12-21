import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { LibellePipe } from '../../core/pipes/libelle-pipe';
import { ArPipe } from '../../core/pipes/ar-pipe';
import { IVerificationResponse } from '../../models';
import { VerificationService } from '../../services/verification/verification-service';
import { Icone } from '../../shared/icone/icone';

@Component({
  imports: [ArPipe, DatePipe, Icone, LibellePipe],
  selector: 'app-verification',
  styleUrl: './verification.scss',
  templateUrl: './verification.html',
})
export class Verification implements OnInit {
  private readonly verificationService = inject(VerificationService);
  private readonly route = inject(ActivatedRoute);

  protected readonly resultat = signal<IVerificationResponse | null>(null);
  protected readonly chargement = signal(true);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    const jeton = this.route.snapshot.paramMap.get('jeton') ?? '';
    this.verificationService.verifier(jeton).subscribe({
      next: (resultat) => {
        this.resultat.set(resultat);
        this.chargement.set(false);
      },
      error: () => {
        this.erreur.set("Ce bon n'a pas pu être vérifié.");
        this.chargement.set(false);
      },
    });
  }
}
