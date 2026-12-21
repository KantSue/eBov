import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import {
    IDetailLigneAuditResponse,
    IDonneeResponse,
    IFiltreAuditRequest,
    IListeAuditResponse,
} from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class JournalAuditService {
    private apiurl = `${API}/journal-audit`;
    private http = inject(HttpClient);

    lister(
    filtre: IFiltreAuditRequest = {},
    page: number = 1,
    parPage: number = 50
    ): Observable<IListeAuditResponse> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (filtre.action) params = params.set("action", filtre.action);
        if (filtre.entite_type?.trim()) params = params.set("entite_type", filtre.entite_type.trim());
        if (filtre.entite_id != null) params = params.set("entite_id", filtre.entite_id);
        if (filtre.user_id != null) params = params.set("user_id", filtre.user_id);
        if (filtre.depuis) params = params.set("depuis", filtre.depuis);
        if (filtre.jusqua) params = params.set("jusqua", filtre.jusqua);
        return this.http.get<IListeAuditResponse>(this.apiurl, { params });
    }

    trouver(id: number): Observable<IDetailLigneAuditResponse> {
        return this.http
            .get<IDonneeResponse<IDetailLigneAuditResponse>>(`${this.apiurl}/${id}`)
            .pipe(map(({ data }) => data));
    }
}
