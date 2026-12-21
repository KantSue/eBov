import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { AuthService } from './auth-service';

export const authInterceptor: HttpInterceptorFn = (requete, suivant) => {
    const auth = inject(AuthService);
    const router = inject(Router);
    const jeton = auth.jeton;

    const requeteSignee = requete.clone({
        setHeaders: {
            Accept: 'application/json',
            ...(jeton ? { Authorization: `Bearer ${jeton}` } : {}),
        },
    });

    return suivant(requeteSignee).pipe(
        catchError((erreur: HttpErrorResponse) => {
            if (erreur.status === 401 && jeton !== null) {
                auth.oublier();
                void router.navigate(['/connexion']);
            }
            return throwError(() => erreur);
        }),
    );
};
