import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    IAnnulationProductionRequest,
    IDonneeResponse,
    IFiltreProductionRequest,
    IPageResponse,
    IProductionRequest,
    IProductionResponse,
    IVolumeDuJourResponse,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class ProductionService {
    private apiurl = `${API}/productions`;
    private http = inject(HttpClient);

    creer(data: IProductionRequest): Observable<IProductionResponse> {
        return this.http.post<IProductionResponse>(this.apiurl, data);
    }

    lister(
    filtre: IFiltreProductionRequest = {},
    page: number = 1,
    parPage: number = 50
    ): Observable<IPageResponse<IProductionResponse>> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (filtre.date) params = params.set("date", filtre.date);
        if (filtre.bovin_id != null) params = params.set("bovin_id", filtre.bovin_id);
        if (filtre.campagne_id != null) params = params.set("campagne_id", filtre.campagne_id);
        if (filtre.seulement_collectable) params = params.set("seulement_collectable", 1);
        return this.http.get<IPageResponse<IProductionResponse>>(this.apiurl, { params });
    }

    trouver(id: number, avecIntegrite: boolean = false): Observable<IProductionResponse> {
        const params = avecIntegrite ? new HttpParams().set("avec_integrite", 1) : undefined;
        return this.http
            .get<IDonneeResponse<IProductionResponse>>(`${this.apiurl}/${id}`, { params })
            .pipe(map(({ data }) => data));
    }

    annuler(id: number, data: IAnnulationProductionRequest): Observable<IProductionResponse> {
        return this.http
            .post<IDonneeResponse<IProductionResponse>>(`${this.apiurl}/${id}/annuler`, data)
            .pipe(map(({ data: production }) => production));
    }

    volumeDuJour(date?: string): Observable<IVolumeDuJourResponse> {
        const params = date ? new HttpParams().set("date", date) : undefined;
        return this.http.get<IVolumeDuJourResponse>(`${API}/productions-du-jour`, { params });
    }
}
