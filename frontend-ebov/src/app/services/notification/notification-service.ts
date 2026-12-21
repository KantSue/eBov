import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { IListeNotificationsResponse } from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class NotificationService {
    private apiurl = `${API}/notifications`;
    private http = inject(HttpClient);

    lister(
    nonLuesSeulement: boolean = false,
    page: number = 1,
    parPage: number = 20
    ): Observable<IListeNotificationsResponse> {
        let params = new HttpParams().set("page", page).set("par_page", parPage);
        if (nonLuesSeulement) params = params.set("non_lues_seulement", 1);
        return this.http.get<IListeNotificationsResponse>(this.apiurl, { params });
    }

    lire(id: string): Observable<{ message: string }> {
        return this.http.post<{ message: string }>(`${this.apiurl}/${id}/lire`, null);
    }

    toutLire(): Observable<{ message: string; nombre: number }> {
        return this.http.post<{ message: string; nombre: number }>(`${this.apiurl}/tout-lire`, null);
    }
}
