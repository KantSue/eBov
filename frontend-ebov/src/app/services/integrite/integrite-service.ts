import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import {
    ChaineIntegrite,
    IDetailChaineResponse,
    IEtatIntegriteResponse,
    IScellementRequest,
    IScellementResponse,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class IntegriteService {
    private apiurl = `${API}/integrite`;
    private http = inject(HttpClient);

    etat(): Observable<IEtatIntegriteResponse> {
        return this.http.get<IEtatIntegriteResponse>(this.apiurl);
    }

    chaine(chaine: ChaineIntegrite): Observable<IDetailChaineResponse> {
        return this.http.get<IDetailChaineResponse>(`${this.apiurl}/chaines/${chaine}`);
    }

    journee(date: string): Observable<Record<string, unknown>> {
        return this.http.get<Record<string, unknown>>(`${this.apiurl}/journees/${date}`);
    }

    sceller(data: IScellementRequest): Observable<IScellementResponse> {
        return this.http.post<IScellementResponse>(`${this.apiurl}/sceller`, data);
    }
}
