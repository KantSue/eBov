# frontend-ebov

Interface Angular d'eBov, le suivi d'élevage laitier. Elle consomme l'API
du dossier `../backend` et n'a aucune logique métier propre : tout ce qui
est décidé l'est côté serveur.

## Démarrer

```bash
npm install
npm start          # http://localhost:4200
```

Le backend doit tourner en parallèle :

```bash
cd ../backend
php artisan serve  # http://localhost:8000
```

## Comptes de démonstration

Le jeu de démonstration du backend les crée, tous avec le mot de passe
`motdepasse` ; l'écran de connexion les liste et remplit le formulaire au
clic.

```bash
cd ../backend
php artisan migrate:fresh --seed
```

| Compte | Rôle |
|---|---|
| `admin@ebov.mg` | super-administrateur de la plateforme |
| `gerant@ambatolampy.mg` | gérant |
| `responsable@ambatolampy.mg` | responsable d'élevage |
| `trayeur@ambatolampy.mg` | trayeur |
| `veterinaire@ambatolampy.mg` | vétérinaire |
| `comptable@ambatolampy.mg` | comptable |

Les mêmes rôles existent sur `@antsirabe.mg`, seconde exploitation qui sert
de témoin : rien ne doit filtrer d'un locataire à l'autre.

L'adresse de l'API est fixée dans [`src/app/core/api.ts`](src/app/core/api.ts).

## Structure

```
src/app/
  core/          authentification, formulaires, libellés, pipes
    auth/        service de session, garde de route, intercepteur HTTP
    pipes/       ar, nombre, litres, libelle
  models/        contrat de l'API, en miroir des ressources Laravel
    enums/       valeurs stables du backend (statuts, rôles, catégories)
    request/     corps envoyés
    response/    corps reçus
  services/      un service HTTP par ressource de l'API
  layout/        coque, menu latéral, menu de compte
  shared/        badge, icône, KPI, messages, pagination, période
  components/    un dossier par écran
```

## Conventions

- **Authentification.** Jeton Sanctum conservé dans le stockage local et
  renvoyé par `auth-interceptor` en `Authorization: Bearer`. Un 401 efface
  la session et renvoie vers la connexion.
- **Rôles.** Ceux d'eBov ne forment pas une hiérarchie : un vétérinaire
  n'est ni au-dessus ni au-dessous d'un comptable. `AuthService.aRole()`
  teste donc l'appartenance à un ensemble, comme les policies du serveur.
  Masquer un bouton ne protège rien — le serveur refuse — mais évite de
  proposer un écran qui répondrait 403.
- **Pagination.** Laravel numérote ses pages à partir de 1 et renvoie
  `{ data, links, meta }` ; le composant `app-pagination` suit cette forme.
- **Erreurs de formulaire.** `ErreursServeur` répartit le contenu de
  `errors` (422) champ par champ, et remonte dans un bandeau global les
  messages qui ne correspondent à aucun champ affiché.
- **Écritures scellées.** Traites et soins ne se modifient ni ne se
  suppriment : ils sont chaînés par empreintes. Une traite erronée
  s'annule avec un motif et reste visible, barrée.

## Écrans

| Écran | Rôles |
|---|---|
| Tableau de bord, alertes | tous |
| Troupeau, traites, soins, activités | tous en lecture ; saisie selon le rôle |
| Unités de production, campagnes, stocks | tous en lecture ; gérant et responsable d'élevage en écriture |
| Clients, bons de livraison | gérant, comptable, responsable d'élevage |
| Dépenses, marge | rôles financiers |
| Équipe, intégrité, journal d'audit | gérant |
| Vérification d'un bon (`/verifier/:jeton`) | public, sans compte |

## Tests

```bash
npm test
```
