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
        AirportController.php   index
        FlightController.php    index (search), show
        BookingController.php   index, store, show, pay, cancel (all call App\Services\BookingService)
        RoomController.php      index (rooms of a hotel, with free rooms when dates are given)
        HotelBookingController.php index, store, show, pay, cancel (all call App\Services\HotelBookingService)
      Admin/
        LoginController.php     show, login, logout
        DashboardController.php index (cards, only for sections the role may view)
        CityController.php      index, create, store, edit, update, destroy
        HotelController.php     index, create, store, edit, update, destroy (cover + gallery; blocked while it has bookings)
        RoomController.php      rooms of one hotel: index, create, store, edit, update, destroy
        ReviewController.php    index, show, destroy
        UserController.php      index, show, destroy
        ProfileController.php   show, updatePassword (the admin's own page)
        AirportController.php   index, create, store, edit, update, destroy (= trash)
        FlightController.php    index, show (seats + passenger list), create, store, edit, update, destroy (= trash)
        BookingController.php   index, show, cancel, destroy (= trash)
        HotelBookingController.php index, show, cancel, destroy (= trash)
        TrashController.php     index, restore, forceDelete (bookings, hotel bookings, flights, airports)
        StaffController.php     index, create, store, edit, update, destroy
        RoleController.php      index, create, store, edit, update, destroy (the permission matrix)
    Middleware/
      AdminAuth.php             "admin logged in?" else -> /admin/login. A disabled admin is logged out here.
      AdminGuest.php            "already logged in?" -> /admin
      AdminCan.php              ->middleware('admin.can:cities,view'): does the ROLE allow it? else 403
    Resources/
      CityResource.php  HotelResource.php  ReviewResource.php
      UserResource.php  AirportResource.php  FlightResource.php  BookingResource.php
      RoomResource.php  HotelBookingResource.php
  Policies/
    ReviewPolicy.php            only the author edits or deletes
    BookingPolicy.php           only the owner sees, pays or cancels
    HotelBookingPolicy.php      the same for hotel bookings
  Services/
    ChatTools.php               read-only tools for the AI chat: definitions(), run()
    BookingService.php          create, pay, cancel, expireDue: ALL seat and money rules live here
    HotelBookingService.php     the same for hotel rooms (free rooms are calculated, not stored)
  Exceptions/
    BookingException.php        a booking rule was broken (API answers 422 with a "code")
  Console/Commands/
    ExpireBookings.php          php artisan bookings:expire: flight AND hotel bookings (scheduled every minute in routes/console.php)
  Models/
    Admin.php  City.php  User.php  Role.php  RolePermission.php
    Hotel.php  HotelImage.php  Review.php  ReviewImage.php
    Airport.php  Flight.php  Booking.php  BookingPassenger.php
    Room.php  HotelBooking.php
    Concerns/Trashable.php      soft delete that remembers WHO trashed the record
bootstrap/app.php               middleware names, API errors as JSON
config/auth.php                 guards: web (users), admin (admins)
config/permissions.php          admin sections and their actions (the rows and boxes of the role form)
database/
  migrations/  factories/  seeders/
resources/views/admin/
  layouts/app.blade.php         navbar + sidebar (a link shows only when the role may view that section)
  login.blade.php  dashboard.blade.php
  cities/index.blade.php  cities/form.blade.php
  hotels/index.blade.php  hotels/form.blade.php
  reviews/index.blade.php  reviews/show.blade.php  reviews/_card.blade.php
  users/index.blade.php  users/show.blade.php
  profile.blade.php
  airports/index.blade.php  airports/form.blade.php
  flights/index.blade.php  flights/form.blade.php  flights/show.blade.php
  bookings/index.blade.php  bookings/show.blade.php
  trash/index.blade.php
  staff/index.blade.php  staff/form.blade.php
  roles/index.blade.php  roles/form.blade.php
resources/views/errors/403.blade.php  "No permission" page
resources/views/docs/api.blade.php    API docs page (/docs)
public/js/api-docs.js                 Draws the docs page from openapi.json (offline, no libraries)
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
  roles-and-permissions.md      staff, roles, the permission matrix
  day-5-6-flights-and-bookings.md   airports, flights, bookings, payment time, refunds, trash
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
| role_id | foreignId | nullable, `roles.id`, restrict. No role = can open nothing but the dashboard and own profile. |
| is_active | boolean | default true. false = cannot log in, and is logged out at the next click. |
| remember_token | string | nullable |

### roles

| Column | Type | Notes |
|---|---|---|
| name | string | unique |
| description | string | nullable |
| is_super | boolean | true = can do everything, cannot be edited or deleted. The migration creates "Super Admin". |

### role_permissions (no timestamps)

One row per ticked box.

| Column | Type | Notes |
|---|---|---|
| role_id | foreignId | cascade |
| section | string(50) | `bookings`, `cities` ... (see `config/permissions.php`) |
| action | string(20) | `view`, `create`, `update`, `delete` |

Unique: `(role_id, section, action)`.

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

### airports (day 5)

Soft delete: `deleted_at`, and `deleted_by` (the admin who trashed it, `admins.id`, null on delete).

| Column | Type | Notes |
|---|---|---|
| city_id | foreignId | restrict: a city with airports cannot be deleted |
| name | string | |
| code | string(3) | unique (also against the trash), upper case |

### flights (day 5)

Soft delete + `deleted_by`, as above.

| Column | Type | Notes |
|---|---|---|
| from_airport_id, to_airport_id | foreignId | restrict |
| airline, flight_number | string | |
| departs_at, arrives_at | dateTime | |
| price | decimal(10,2) | for ONE passenger |
| seats_total | unsigned int | the limit of this flight |
| seats_left | unsigned int | goes down on booking, up on cancel |

### bookings (day 6)

Soft delete + `deleted_by`, as above.

| Column | Type | Notes |
|---|---|---|
| code | string(12) | unique, `GZ-7K3M9Q`, used in the API URLs |
| user_id | foreignId | cascade |
| flight_id | foreignId | restrict |
| passengers_count | tinyint | 1 to 9 |
| price_per_passenger | decimal(10,2) | a copy of the flight price at booking time |
| total_price | decimal(10,2) | calculated by the server |
| status | string | `pending`, `confirmed`, `cancelled` |
| expires_at | dateTime | pending only: pay before this |
| paid_at, cancelled_at | dateTime | nullable |
| cancel_reason | string | `customer`, `staff`, `payment_timeout` |
| cancelled_by_admin_id | foreignId | nullable, set when staff cancelled |
| cancellation_fee, refund_amount | decimal(10,2) | nullable, only for bookings that were paid |
| refund_status | string | `paid`: only a record, no real money moves |

### booking_passengers (day 6)

| Column | Type | Notes |
|---|---|---|
| booking_id | foreignId | cascade |
| full_name | string | |
| passport_number | string(20) | stored in full, masked in the API |
| birth_date | date | |

### rooms (day 9)

A room TYPE of a hotel. Free rooms are NOT stored: `Room::roomsLeft($checkIn, $checkOut)` counts the
pending + confirmed bookings night by night, so a cancelled or expired booking frees its rooms by itself.

| Column | Type | Notes |
|---|---|---|
| hotel_id | foreignId | cascade |
| name | string | `Double room` |
| description | text | nullable |
| max_guests | tinyint | guests in ONE room |
| beds | string(100) | nullable, `1 double bed` |
| size_m2 | smallint | nullable |
| price_per_night | decimal(10,2) | ONE room, ONE night, TMT |
| quantity | smallint | how many rooms of this type |
| image | string | nullable, `rooms/...webp` |
| is_active | boolean | hidden rooms cannot be booked |

### hotel_bookings (day 9)

Soft delete + `deleted_by`. Rules (5 minutes, 24 hours, 40 %, 5 rooms, 30 nights, check-in 14:00) are constants at the top of `app/Models/HotelBooking.php`; all changes go through `app/Services/HotelBookingService.php`.

| Column | Type | Notes |
|---|---|---|
| code | string(12) | unique, `GH-7K3M9Q`, used in the API URLs |
| user_id | foreignId | cascade |
| hotel_id, room_id | foreignId | restrict: a hotel or room with bookings cannot be deleted |
| check_in, check_out | date | the check-out night is not slept |
| nights, rooms_count, guests_count | tinyint | |
| guest_name, guest_phone | string | the main guest, phone nullable |
| price_per_night | decimal(10,2) | a copy of the room price at booking time |
| total_price | decimal(10,2) | price x nights x rooms, calculated by the server |
| status, expires_at, paid_at, cancelled_at, cancel_reason, cancelled_by_admin_id, cancellation_fee, refund_amount, refund_status | | the same meaning as in `bookings` |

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
| GET | `/api/airports` | Api\AirportController@index | open |
| GET | `/api/flights` | Api\FlightController@index | open |
| GET | `/api/flights/{flight}` | Api\FlightController@show | open |
| GET | `/api/bookings` | Api\BookingController@index | token |
| POST | `/api/bookings` | Api\BookingController@store | token |
| GET | `/api/bookings/{booking:code}` | Api\BookingController@show | token, owner |
| POST | `/api/bookings/{booking:code}/pay` | Api\BookingController@pay | token, owner |
| POST | `/api/bookings/{booking:code}/cancel` | Api\BookingController@cancel | token, owner |
| GET | `/api/hotel-bookings` | Api\HotelBookingController@index | token |
| POST | `/api/hotel-bookings` | Api\HotelBookingController@store | token |
| GET | `/api/hotel-bookings/{booking:code}` | Api\HotelBookingController@show | token, owner |
| POST | `/api/hotel-bookings/{booking:code}/pay` | Api\HotelBookingController@pay | token, owner |
| POST | `/api/hotel-bookings/{booking:code}/cancel` | Api\HotelBookingController@cancel | token, owner |
| GET | `/api/hotels` | Api\HotelController@index | open |
| GET | `/api/hotels/{hotel:slug}` | Api\HotelController@show | open |
| GET | `/api/hotels/{hotel:slug}/reviews` | Api\ReviewController@index | open |
| GET | `/api/hotels/{hotel:slug}/rooms` | Api\RoomController@index | open |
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
| GET, POST, PUT, DELETE | `/admin/hotels/{hotel}/rooms` ... | admin.rooms.* | RoomController (index, create, store, edit, update, destroy). Permission: Hotels view / update |
| GET | `/admin/profile` | admin.profile | ProfileController@show |
| PUT | `/admin/profile/password` | admin.profile.password | ProfileController@updatePassword |
| GET | `/admin/users` | admin.users.index | UserController@index |
| GET | `/admin/users/{user}` | admin.users.show | UserController@show |
| DELETE | `/admin/users/{user}` | admin.users.destroy | UserController@destroy |
| GET | `/admin/reviews` | admin.reviews.index | ReviewController@index |
| GET | `/admin/reviews/{review}` | admin.reviews.show | ReviewController@show |
| DELETE | `/admin/reviews/{review}` | admin.reviews.destroy | ReviewController@destroy |
| GET, POST, PUT, DELETE | `/admin/airports` ... | admin.airports.* | AirportController (index, create, store, edit, update, destroy) |
| GET, POST, PUT, DELETE | `/admin/flights` ... | admin.flights.* | FlightController (the same 6, plus `show` at `/admin/flights/{flight}`) |
| GET | `/admin/bookings` | admin.bookings.index | BookingController@index |
| GET | `/admin/bookings/{booking}` | admin.bookings.show | BookingController@show |
| POST | `/admin/bookings/{booking}/cancel` | admin.bookings.cancel | BookingController@cancel |
| DELETE | `/admin/bookings/{booking}` | admin.bookings.destroy | BookingController@destroy |
| GET | `/admin/hotel-bookings` | admin.hotel-bookings.index | HotelBookingController@index |
| GET | `/admin/hotel-bookings/{booking}` | admin.hotel-bookings.show | HotelBookingController@show |
| POST | `/admin/hotel-bookings/{booking}/cancel` | admin.hotel-bookings.cancel | HotelBookingController@cancel |
| DELETE | `/admin/hotel-bookings/{booking}` | admin.hotel-bookings.destroy | HotelBookingController@destroy |
| GET | `/admin/trash` | admin.trash.index | TrashController@index |
| POST | `/admin/trash/{type}/{id}/restore` | admin.trash.restore | TrashController@restore |
| DELETE | `/admin/trash/{type}/{id}` | admin.trash.force-delete | TrashController@forceDelete |
| GET, POST, PUT, DELETE | `/admin/staff` ... | admin.staff.* | StaffController (index, create, store, edit, update, destroy) |
| GET, POST, PUT, DELETE | `/admin/roles` ... | admin.roles.* | RoleController (index, create, store, edit, update, destroy) |

Every admin route except the login, the dashboard, "My profile" and the trash page has a permission
(`admin.can:section,action`, see `config/permissions.php`). The trash page and its buttons check the "Delete" box of each section inside the controller.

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
php artisan schedule:work            # keep it running: cancels unpaid bookings every minute (on a server: cron "* * * * * php artisan schedule:run")
php artisan bookings:expire          # the same job, once, by hand
php artisan route:list --except-vendor
php artisan test
```
