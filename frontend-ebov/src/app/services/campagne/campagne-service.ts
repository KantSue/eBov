import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    ICampagneRequest,
    ICampagneResponse,
    IDonneeResponse,
    IPageResponse,
    IResultatsCampagneResponse,
    StatutCampagne,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class CampagneService {
    private apiurl = `${API}/campagnes`;
    private http = inject(HttpClient);

    creer(data: ICampagneRequest): Observable<ICampagneResponse> {
        return this.http
            .post<IDonneeResponse<ICampagneResponse>>(this.apiurl, data)
            .pipe(map(({ data: campagne }) => campagne));
    }

    lister(
    statut?: StatutCampagne,
    uniteProductionId?: number,
    page: number = 1,
    parPage: number = 25
    ): Observable<IPageResponse<ICampagneResponse>> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (statut) params = params.set("statut", statut);
        if (uniteProductionId != null) params = params.set("unite_production_id", uniteProductionId);
        return this.http.get<IPageResponse<ICampagneResponse>>(this.apiurl, { params });
    }

    trouver(id: number): Observable<ICampagneResponse> {
        return this.http
            .get<IDonneeResponse<ICampagneResponse>>(`${this.apiurl}/${id}`)
            .pipe(map(({ data }) => data));
    }

    modifier(id: number, data: ICampagneRequest): Observable<ICampagneResponse> {
        return this.http
            .put<IDonneeResponse<ICampagneResponse>>(`${this.apiurl}/${id}`, data)
            .pipe(map(({ data: campagne }) => campagne));
    }

    supprimer(id: number): Observable<void> {
        return this.http.delete<void>(`${this.apiurl}/${id}`);
    }

    cloturer(id: number): Observable<ICampagneResponse> {
        return this.http
            .post<IDonneeResponse<ICampagneResponse>>(`${this.apiurl}/${id}/cloturer`, null)
            .pipe(map(({ data }) => data));
    }

    resultats(id: number): Observable<IResultatsCampagneResponse> {
        return this.http.get<IResultatsCampagneResponse>(`${this.apiurl}/${id}/resultats`);
    }
}
