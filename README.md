# Food Delivery Management Platform

Laravel 13 + PHP 8.6 + React (Inertia) foundation for a Swiggy/Zomato-style backend, with Docker for local/production-oriented development.

Business features are intentionally not implemented yet — this repo is the architecture and environment base.

## Stack

| Layer | Choice |
|-------|--------|
| PHP | **8.6** (Docker: `php:8.6-fpm-bookworm`) |
| Framework | Laravel **13.44+** (PHP 8.6-ready) |
| Frontend | **React 19 + Inertia.js + Vite + TypeScript + Tailwind 4** |
| HTTP | Nginx → PHP-FPM |
| Database | MySQL 8.4 |
| Cache / queue / sessions | Redis 7 |
| Mail (local) | Mailpit |
| Extensions installer | `install-php-extensions` (PECL removed in PHP 8.6 images) |

## Why React inside Laravel (Inertia)

Use **Inertia + React** so you keep one Laravel app (routes, auth, policies, validation) while building a React UI — no separate SPA API layer required for the admin/customer web apps.

- Web UI → Inertia pages under `resources/js/Pages`
- Mobile / partners later → JSON APIs under `routes/api.php` + `app/Http/Controllers/Api/V1`

## Recommended packages (install when you need them)

### Composer (backend)

| Package | Why |
|---------|-----|
| `inertiajs/inertia-laravel` | Bridge Blade ↔ React pages (**included**) |
| `laravel/sanctum` | Token auth for future mobile APIs |
| `laravel/horizon` | Redis queue dashboard / supervision |
| `spatie/laravel-permission` | Roles: customer, restaurant, rider, admin |
| `spatie/laravel-data` | Typed DTOs (SOLID-friendly) |
| `spatie/laravel-query-builder` | Clean list/filter APIs |
| `barryvdh/laravel-ide-helper` | Better IDE autocompletion (dev) |

```bash
composer require laravel/sanctum spatie/laravel-permission spatie/laravel-data
composer require laravel/horizon   # when queues go production-like
```

### NPM (frontend)

| Package | Why |
|---------|-----|
| `@inertiajs/react`, `react`, `react-dom` | Inertia React runtime (**in package.json**) |
| `@vitejs/plugin-react`, `typescript` | React + TS toolchain (**in package.json**) |
| `@headlessui/react` / `lucide-react` | Accessible UI primitives / icons (optional) |
| `ziggy-js` + `tightenco/ziggy` | Named Laravel routes in React (optional) |

## Project structure

```
app/
  Domain/                 # Auth, Catalog, Ordering, Delivery, Payments, Shared
  Actions/ Contracts/ DTOs/ Enums/ Repositories/ Services/
  Http/Controllers/{Api/V1,Web}  Requests  Resources  Middleware
  Jobs/ Events/ Listeners/ Policies/
resources/js/
  Pages/{Auth,Customer,Restaurant,Admin,Delivery}
  Components/ Layouts/ Hooks/ Lib/ Types/
  app.tsx                 # Inertia + React entry
docker/
  php/  nginx/  mysql/
docker-compose.yml
```

## Quick start (Docker)

1. Start **Docker Desktop**.
2. Copy env and set a key:

```bash
cp .env.example .env
docker compose run --rm app php artisan key:generate
```

3. Build and start services:

```bash
docker compose up -d --build
docker compose run --rm app composer install
docker compose run --rm app php artisan migrate
```

4. Frontend (Vite HMR):

```bash
docker compose --profile frontend up -d node
# or locally: npm install && npm run dev
```

5. Open:

- App: http://localhost:8080  
- API health: http://localhost:8080/api/v1/health  
- Mailpit: http://localhost:8025  

Useful commands:

```bash
docker compose exec app php artisan tinker
docker compose exec app php artisan queue:work
docker compose logs -f nginx app queue
```

## Local PHP note

Host PHP may be 8.5.x; **runtime target is PHP 8.6 inside Docker**. Prefer running Artisan/Composer via `docker compose exec app …`.

PHP 8.6 Docker images no longer ship `pecl` — Redis/etc. are installed with `install-php-extensions` (see `docker/php/Dockerfile`).

## Architecture (modular + SOLID)

Code is split by module under `app/Modules/`:

`Shared` · `Auth` · `Catalog` · `Ordering` · `Delivery` · `Payments`

Inside each module: `Contracts` → `Repositories` → `Services` → `Http` → `Routes` → `Providers`

Flow: `Controller → Service → Repository Interface → Eloquent Repository → Model`

Details: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)

Example (Catalog module, after migrate):

- `GET /api/v1/restaurants`
- `POST /api/v1/restaurants`
- `GET /api/v1/restaurants/{id}`

## Next implementation order (suggested)

1. Fill `Auth` module (Sanctum + roles)
2. Expand `Catalog` (menus, categories)
3. `Ordering` + Redis queues
4. `Delivery` assignment jobs
5. `Payments` adapter (strategy pattern)
