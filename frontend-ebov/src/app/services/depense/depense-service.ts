import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    IDepenseRequest,
    IDepenseResponse,
    IDonneeResponse,
    IFiltreDepenseRequest,
    IPageResponse,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class DepenseService {
    private apiurl = `${API}/depenses`;
    private http = inject(HttpClient);

    creer(data: IDepenseRequest): Observable<IDepenseResponse> {
        return this.http
            .post<IDonneeResponse<IDepenseResponse>>(this.apiurl, data)
            .pipe(map(({ data: depense }) => depense));
    }

    lister(
    filtre: IFiltreDepenseRequest = {},
    page: number = 1,
    parPage: number = 25
    ): Observable<IPageResponse<IDepenseResponse>> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (filtre.categorie) params = params.set("categorie", filtre.categorie);
        if (filtre.campagne_id != null) params = params.set("campagne_id", filtre.campagne_id);
        if (filtre.depuis) params = params.set("depuis", filtre.depuis);
        if (filtre.jusqua) params = params.set("jusqua", filtre.jusqua);
        if (filtre.saisies_manuelles) params = params.set("saisies_manuelles", 1);
        return this.http.get<IPageResponse<IDepenseResponse>>(this.apiurl, { params });
    }

    trouver(id: number): Observable<IDepenseResponse> {
        return this.http
            .get<IDonneeResponse<IDepenseResponse>>(`${this.apiurl}/${id}`)
            .pipe(map(({ data }) => data));
    }

    modifier(id: number, data: IDepenseRequest): Observable<IDepenseResponse> {
        return this.http
            .put<IDonneeResponse<IDepenseResponse>>(`${this.apiurl}/${id}`, data)
            .pipe(map(({ data: depense }) => depense));
    }

    supprimer(id: number): Observable<void> {
        return this.http.delete<void>(`${this.apiurl}/${id}`);
    }
}
