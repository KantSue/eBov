import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    IClientRequest,
    IClientResponse,
    IDonneeResponse,
    IPageResponse,
    TypeClient,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class ClientService {
    private apiurl = `${API}/clients`;
    private http = inject(HttpClient);

    creer(data: IClientRequest): Observable<IClientResponse> {
        return this.http
            .post<IDonneeResponse<IClientResponse>>(this.apiurl, data)
            .pipe(map(({ data: client }) => client));
    }

    lister(
    recherche: string = "",
    type?: TypeClient,
    actifsSeulement: boolean = false,
    page: number = 1,
    parPage: number = 25
    ): Observable<IPageResponse<IClientResponse>> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (recherche.trim()) params = params.set("recherche", recherche.trim());
        if (type) params = params.set("type", type);
        if (actifsSeulement) params = params.set("actifs_seulement", 1);
        return this.http.get<IPageResponse<IClientResponse>>(this.apiurl, { params });
    }

    trouver(id: number): Observable<IClientResponse> {
        return this.http
            .get<IDonneeResponse<IClientResponse>>(`${this.apiurl}/${id}`)
            .pipe(map(({ data }) => data));
    }

    modifier(id: number, data: IClientRequest): Observable<IClientResponse> {
        return this.http
            .put<IDonneeResponse<IClientResponse>>(`${this.apiurl}/${id}`, data)
            .pipe(map(({ data: client }) => client));
    }

    supprimer(id: number): Observable<void> {
        return this.http.delete<void>(`${this.apiurl}/${id}`);
    }
}
