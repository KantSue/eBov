# eBov – SaaS de gestion d'exploitation laitière

Plateforme SaaS multi-exploitations pour piloter un élevage laitier : bovins, production laitière, traitements, stocks d'intrants, clients, recettes, dépenses et tableau de bord financier.

Le point fort du projet : **l'intégrité des données financières est vérifiable cryptographiquement**. Chaque recette émise est signée, chaînée par empreintes et scellée chaque jour dans un arbre de Merkle. Toute modification directe en base est détectée.

## Fonctionnalités

- **Élevage** : bovins et dossier individuel, unités de production, campagnes (clôture et résultats), activités.
- **Production et santé** : production laitière (avec annulation), volume du jour, traitements.
- **Stocks** : intrants, mouvements de stock, alertes de stock critique.
- **Finance** : clients, recettes (émission puis encaissement), dépenses, marge, classement des campagnes, coût d'alimentation.
- **Équipe et rôles** : `super_admin`, `gerant`, `responsable_elevage`, `trayeur`, `veterinaire`, `comptable`.
- **Notifications** et **journal d'audit**.
- **Intégrité** : scellement quotidien, vérification des chaînes et des journées, vérification publique d'un bon par lien.

## Architecture

```
┌──────────────────┐   REST /api/v1   ┌───────────────────┐   HTTP    ┌──────────────────────┐
│ frontend-ebov    │ ───────────────► │ backend           │ ────────► │ backend/crypto       │
│ Angular 22 (SSR) │ ◄─────────────── │ Laravel 13        │ ◄──────── │ Python / FastAPI     │
│ port 4200        │                  │ Sanctum · port 8000│          │ port 8001            │
└──────────────────┘                  └───────────────────┘           └──────────────────────┘
```

| Dossier | Rôle |
|---|---|
| [frontend-ebov/](frontend-ebov/) | Interface Angular (rendu serveur), un composant par module métier. |
| [backend/](backend/) | API REST versionnée Laravel : contrôleurs, services métier, modèles Eloquent, authentification Sanctum, rôles. |
| [backend/crypto/](backend/crypto/) | Service de cryptographie isolé, appelé par l'API. |

### Sécurité et cryptographie

- Chiffrement **AES-256-GCM** des données sensibles.
- **Enveloppe de clé RSA-OAEP** : une clé par exploitation, protégée par une clé maître.
- Signatures **RSA-PSS (SHA-256)** des recettes émises.
- Empreintes **HMAC-SHA256** chaînées entre elles, et **racine de Merkle** scellée chaque jour.
- Le service Python peut être protégé par un jeton (`EBOV_CRYPTO_JETON`).
- Limitation du débit (`throttle`) sur l'inscription, la connexion et la vérification publique.

## Technologies

Laravel 13 · PHP 8.3 · Laravel Sanctum · Eloquent · SQLite · Python · FastAPI · `cryptography` · Angular 22 · TypeScript · SSR (Express) · PHPUnit · pytest · Vitest

## Installation

Prérequis : PHP 8.3+, Composer, Node.js + npm, Python 3.

```bash
# 1. Service de cryptographie
cd backend/crypto
pip install -r requirements.txt

# 2. API
cd ../
composer install
cp .env.example .env
php artisan key:generate

# 3. Interface
cd ../frontend-ebov
npm install
```

## Lancement

Les trois services se lancent dans des terminaux séparés, **le service crypto en premier**.

```bash
# 1. Service crypto
cd backend/crypto && python -m uvicorn main:app --host 127.0.0.1 --port 8001

# 2. API
cd backend && php artisan serve

# 3. Interface
cd frontend-ebov && npm start
```

Charger les données de démonstration (dans un 4e terminal) :

```bash
cd backend && php artisan migrate:fresh --seed
```

En cas d'erreur de clé pendant le seeder :

```bash
cd backend && php artisan ebov:cles-maitres
```

## Démonstration : détection d'une fraude

1. Falsifier directement en base le montant d'une recette signée :

   ```sql
   UPDATE recettes SET montant = montant * 2
   WHERE exploitation_id = 1 AND signature IS NOT NULL ORDER BY id LIMIT 1;
   ```

2. Ouvrir la page **Intégrité** : la falsification est détectée (signature et chaîne invalides).

3. Rétablir la valeur :

   ```sql
   UPDATE recettes SET montant = montant / 2
   WHERE exploitation_id = 1 AND signature IS NOT NULL ORDER BY id LIMIT 1;
   ```

## Tests

```bash
cd backend && php artisan test        # API (PHPUnit)
cd backend/crypto && pytest           # service de cryptographie
cd frontend-ebov && npm test          # interface (Vitest)
```
