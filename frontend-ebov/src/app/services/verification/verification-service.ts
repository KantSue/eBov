import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { IVerificationResponse } from '../../models';
import { API } from '../../core/api';

@Injectable({
    providedIn: 'root'
})
export class VerificationService {
    private apiurl = `${API}/verifier`;
    private http = inject(HttpClient);

    verifier(jeton: string): Observable<IVerificationResponse> {
        return this.http.get<IVerificationResponse>(`${this.apiurl}/${jeton}`);
    }
}
