import { inject } from '@angular/core';
import { CanActivateFn, Router, Routes } from '@angular/router';
import { connexionGuard, roleGuard } from './core/auth/auth-guard';
import { AuthService } from './core/auth/auth-service';
import { Coque } from './layout/coque/coque';
import { Role, ROLES_ADMINISTRATEURS, ROLES_COMMERCIAUX, ROLES_ELEVEURS, ROLES_FINANCIERS, ROLES_SOIGNANTS, ROLES_TRAITE } from './models';

const accueilGuard: CanActivateFn = () => {
    const auth = inject(AuthService);
    const router = inject(Router);
    return router.createUrlTree([auth.connecte ? '/tableau-bord' : '/connexion']);
};

export const routes: Routes = [
    {
        path: 'connexion',
        loadComponent: () => import('./components/connexion/connexion').then((m) => m.Connexion),
    },
    {
        path: 'inscription',
        loadComponent: () =>
            import('./components/inscription/inscription').then((m) => m.Inscription),
    },
    {
        path: 'verifier/:jeton',
        loadComponent: () =>
            import('./components/verification/verification').then((m) => m.Verification),
    },
    {
        path: '',
        component: Coque,
        canActivate: [connexionGuard],
        children: [
            { path: '', canActivate: [accueilGuard], children: [] },
            {
                path: 'tableau-bord',
                loadComponent: () =>
                    import('./components/tableau-bord/tableau-bord').then((m) => m.TableauBord),
            },
            {
                path: 'notifications',
                loadComponent: () =>
                    import('./components/notifications/notifications').then((m) => m.Notifications),
            },

            {
                path: 'bovins',
                loadComponent: () => import('./components/bovins/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'bovins/nouveau',
                canActivate: [roleGuard(...ROLES_ELEVEURS)],
                loadComponent: () => import('./components/bovins/form/form').then((m) => m.Form),
            },
            {
                path: 'bovins/:id/modifier',
                canActivate: [roleGuard(...ROLES_ELEVEURS)],
                loadComponent: () => import('./components/bovins/form/form').then((m) => m.Form),
            },
            {
                path: 'bovins/:id',
                loadComponent: () =>
                    import('./components/bovins/details/details').then((m) => m.Details),
            },

            {
                path: 'productions',
                loadComponent: () =>
                    import('./components/productions/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'productions/nouveau',
                canActivate: [roleGuard(...ROLES_TRAITE)],
                loadComponent: () =>
                    import('./components/productions/form/form').then((m) => m.Form),
            },

            {
                path: 'traitements',
                loadComponent: () =>
                    import('./components/traitements/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'traitements/nouveau',
                canActivate: [roleGuard(...ROLES_SOIGNANTS)],
                loadComponent: () =>
                    import('./components/traitements/form/form').then((m) => m.Form),
            },

            {
                path: 'activites',
                loadComponent: () =>
                    import('./components/activites/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'activites/nouveau',
                loadComponent: () => import('./components/activites/form/form').then((m) => m.Form),
            },
            {
                path: 'activites/:id/modifier',
                loadComponent: () => import('./components/activites/form/form').then((m) => m.Form),
            },

            {
                path: 'unites-production',
                loadComponent: () =>
                    import('./components/unites-production/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'unites-production/nouveau',
                canActivate: [roleGuard(...ROLES_ELEVEURS)],
                loadComponent: () =>
                    import('./components/unites-production/form/form').then((m) => m.Form),
            },
            {
                path: 'unites-production/:id/modifier',
                canActivate: [roleGuard(...ROLES_ELEVEURS)],
                loadComponent: () =>
                    import('./components/unites-production/form/form').then((m) => m.Form),
            },
            {
                path: 'unites-production/:id',
                loadComponent: () =>
                    import('./components/unites-production/details/details').then((m) => m.Details),
            },

            {
                path: 'campagnes',
                loadComponent: () =>
                    import('./components/campagnes/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'campagnes/nouveau',
                canActivate: [roleGuard(...ROLES_ELEVEURS)],
                loadComponent: () => import('./components/campagnes/form/form').then((m) => m.Form),
            },
            {
                path: 'campagnes/:id/modifier',
                canActivate: [roleGuard(...ROLES_ELEVEURS)],
                loadComponent: () => import('./components/campagnes/form/form').then((m) => m.Form),
            },
            {
                path: 'campagnes/:id',
                loadComponent: () =>
                    import('./components/campagnes/details/details').then((m) => m.Details),
            },

            {
                path: 'intrants',
                loadComponent: () =>
                    import('./components/intrants/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'intrants/nouveau',
                canActivate: [roleGuard(...ROLES_ELEVEURS)],
                loadComponent: () => import('./components/intrants/form/form').then((m) => m.Form),
            },
            {
                path: 'intrants/:id/modifier',
                canActivate: [roleGuard(...ROLES_ELEVEURS)],
                loadComponent: () => import('./components/intrants/form/form').then((m) => m.Form),
            },
            {
                path: 'intrants/:id',
                loadComponent: () =>
                    import('./components/intrants/details/details').then((m) => m.Details),
            },

            {
                path: 'clients',
                canActivate: [roleGuard(...ROLES_COMMERCIAUX)],
                loadComponent: () => import('./components/clients/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'clients/nouveau',
                canActivate: [roleGuard(...ROLES_FINANCIERS)],
                loadComponent: () => import('./components/clients/form/form').then((m) => m.Form),
            },
            {
                path: 'clients/:id/modifier',
                canActivate: [roleGuard(...ROLES_FINANCIERS)],
                loadComponent: () => import('./components/clients/form/form').then((m) => m.Form),
            },

            {
                path: 'recettes',
                canActivate: [roleGuard(...ROLES_COMMERCIAUX)],
                loadComponent: () =>
                    import('./components/recettes/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'recettes/nouveau',
                canActivate: [roleGuard(...ROLES_FINANCIERS)],
                loadComponent: () => import('./components/recettes/form/form').then((m) => m.Form),
            },
            {
                path: 'recettes/:id/modifier',
                canActivate: [roleGuard(...ROLES_FINANCIERS)],
                loadComponent: () => import('./components/recettes/form/form').then((m) => m.Form),
            },
            {
                path: 'recettes/:id',
                canActivate: [roleGuard(...ROLES_COMMERCIAUX)],
                loadComponent: () =>
                    import('./components/recettes/details/details').then((m) => m.Details),
            },

            {
                path: 'depenses',
                canActivate: [roleGuard(...ROLES_FINANCIERS)],
                loadComponent: () =>
                    import('./components/depenses/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'depenses/nouveau',
                canActivate: [roleGuard(...ROLES_FINANCIERS)],
                loadComponent: () => import('./components/depenses/form/form').then((m) => m.Form),
            },
            {
                path: 'depenses/:id/modifier',
                canActivate: [roleGuard(...ROLES_FINANCIERS)],
                loadComponent: () => import('./components/depenses/form/form').then((m) => m.Form),
            },
            {
                path: 'finance',
                canActivate: [roleGuard(...ROLES_FINANCIERS)],
                loadComponent: () => import('./components/finance/finance').then((m) => m.Finance),
            },

            {
                path: 'equipe',
                canActivate: [roleGuard(...ROLES_ADMINISTRATEURS)],
                loadComponent: () => import('./components/equipe/liste/liste').then((m) => m.Liste),
            },
            {
                path: 'equipe/nouveau',
                canActivate: [roleGuard(...ROLES_ADMINISTRATEURS)],
                loadComponent: () => import('./components/equipe/form/form').then((m) => m.Form),
            },
            {
                path: 'equipe/:id/modifier',
                canActivate: [roleGuard(...ROLES_ADMINISTRATEURS)],
                loadComponent: () => import('./components/equipe/form/form').then((m) => m.Form),
            },
            {
                path: 'integrite',
                canActivate: [roleGuard(Role.SUPER_ADMIN, Role.GERANT)],
                loadComponent: () =>
                    import('./components/integrite/integrite').then((m) => m.Integrite),
            },
            {
                path: 'journal-audit',
                canActivate: [roleGuard(Role.SUPER_ADMIN, Role.GERANT)],
                loadComponent: () =>
                    import('./components/journal-audit/journal-audit').then((m) => m.JournalAudit),
            },

            {
                path: 'acces-refuse',
                data: {
                    statut: 403,
                    titre: 'Accès refusé',
                    message: "Votre rôle ne permet pas d'accéder à cette page.",
                },
                loadComponent: () => import('./components/erreur/erreur').then((m) => m.Erreur),
            },
            {
                path: '**',
                loadComponent: () => import('./components/erreur/erreur').then((m) => m.Erreur),
            },
        ],
    },
];
