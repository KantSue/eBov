import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    CategorieIntrant,
    IApplicationMouvementResponse,
    IDonneeResponse,
    IIntrantRequest,
    IIntrantResponse,
    IMouvementStockRequest,
    IMouvementStockResponse,
    IPageResponse,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class IntrantService {
    private apiurl = `${API}/intrants`;
    private http = inject(HttpClient);

    creer(data: IIntrantRequest): Observable<IIntrantResponse> {
        return this.http
            .post<IDonneeResponse<IIntrantResponse>>(this.apiurl, data)
            .pipe(map(({ data: intrant }) => intrant));
    }

    lister(
    recherche: string = "",
    categorie?: CategorieIntrant,
    enAlerte: boolean = false,
    page: number = 1,
    parPage: number = 25
    ): Observable<IPageResponse<IIntrantResponse>> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (recherche.trim()) params = params.set("recherche", recherche.trim());
        if (categorie) params = params.set("categorie", categorie);
        if (enAlerte) params = params.set("en_alerte", 1);
        return this.http.get<IPageResponse<IIntrantResponse>>(this.apiurl, { params });
    }

    trouver(id: number): Observable<IIntrantResponse> {
        return this.http
            .get<IDonneeResponse<IIntrantResponse>>(`${this.apiurl}/${id}`)
            .pipe(map(({ data }) => data));
    }

    modifier(id: number, data: IIntrantRequest): Observable<IIntrantResponse> {
        return this.http
            .put<IDonneeResponse<IIntrantResponse>>(`${this.apiurl}/${id}`, data)
            .pipe(map(({ data: intrant }) => intrant));
    }

    supprimer(id: number): Observable<void> {
        return this.http.delete<void>(`${this.apiurl}/${id}`);
    }

    mouvement(id: number, data: IMouvementStockRequest): Observable<IApplicationMouvementResponse> {
        return this.http.post<IApplicationMouvementResponse>(`${this.apiurl}/${id}/mouvement`, data);
    }

    mouvements(
    id: number,
    page: number = 1,
    parPage: number = 50
    ): Observable<IPageResponse<IMouvementStockResponse>> {
        const params = new HttpParams().set("page", page).set("par_page", parPage);
        return this.http.get<IPageResponse<IMouvementStockResponse>>(
            `${this.apiurl}/${id}/mouvements`,
            { params },
        );
    }
}
