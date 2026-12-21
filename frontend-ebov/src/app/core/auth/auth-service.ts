import { HttpClient } from '@angular/common/http';
import { inject, Injectable, signal } from '@angular/core';
import { map, Observable, tap } from 'rxjs';
import {
    IConnexionRequest,
    IConnexionResponse,
    IDonneeResponse,
    IInscriptionRequest,
    IUtilisateurResponse,
    Role,
    ROLES_ADMINISTRATEURS,
    ROLES_COMMERCIAUX,
    ROLES_ELEVEURS,
    ROLES_FINANCIERS,
    ROLES_SOIGNANTS,
    ROLES_TRAITE,
} from '../../models';
import { API } from '../api';

interface ISessionStockee {
    utilisateur: IUtilisateurResponse;
    jeton: string;
}

const CLE_SESSION = 'ebov.session';

@Injectable({
    providedIn: 'root'
})
export class AuthService {
    private readonly http = inject(HttpClient);

    private readonly session = signal<ISessionStockee | null>(this.lireStockage());

    readonly utilisateur = signal<IUtilisateurResponse | null>(this.session()?.utilisateur ?? null);

    get jeton(): string | null {
        return this.session()?.jeton ?? null;
    }

    get connecte(): boolean {
        return this.session() !== null;
    }

    get exploitation(): string {
        return this.utilisateur()?.exploitation?.nom ?? '';
    }

    connexion(data: IConnexionRequest): Observable<IConnexionResponse> {
        return this.http
            .post<IConnexionResponse>(`${API}/connexion`, data)
            .pipe(tap((reponse) => this.ecrire(reponse)));
    }

    inscription(data: IInscriptionRequest): Observable<IConnexionResponse> {
        return this.http
            .post<IConnexionResponse>(`${API}/inscription`, data)
            .pipe(tap((reponse) => this.ecrire(reponse)));
    }

    rafraichir(): Observable<IUtilisateurResponse> {
        return this.http.get<IDonneeResponse<IUtilisateurResponse>>(`${API}/moi`).pipe(
            map(({ data }) => data),
            tap((utilisateur) => {
                const jeton = this.jeton;
                if (jeton !== null) {
                    this.ecrire({ utilisateur, token: jeton });
                }
            }),
        );
    }

    deconnexion(): Observable<unknown> {
        const requete = this.http.post(`${API}/deconnexion`, null);
        return requete.pipe(tap({ next: () => this.oublier(), error: () => this.oublier() }));
    }

    oublier(): void {
        this.session.set(null);
        this.utilisateur.set(null);
        if (typeof localStorage !== 'undefined') {
            localStorage.removeItem(CLE_SESSION);
        }
    }

    aRole(...roles: Role[]): boolean {
        const actuel = this.utilisateur()?.role;
        return actuel !== undefined && roles.includes(actuel);
    }

    get estSuperAdmin(): boolean {
        return this.aRole(Role.SUPER_ADMIN);
    }

    get estGerant(): boolean {
        return this.aRole(...ROLES_ADMINISTRATEURS);
    }

    get estFinancier(): boolean {
        return this.aRole(...ROLES_FINANCIERS);
    }

    get estEleveur(): boolean {
        return this.aRole(...ROLES_ELEVEURS);
    }

    get estSoignant(): boolean {
        return this.aRole(...ROLES_SOIGNANTS);
    }

    get estTrayeur(): boolean {
        return this.aRole(...ROLES_TRAITE);
    }

    get estCommercial(): boolean {
        return this.aRole(...ROLES_COMMERCIAUX);
    }

    private ecrire(reponse: IConnexionResponse): void {
        const session: ISessionStockee = {
            utilisateur: reponse.utilisateur,
            jeton: reponse.token,
        };
        this.session.set(session);
        this.utilisateur.set(session.utilisateur);
        if (typeof localStorage !== 'undefined') {
            localStorage.setItem(CLE_SESSION, JSON.stringify(session));
        }
    }

    private lireStockage(): ISessionStockee | null {
        if (typeof localStorage === 'undefined') {
            return null;
        }
        const brut = localStorage.getItem(CLE_SESSION);
        if (!brut) {
            return null;
        }
        try {
            return JSON.parse(brut) as ISessionStockee;
        } catch {
            localStorage.removeItem(CLE_SESSION);
            return null;
        }
    }
}
