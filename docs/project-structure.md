# Gezegen Backend - Project Structure

A map of the project: tables, columns, routes, files.
Update this file every time you add a migration, a model or a route.

Last updated: Day 1 (2026-11-04)

> **Right now** the Sanctum package is installed but not used: no `config/sanctum.php`, no `personal_access_tokens` table,
> no `AuthController`, `UserResource` or `HasApiTokens`, and `/api/cities` is open.
> Follow [build-auth-step-by-step.html](build-auth-step-by-step.html) to add them. The tables below show the finished state.

---

## 1. The two parts

| Part | For whom | Login | URL prefix |
|---|---|---|---|
| REST API (JSON) | Tourists, through the Vue app | Sanctum token (`Authorization: Bearer ...`) | `/api/...` |
| Admin panel (Blade + Bootstrap) | Staff | Session cookie, guard `admin` | `/admin/...` |

The Vue app is a separate project: `../gezegen-frontend-new`.

---

## 2. The same 7 steps for every module

```
1. Migration   database/migrations/..._create_<things>_table.php
2. Model       app/Models/<Thing>.php
3. Controller  app/Http/Controllers/Api/<Thing>Controller.php     (tourist, JSON)
               app/Http/Controllers/Admin/<Thing>Controller.php   (staff, Blade)
4. Resource    app/Http/Resources/<Thing>Resource.php
5. Routes      routes/api.php  and  routes/admin.php
6. Tests       tests/Feature/<Thing>ApiTest.php, Admin<Thing>Test.php
7. Doc         docs/day-N-<topic>.html
```

Rules:

- Table plural (`cities`), model singular (`City`).
- No `$fillable`, no `$request->all()`. Set fields one by one: `$city->name = $request->input('name');`
- Validate at the top of every `store` / `update`.
- API answers go through a Resource. Admin answers are views or redirects.
- API controllers for tourists usually only read (`index`, `show`). Writing is done in the admin panel,
  except for things tourists create themselves (reviews, bookings...).

---

## 3. Folder map

```
app/
  Http/
    Controllers/
      Api/
        AuthController.php      register, login, me, logout
        CityController.php      index, show
      Admin/
        LoginController.php     show, login, logout
        DashboardController.php index
        CityController.php      index, create, store, edit, update, destroy
    Middleware/
      AdminAuth.php             "admin logged in?" else -> /admin/login
      AdminGuest.php            "already logged in?" -> /admin
    Resources/
      CityResource.php
      UserResource.php
  Models/
    Admin.php  City.php  User.php
bootstrap/app.php               middleware names, API errors as JSON
config/auth.php                 guards: web (users), admin (admins)
database/
  migrations/  factories/  seeders/
resources/views/admin/
  layouts/app.blade.php         navbar + sidebar
  login.blade.php  dashboard.blade.php
  cities/index.blade.php  cities/form.blade.php
routes/
  api.php      /api/...
  admin.php    /admin/...
  web.php      "/" -> /admin, loads admin.php
public/css, public/js           Bootstrap 5 + Bootstrap Icons (no build step)
docs/
  assets/doc.css, doc.js        shared doc engine (theme, timeline, chain game)
  day-1-sanctum-and-cities.html
  day-2-user-profile.html
  plan.md
  project-structure.md          (this file)
```

---

## 4. Database tables

Every table has `id`, `created_at`, `updated_at` unless noted.

### admins

| Column | Type | Notes |
|---|---|---|
| name | string | |
| username | string | unique, used to log in |
| password | string | hashed (cast `hashed`) |
| remember_token | string | nullable |

### users (tourists)

| Column | Type | Notes |
|---|---|---|
| name | string | |
| username | string | unique, used to log in (no email in this project) |
| password | string | hashed |
| phone | string(30) | nullable (day 2) |
| avatar | string | nullable, path on the `public` disk, e.g. `avatars/x.jpg` (day 2) |
| remember_token | string | nullable |

### personal_access_tokens (made by Sanctum)

| Column | Type | Notes |
|---|---|---|
| tokenable_type | string | `App\Models\User` |
| tokenable_id | bigint | the user id |
| name | text | `api` |
| token | string(64) | unique, SHA-256 hash of the secret part |
| abilities | text | nullable, `["*"]` |
| last_used_at | timestamp | nullable |
| expires_at | timestamp | nullable, null = never |

### cities

| Column | Type | Notes |
|---|---|---|
| name | string | unique (checked in the admin controller) |
| slug | string | unique, `Str::slug(name)`, used in API URLs |
| country | string | |
| description | text | nullable |
| latitude | decimal(10,7) | nullable, cast float |
| longitude | decimal(10,7) | nullable, cast float |
| is_active | boolean | default true, false = hidden from the API |

### Laravel's own tables

`password_reset_tokens`, `sessions` (admin login), `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

---

## 5. Routes

### API

| Method | URL | Controller | Lock |
|---|---|---|---|
| POST | `/api/register` | Api\AuthController@register | open |
| POST | `/api/login` | Api\AuthController@login | open |
| GET | `/api/me` | Api\AuthController@me | token |
| POST | `/api/logout` | Api\AuthController@logout | token |
| GET | `/api/cities` | Api\CityController@index | token |
| GET | `/api/cities/{city:slug}` | Api\CityController@show | token |

### Admin

| Method | URL | Name | Controller |
|---|---|---|---|
| GET | `/admin/login` | admin.login | LoginController@show |
| POST | `/admin/login` | | LoginController@login |
| POST | `/admin/logout` | admin.logout | LoginController@logout |
| GET | `/admin` | admin.dashboard | DashboardController@index |
| GET | `/admin/cities` | admin.cities.index | CityController@index |
| GET | `/admin/cities/create` | admin.cities.create | CityController@create |
| POST | `/admin/cities` | admin.cities.store | CityController@store |
| GET | `/admin/cities/{city}/edit` | admin.cities.edit | CityController@edit |
| PUT | `/admin/cities/{city}` | admin.cities.update | CityController@update |
| DELETE | `/admin/cities/{city}` | admin.cities.destroy | CityController@destroy |

---

## 6. Logins after seeding

| Where | Login | Password |
|---|---|---|
| Admin panel `/admin` | `admin` | `password` |
| API `/api/login` | `tourist` | `password` |

## 7. Commands

```
php artisan migrate:fresh --seed     # rebuild everything (deletes data!)
php artisan serve                    # http://127.0.0.1:8000
php artisan route:list --except-vendor
php artisan test
```
