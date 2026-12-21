import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    ICreationTraitementResponse,
    IDonneeResponse,
    IFiltreTraitementRequest,
    IPageResponse,
    ITraitementRequest,
    ITraitementResponse,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class TraitementService {
    private apiurl = `${API}/traitements`;
    private http = inject(HttpClient);

    creer(data: ITraitementRequest): Observable<ICreationTraitementResponse> {
        return this.http.post<ICreationTraitementResponse>(this.apiurl, data);
    }

    lister(
    filtre: IFiltreTraitementRequest = {},
    page: number = 1,
    parPage: number = 25
    ): Observable<IPageResponse<ITraitementResponse>> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (filtre.bovin_id != null) params = params.set("bovin_id", filtre.bovin_id);
        if (filtre.date_debut) params = params.set("date_debut", filtre.date_debut);
        if (filtre.date_fin) params = params.set("date_fin", filtre.date_fin);
        if (filtre.sous_delai_attente) params = params.set("sous_delai_attente", 1);
        return this.http.get<IPageResponse<ITraitementResponse>>(this.apiurl, { params });
    }

    trouver(id: number): Observable<ITraitementResponse> {
        return this.http
            .get<IDonneeResponse<ITraitementResponse>>(`${this.apiurl}/${id}`)
            .pipe(map(({ data }) => data));
    }
}
