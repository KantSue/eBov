import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { Role } from '../../models';
import { AuthService } from './auth-service';

export const connexionGuard: CanActivateFn = () => {
    const auth = inject(AuthService);
    const router = inject(Router);
    if (auth.connecte) {
        return true;
    }
    return router.createUrlTree(['/connexion']);
};

export function roleGuard(...roles: Role[]): CanActivateFn {
    return () => {
        const auth = inject(AuthService);
        const router = inject(Router);
        if (!auth.connecte) {
            return router.createUrlTree(['/connexion']);
        }
        return auth.aRole(...roles) ? true : router.createUrlTree(['/acces-refuse']);
    };
}
