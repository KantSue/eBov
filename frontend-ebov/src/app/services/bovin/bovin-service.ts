import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    IBovinRequest,
    IBovinResponse,
    IDonneeResponse,
    IDossierBovinResponse,
    IFiltreBovinRequest,
    IPageResponse,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class BovinService {
    private apiurl = `${API}/bovins`;
    private http = inject(HttpClient);

    creer(data: IBovinRequest): Observable<IBovinResponse> {
        return this.http
            .post<IDonneeResponse<IBovinResponse>>(this.apiurl, data)
            .pipe(map(({ data: bovin }) => bovin));
    }

    lister(
    filtre: IFiltreBovinRequest = {},
    page: number = 1,
    parPage: number = 25
    ): Observable<IPageResponse<IBovinResponse>> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (filtre.recherche?.trim()) params = params.set("recherche", filtre.recherche.trim());
        if (filtre.statut) params = params.set("statut", filtre.statut);
        if (filtre.race?.trim()) params = params.set("race", filtre.race.trim());
        if (filtre.unite_production_id != null) params = params.set("unite_production_id", filtre.unite_production_id);
        if (filtre.presents) params = params.set("presents", 1);
        if (filtre.en_lactation) params = params.set("en_lactation", 1);
        return this.http.get<IPageResponse<IBovinResponse>>(this.apiurl, { params });
    }

    trouver(id: number): Observable<IBovinResponse> {
        return this.http
            .get<IDonneeResponse<IBovinResponse>>(`${this.apiurl}/${id}`)
            .pipe(map(({ data }) => data));
    }

    dossier(id: number): Observable<IDossierBovinResponse> {
        return this.http.get<IDossierBovinResponse>(`${this.apiurl}/${id}/dossier`);
    }

    modifier(id: number, data: IBovinRequest): Observable<IBovinResponse> {
        return this.http
            .put<IDonneeResponse<IBovinResponse>>(`${this.apiurl}/${id}`, data)
            .pipe(map(({ data: bovin }) => bovin));
    }
}
