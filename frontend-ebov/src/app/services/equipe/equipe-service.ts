import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    IDonneeResponse,
    IEquipeRequest,
    IPageResponse,
    IUtilisateurResponse,
    Role,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class EquipeService {
    private apiurl = `${API}/equipe`;
    private http = inject(HttpClient);

    creer(data: IEquipeRequest): Observable<IUtilisateurResponse> {
        return this.http
            .post<IDonneeResponse<IUtilisateurResponse>>(this.apiurl, data)
            .pipe(map(({ data: membre }) => membre));
    }

    lister(
    recherche: string = "",
    role?: Role,
    actifsSeulement: boolean = false,
    page: number = 1,
    parPage: number = 25
    ): Observable<IPageResponse<IUtilisateurResponse>> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (recherche.trim()) params = params.set("recherche", recherche.trim());
        if (role) params = params.set("role", role);
        if (actifsSeulement) params = params.set("actifs_seulement", 1);
        return this.http.get<IPageResponse<IUtilisateurResponse>>(this.apiurl, { params });
    }

    trouver(id: number): Observable<IUtilisateurResponse> {
        return this.http
            .get<IDonneeResponse<IUtilisateurResponse>>(`${this.apiurl}/${id}`)
            .pipe(map(({ data }) => data));
    }

    modifier(id: number, data: Partial<IEquipeRequest>): Observable<IUtilisateurResponse> {
        return this.http
            .put<IDonneeResponse<IUtilisateurResponse>>(`${this.apiurl}/${id}`, data)
            .pipe(map(({ data: membre }) => membre));
    }
}
