# Gezegen Backend

Laravel 13 REST API (Sanctum tokens) + Blade/Bootstrap admin panel.
A learning project: every step is explained in [`docs/`](docs/).

## Start

```
composer install
cp .env.example .env        # then set DB_PASSWORD
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve           # http://127.0.0.1:8000
```

| Where | Login | Password |
|---|---|---|
| Admin panel `/admin` | `admin` | `password` |
| API `POST /api/login` (after you build it) | `tourist` | `password` |

## Docs (open in the browser)

- [docs/build-auth-step-by-step.html](docs/build-auth-step-by-step.html): **do this first**, build token login by hand in 10 steps
- [docs/token-expiry-step-by-step.html](docs/token-expiry-step-by-step.html): 7-day token limit + "kicked out when idle" (`last_used_at`), 6 steps
- [docs/day-1-sanctum-and-cities.html](docs/day-1-sanctum-and-cities.html): Sanctum, tokens, the City model, chain game
- [docs/project-structure.md](docs/project-structure.md): tables, columns, routes, files
- [docs/plan.md](docs/plan.md): the 8 day plan

## Tests

```
php artisan test
```
