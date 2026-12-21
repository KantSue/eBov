import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import {
    IClassementCampagnesResponse,
    ICoutAlimentaireResponse,
    IDepensesParCategorieResponse,
    IMargeResponse,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class FinanceService {
    private apiurl = `${API}/finance`;
    private http = inject(HttpClient);

    marge(depuis?: string, jusqua?: string): Observable<IMargeResponse> {
        return this.http.get<IMargeResponse>(`${this.apiurl}/marge`, {
            params: this.periode(depuis, jusqua),
        });
    }

    depensesParCategorie(
    depuis?: string,
    jusqua?: string
    ): Observable<IDepensesParCategorieResponse> {
        return this.http.get<IDepensesParCategorieResponse>(`${this.apiurl}/depenses`, {
            params: this.periode(depuis, jusqua),
        });
    }

    alimentation(
    depuis?: string,
    jusqua?: string,
    campagneId?: number
    ): Observable<ICoutAlimentaireResponse> {
        let params = this.periode(depuis, jusqua);
        if (campagneId) params = params.set("campagne_id", campagneId);
        return this.http.get<ICoutAlimentaireResponse>(`${this.apiurl}/alimentation`, { params });
    }

    classementCampagnes(limite: number = 5): Observable<IClassementCampagnesResponse> {
        const params = new HttpParams().set("limite", limite);
        return this.http.get<IClassementCampagnesResponse>(`${this.apiurl}/campagnes`, { params });
    }

    private periode(depuis?: string, jusqua?: string): HttpParams {
        let params = new HttpParams();
        if (depuis) params = params.set("depuis", depuis);
        if (jusqua) params = params.set("jusqua", jusqua);
        return params;
    }
}
