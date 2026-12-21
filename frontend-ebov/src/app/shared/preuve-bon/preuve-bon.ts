import { DatePipe } from '@angular/common';
import { Component, computed, effect, inject, input, signal } from '@angular/core';
import qrcode from 'qrcode-generator';
import { ArPipe } from '../../core/pipes/ar-pipe';
import { LibellePipe } from '../../core/pipes/libelle-pipe';
import { VerificationService } from '../../services/verification/verification-service';
import { Icone } from '../icone/icone';

interface IDocumentSigne {
  date?: string;
  montant?: string;
  prix_unitaire?: string | null;
  quantite?: string | null;
  recette_id?: number;
  type?: string;
}

@Component({
  imports: [ArPipe, DatePipe, Icone, LibellePipe],
  selector: 'app-preuve-bon',
  styleUrl: './preuve-bon.scss',
  templateUrl: './preuve-bon.html',
})
export class PreuveBon {
  readonly signature = input.required<string>();
  readonly documentSigne = input<string | null>(null);
  readonly lien = input<string | null>(null);
  readonly jeton = input<string | null>(null);

  private readonly verificationService = inject(VerificationService);

  protected readonly etat = signal<'verification' | 'authentique' | 'altere' | 'erreur'>('verification');
  protected readonly controles = signal<{ signature: boolean; chainage: boolean } | null>(null);
  protected readonly copie = signal(false);
  private readonly octets = signal<number[]>([]);

  constructor() {
    effect(() => {
      const texte = this.documentSigne() ?? this.signature();
      void this.calculerEmpreinte(texte);
    });

    effect(() => {
      const jeton = this.jeton();
      if (jeton) {
        this.verifier(jeton);
      }
    });
  }

  protected reverifier(): void {
    const jeton = this.jeton();
    if (jeton) {
      this.verifier(jeton);
    }
  }

  private verifier(jeton: string): void {
    this.etat.set('verification');
    this.verificationService.verifier(jeton).subscribe({
      next: (resultat) => {
        this.controles.set(resultat.controles ?? null);
        this.etat.set(resultat.authentique ? 'authentique' : 'altere');
      },
      error: () => {
        this.controles.set(null);
        this.etat.set('erreur');
      },
    });
  }

  protected readonly algorithme = computed(() => {
    const signature = this.signature();
    const position = signature.indexOf(':');
    return position > 0 ? signature.slice(0, position) : 'rsa';
  });

  protected readonly libelleAlgorithme = computed(() => {
    const code = this.algorithme();
    return code.includes('pss') ? 'RSA-PSS · SHA-256' : code.includes('pkcs1') ? 'RSA · SHA-256' : code;
  });

  protected readonly document = computed<IDocumentSigne | null>(() => {
    const brut = this.documentSigne();
    if (!brut) {
      return null;
    }
    try {
      return JSON.parse(brut) as IDocumentSigne;
    } catch {
      return null;
    }
  });

  protected readonly empreinteCourte = computed(() => {
    const hex = this.octets().map((octet) => octet.toString(16).padStart(2, '0')).join('');
    return hex === '' ? '' : `${hex.slice(0, 8)} ${hex.slice(8, 16)} … ${hex.slice(-8)}`;
  });

  protected readonly motif = computed(() => {
    const octets = this.octets();
    if (octets.length < 15) {
      return [];
    }
    const cellules: { x: number; y: number; ton: number }[] = [];
    for (let ligne = 0; ligne < 5; ligne++) {
      for (let colonne = 0; colonne < 3; colonne++) {
        const octet = octets[ligne * 3 + colonne];
        if (octet & 1) {
          const ton = (octet >> 1) & 1;
          cellules.push({ x: colonne, y: ligne, ton });
          if (colonne < 2) {
            cellules.push({ x: 4 - colonne, y: ligne, ton });
          }
        }
      }
    }
    return cellules;
  });

  protected readonly qr = computed(() => {
    const lien = this.lien();
    if (!lien) {
      return null;
    }
    const code = qrcode(0, 'M');
    code.addData(lien);
    code.make();
    const taille = code.getModuleCount();
    let chemin = '';
    for (let ligne = 0; ligne < taille; ligne++) {
      for (let colonne = 0; colonne < taille; colonne++) {
        if (code.isDark(ligne, colonne)) {
          chemin += `M${colonne},${ligne}h1v1h-1z`;
        }
      }
    }
    return { taille, chemin };
  });

  protected readonly tailleSignature = computed(() => this.signature().length);

  private async calculerEmpreinte(texte: string): Promise<void> {
    if (typeof crypto === 'undefined' || !crypto.subtle) {
      return;
    }
    const condense = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(texte));
    this.octets.set(Array.from(new Uint8Array(condense)));
  }

  protected async copierLien(): Promise<void> {
    const lien = this.lien();
    if (!lien || typeof navigator === 'undefined' || !navigator.clipboard) {
      return;
    }
    await navigator.clipboard.writeText(lien);
    this.copie.set(true);
    setTimeout(() => this.copie.set(false), 2000);
  }
}
