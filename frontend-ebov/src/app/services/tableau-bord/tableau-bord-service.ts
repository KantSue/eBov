import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import { IEnveloppeTableauBordResponse, ITableauBordResponse } from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class TableauBordService {
    private apiurl = `${API}/tableau-bord`;
    private http = inject(HttpClient);

    indicateurs(): Observable<ITableauBordResponse> {
        return this.http
            .get<IEnveloppeTableauBordResponse>(this.apiurl)
            .pipe(map(({ donnees }) => donnees));
    }
}
