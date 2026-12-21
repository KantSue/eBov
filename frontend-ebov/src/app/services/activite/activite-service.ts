import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    IActiviteRequest,
    IActiviteResponse,
    IDonneeResponse,
    IFiltreActiviteRequest,
    IPageResponse,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class ActiviteService {
    private apiurl = `${API}/activites`;
    private http = inject(HttpClient);

    creer(data: IActiviteRequest): Observable<IActiviteResponse> {
        return this.http
            .post<IDonneeResponse<IActiviteResponse>>(this.apiurl, data)
            .pipe(map(({ data: activite }) => activite));
    }

    lister(
    filtre: IFiltreActiviteRequest = {},
    page: number = 1,
    parPage: number = 25,
    tri: string = 'date',
    ordre: 'asc' | 'desc' = 'desc'
    ): Observable<IPageResponse<IActiviteResponse>> {
        let params = new HttpParams()
            .set("page", page)
            .set("par_page", parPage)
            .set("tri", tri)
            .set("ordre", ordre);
        if (filtre.recherche?.trim()) params = params.set("recherche", filtre.recherche.trim());
        if (filtre.type) params = params.set("type", filtre.type);
        if (filtre.campagne_id != null) params = params.set("campagne_id", filtre.campagne_id);
        if (filtre.bovin_id != null) params = params.set("bovin_id", filtre.bovin_id);
        if (filtre.unite_production_id != null) params = params.set("unite_production_id", filtre.unite_production_id);
        if (filtre.user_id != null) params = params.set("user_id", filtre.user_id);
        if (filtre.date_debut) params = params.set("date_debut", filtre.date_debut);
        if (filtre.date_fin) params = params.set("date_fin", filtre.date_fin);
        return this.http.get<IPageResponse<IActiviteResponse>>(this.apiurl, { params });
    }

    trouver(id: number): Observable<IActiviteResponse> {
        return this.http
            .get<IDonneeResponse<IActiviteResponse>>(`${this.apiurl}/${id}`)
            .pipe(map(({ data }) => data));
    }

    modifier(id: number, data: IActiviteRequest): Observable<IActiviteResponse> {
        return this.http
            .put<IDonneeResponse<IActiviteResponse>>(`${this.apiurl}/${id}`, data)
            .pipe(map(({ data: activite }) => activite));
    }

    supprimer(id: number): Observable<void> {
        return this.http.delete<void>(`${this.apiurl}/${id}`);
    }
}
