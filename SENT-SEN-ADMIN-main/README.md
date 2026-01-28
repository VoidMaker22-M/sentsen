# SENT SEN - Interface Admin Web

Interface d'administration pour la plateforme SENT SEN.

## Technologies

- **React 18** + **TypeScript**
- **Vite** (build tool)
- **React Router** (routing)
- **React Query** (server state management)
- **Axios** (HTTP client)

## Installation

```bash
npm install
```

## Configuration

### Variables d'environnement

Créer un fichier `.env` :

```env
VITE_API_BASE_URL=http://localhost:8000
```

## Développement

```bash
npm run dev
```

L'application sera accessible sur `http://localhost:3000`.

Le proxy Vite redirige les requêtes `/api/*` vers le backend Symfony (`http://localhost:8000`).

## Build

```bash
npm run build
```

## Architecture

```
src/
├── api/              # Client API + interceptors
├── services/         # Services (auth, etc.)
├── hooks/            # Custom hooks (React Query)
├── components/       # Composants réutilisables
├── pages/            # Pages de l'application
├── types/            # Types TypeScript (DTOs)
├── utils/            # Utilitaires
├── guards/           # Guards de protection de routes
└── router/           # Configuration React Router
```

## Authentification

L'application utilise JWT avec refresh token. Le mécanisme de refresh est géré automatiquement par les interceptors Axios.

## Protection des routes

Toutes les routes sont protégées par `ROLE_ADMIN`. Le guard vérifie l'authentification et les permissions avant de rendre les pages.
