# Gezegen Backend - Project Structure

A map of the project: tables, columns, routes, files.
Update this file every time you add a migration, a model or a route.

Last updated: Day 4 (2026-11-11). Details: [day-3-4-hotels-and-reviews.md](day-3-4-hotels-and-reviews.md)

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
8. API docs    docs/openapi.json   (page: /docs, drawn by public/js/api-docs.js, no CDN). Add every new API route here.
               ApiDocsTest fails if a route is missing or its lock (token / open) is wrong.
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
        ChatController.php      send (AI chat via OpenRouter, tool-call loop of max 4 rounds, config in config/services.php)
        CityController.php      index, show
        HotelController.php     index (filters), show
        ReviewController.php    index, store, reply, update, destroy
      Admin/
        LoginController.php     show, login, logout
        DashboardController.php index
        CityController.php      index, create, store, edit, update, destroy
        HotelController.php     index, create, store, edit, update, destroy (cover + gallery)
        ReviewController.php    index, show, destroy
        UserController.php      index, show, destroy
        ProfileController.php   show, updatePassword (the admin's own page)
    Middleware/
      AdminAuth.php             "admin logged in?" else -> /admin/login
      AdminGuest.php            "already logged in?" -> /admin
    Resources/
      CityResource.php  HotelResource.php  ReviewResource.php
      UserResource.php
  Policies/
    ReviewPolicy.php            only the author edits or deletes
  Services/
    ChatTools.php               read-only tools for the AI chat: definitions(), run()
  Models/
    Admin.php  City.php  User.php
    Hotel.php  HotelImage.php  Review.php  ReviewImage.php
bootstrap/app.php               middleware names, API errors as JSON
config/auth.php                 guards: web (users), admin (admins)
database/
  migrations/  factories/  seeders/
resources/views/admin/
  layouts/app.blade.php         navbar + sidebar
  login.blade.php  dashboard.blade.php
resources/views/docs/api.blade.php   API docs page (/docs)
public/js/api-docs.js                Draws the page from openapi.json (offline, no libraries)
  cities/index.blade.php  cities/form.blade.php
  hotels/index.blade.php  hotels/form.blade.php
  reviews/index.blade.php  reviews/show.blade.php  reviews/_card.blade.php
  users/index.blade.php  users/show.blade.php
  profile.blade.php
routes/
  api.php      /api/...
  admin.php    /admin/...
  web.php      "/" -> /admin, loads admin.php
public/css, public/js           Bootstrap 5 + Bootstrap Icons (no build step)
docs/
  assets/doc.css, doc.js        shared doc engine (theme, timeline, chain game)
  day-1-sanctum-and-cities.html
  day-2-user-profile.html
  day-3-4-hotels-and-reviews.md
  admin-users-reviews-profile.md
  chat-flow-explained.html      animated walk-through of POST /api/chat with tool calls (open by double click)
  openapi.json                  API docs source (page at /docs, import into Bruno)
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

### hotels (day 3)

| Column | Type | Notes |
|---|---|---|
| city_id | foreignId | cascade |
| name | string | unique (checked in the admin controller) |
| slug | string | unique |
| description, address, phone, email | | nullable |
| stars | tinyint | 1 to 5 |
| cover_image | string | nullable, path on the `public` disk |
| latitude, longitude | decimal(10,7) | nullable |
| rating_avg | decimal(3,2) | recalculated from main reviews |
| reviews_count | unsigned int | main reviews only |
| is_active | boolean | false = hidden from the API |

### hotel_images (day 3)

| Column | Type | Notes |
|---|---|---|
| hotel_id | foreignId | cascade |
| path | string | |
| sort_order | unsigned int | |

### reviews (day 4)

| Column | Type | Notes |
|---|---|---|
| hotel_id, user_id | foreignId | cascade |
| parent_id | foreignId | nullable. Set = reply. |
| rating | tinyint | 1 to 5, null for replies |
| body | text | |

### review_images (day 4)

| Column | Type | Notes |
|---|---|---|
| review_id | foreignId | cascade |
| path | string | |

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
| GET | `/api/cities` | Api\CityController@index | open |
| GET | `/api/cities/{city:slug}` | Api\CityController@show | open |
| GET | `/api/hotels` | Api\HotelController@index | open |
| GET | `/api/hotels/{hotel:slug}` | Api\HotelController@show | open |
| GET | `/api/hotels/{hotel:slug}/reviews` | Api\ReviewController@index | open |
| POST | `/api/hotels/{hotel:slug}/reviews` | Api\ReviewController@store | token |
| POST | `/api/chat` | Api\ChatController@send | token |
| POST | `/api/reviews/{review}/reply` | Api\ReviewController@reply | token |
| PUT | `/api/reviews/{review}` | Api\ReviewController@update | token, author |
| DELETE | `/api/reviews/{review}` | Api\ReviewController@destroy | token, author |

### API docs page

| Method | URL | What |
|---|---|---|
| GET | `/docs` | Swagger-style page (reads the spec below, fully local) |
| GET | `/docs/openapi.json` | The spec, same as `docs/openapi.json` |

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
| GET | `/admin/hotels` | admin.hotels.index | HotelController@index |
| GET | `/admin/hotels/create` | admin.hotels.create | HotelController@create |
| POST | `/admin/hotels` | admin.hotels.store | HotelController@store |
| GET | `/admin/hotels/{hotel}/edit` | admin.hotels.edit | HotelController@edit |
| PUT | `/admin/hotels/{hotel}` | admin.hotels.update | HotelController@update |
| DELETE | `/admin/hotels/{hotel}` | admin.hotels.destroy | HotelController@destroy |
| GET | `/admin/profile` | admin.profile | ProfileController@show |
| PUT | `/admin/profile/password` | admin.profile.password | ProfileController@updatePassword |
| GET | `/admin/users` | admin.users.index | UserController@index |
| GET | `/admin/users/{user}` | admin.users.show | UserController@show |
| DELETE | `/admin/users/{user}` | admin.users.destroy | UserController@destroy |
| GET | `/admin/reviews` | admin.reviews.index | ReviewController@index |
| GET | `/admin/reviews/{review}` | admin.reviews.show | ReviewController@show |
| DELETE | `/admin/reviews/{review}` | admin.reviews.destroy | ReviewController@destroy |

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
