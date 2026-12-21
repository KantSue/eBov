import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    EtatUniteProduction,
    IDonneeResponse,
    IPageResponse,
    IUniteProductionRequest,
    IUniteProductionResponse,
    TypeUniteProduction,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class UniteProductionService {
    private apiurl = `${API}/unites-production`;
    private http = inject(HttpClient);

    creer(data: IUniteProductionRequest): Observable<IUniteProductionResponse> {
        return this.http
            .post<IDonneeResponse<IUniteProductionResponse>>(this.apiurl, data)
            .pipe(map(({ data: unite }) => unite));
    }

    lister(
    type?: TypeUniteProduction,
    etat?: EtatUniteProduction,
    page: number = 1,
    parPage: number = 25,
    avecOccupation: boolean = false
    ): Observable<IPageResponse<IUniteProductionResponse>> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (type) params = params.set("type", type);
        if (etat) params = params.set("etat", etat);
        if (avecOccupation) params = params.set("avec_occupation", 1);
        return this.http.get<IPageResponse<IUniteProductionResponse>>(this.apiurl, { params });
    }

    trouver(id: number): Observable<IUniteProductionResponse> {
        return this.http
            .get<IDonneeResponse<IUniteProductionResponse>>(`${this.apiurl}/${id}`)
            .pipe(map(({ data }) => data));
    }

    modifier(id: number, data: IUniteProductionRequest): Observable<IUniteProductionResponse> {
        return this.http
            .put<IDonneeResponse<IUniteProductionResponse>>(`${this.apiurl}/${id}`, data)
            .pipe(map(({ data: unite }) => unite));
    }

    supprimer(id: number): Observable<void> {
        return this.http.delete<void>(`${this.apiurl}/${id}`);
    }
}
