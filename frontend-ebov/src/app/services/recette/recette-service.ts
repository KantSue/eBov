import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    IDonneeResponse,
    IEncaissementRequest,
    IFiltreRecetteRequest,
    IPageResponse,
    IRecetteRequest,
    IRecetteResponse,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class RecetteService {
    private apiurl = `${API}/recettes`;
    private http = inject(HttpClient);

    creer(data: IRecetteRequest): Observable<IRecetteResponse> {
        return this.http
            .post<IDonneeResponse<IRecetteResponse>>(this.apiurl, data)
            .pipe(map(({ data: recette }) => recette));
    }

    lister(
    filtre: IFiltreRecetteRequest = {},
    page: number = 1,
    parPage: number = 25
    ): Observable<IPageResponse<IRecetteResponse>> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (filtre.client_id != null) params = params.set("client_id", filtre.client_id);
        if (filtre.statut) params = params.set("statut", filtre.statut);
        if (filtre.type) params = params.set("type", filtre.type);
        if (filtre.date_debut) params = params.set("date_debut", filtre.date_debut);
        if (filtre.date_fin) params = params.set("date_fin", filtre.date_fin);
        return this.http.get<IPageResponse<IRecetteResponse>>(this.apiurl, { params });
    }

    trouver(id: number, avecReference: boolean = false): Observable<IRecetteResponse> {
        const params = avecReference ? new HttpParams().set("avec_reference", 1) : undefined;
        return this.http
            .get<IDonneeResponse<IRecetteResponse>>(`${this.apiurl}/${id}`, { params })
            .pipe(map(({ data }) => data));
    }

    modifier(id: number, data: IRecetteRequest): Observable<IRecetteResponse> {
        return this.http
            .put<IDonneeResponse<IRecetteResponse>>(`${this.apiurl}/${id}`, data)
            .pipe(map(({ data: recette }) => recette));
    }

    supprimer(id: number): Observable<void> {
        return this.http.delete<void>(`${this.apiurl}/${id}`);
    }

    emettre(id: number): Observable<IRecetteResponse> {
        return this.http
            .post<IDonneeResponse<IRecetteResponse>>(`${this.apiurl}/${id}/emettre`, null)
            .pipe(map(({ data }) => data));
    }

    encaisser(id: number, data: IEncaissementRequest): Observable<IRecetteResponse> {
        return this.http
            .post<IDonneeResponse<IRecetteResponse>>(`${this.apiurl}/${id}/encaisser`, data)
            .pipe(map(({ data: recette }) => recette));
    }
}
