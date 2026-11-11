# Day 3 + Day 4: Hotels, hotel images and reviews

What was added, why, and how to use it. Everything here is covered by tests
(`HotelApiTest`, `ReviewApiTest`, `AdminHotelTest`). Run them with `php artisan test`.

**Full API reference with request and response examples: open `/docs`, source `docs/openapi.json`.**

Also in this change: `spatie/laravel-image-optimizer` was removed. The project uses
`intervention/image` (`"intervention/image": "4.0"`) for all image work.

---

## 1. Decisions

| Question | Decision |
|---|---|
| Who can read cities, hotels and reviews? | **Everyone.** These are open `GET` routes, no token. |
| Who can write a review, reply, edit or delete? | **Only a logged-in user** (Sanctum token). Edit and delete: only the author. |
| Review photos | Up to 5 per review, max 2 MB each (jpg, png, webp). Saved as WebP, max 1200 px wide. |
| What can the admin do with reviews? | **Delete only.** No approval flow. |

### Why open routes are safe

"Open" only means the server does not ask who you are. It does not mean everyone can do everything:

- Only `GET` (read) routes are open. Every write route needs a token.
- Hidden data never leaves the server: `is_active = false` hotels and cities answer `404`.
- A review can only be changed or deleted by its author (`ReviewPolicy`).
- The review JSON shows only the user's name and avatar, never the username, phone or password.

Note: `/api/cities` and `/api/cities/{slug}` were moved out of the token group in this change.

### How the Vue app will log in (done in Day 8)

1. `POST /api/login` returns a token.
2. Vue keeps the token (`localStorage` or a Pinia store).
3. An axios interceptor adds `Authorization: Bearer <token>` to every request when a token exists.
4. Open pages (cities, hotels, reviews) work without a token. The "write a review" page redirects to login when there is no token (router guard).
5. If the API answers `401`, Vue deletes the token and goes to the login page.

---

## 2. Database

### hotels

| Column | Type | Notes |
|---|---|---|
| city_id | foreignId | `cities.id`, cascade on delete |
| name | string | unique (checked in the admin controller) |
| slug | string | unique, `Str::slug(name)`, used in API URLs |
| description | text | nullable |
| address | string | nullable |
| stars | tinyint | 1 to 5, default 3 |
| phone | string(30) | nullable |
| email | string | nullable |
| cover_image | string | nullable, path on the `public` disk |
| latitude, longitude | decimal(10,7) | nullable, cast float |
| rating_avg | decimal(3,2) | default 0, recalculated when reviews change |
| reviews_count | unsigned int | default 0, counts main reviews only |
| is_active | boolean | default true, false = hidden from the API |

Index: `(city_id, is_active)`.

### hotel_images

| Column | Type | Notes |
|---|---|---|
| hotel_id | foreignId | cascade on delete |
| path | string | path on the `public` disk |
| sort_order | unsigned int | lower number is shown first |

### reviews

| Column | Type | Notes |
|---|---|---|
| hotel_id | foreignId | cascade on delete |
| user_id | foreignId | cascade on delete |
| parent_id | foreignId | nullable, `reviews.id`. **Set = this row is a reply.** |
| rating | tinyint | 1 to 5. Empty (`null`) for replies. |
| body | text | |

Index: `(hotel_id, parent_id)`.

### review_images

| Column | Type | Notes |
|---|---|---|
| review_id | foreignId | cascade on delete |
| path | string | path on the `public` disk |

### Relations

```
City   hasMany   Hotel
Hotel  belongsTo City        Hotel hasMany HotelImage (ordered by sort_order)   Hotel hasMany Review
Review belongsTo Hotel       Review belongsTo User   Review belongsTo parent (Review)
Review hasMany   replies (Review, parent_id)         Review hasMany ReviewImage
```

---

## 3. API

### Open (no token)

| Method | URL | What it does |
|---|---|---|
| GET | `/api/cities`, `/api/cities/{slug}` | Same as before, now open |
| GET | `/api/hotels` | List with filters and pagination |
| GET | `/api/hotels/{slug}` | One hotel with `city` and `images` |
| GET | `/api/hotels/{slug}/reviews` | Main reviews, newest first, 10 per page, each with its `replies` |

Filters for `GET /api/hotels` (all optional):

| Query | Meaning |
|---|---|
| `city=istanbul` | City slug |
| `stars=4` | Exact stars (1 to 5) |
| `min_rating=4` | `rating_avg` is at least this |
| `q=hilton` | Part of the name |
| `sort=name\|rating\|stars` | Default `name`. `rating` and `stars` are highest first. |
| `per_page=20` | Default 12, max 50 |
| `page=2` | Page number |

Only active hotels in active cities are returned. A wrong value (for example `stars=9`) answers `422`.

### Locked (needs `Authorization: Bearer <token>`)

| Method | URL | What it does |
|---|---|---|
| POST | `/api/hotels/{slug}/reviews` | New review. `multipart/form-data`: `rating` (1-5), `body`, `photos[]` (max 5). One review per user per hotel, a second one answers `422`. |
| POST | `/api/reviews/{id}/reply` | Reply to a main review. Body only. You cannot reply to a reply (`422`). |
| PUT | `/api/reviews/{id}` | Change `body` (and `rating` for a main review). Author only, others get `403`. |
| DELETE | `/api/reviews/{id}` | Delete. Author only. Also deletes replies and photo files. |

### Rating average

`Hotel::refreshRating()` recounts `reviews_count` and `rating_avg` from main reviews only
(replies have no rating). It runs after a review is created, changed or deleted, from the API or the admin panel.

### Authorization

`app/Policies/ReviewPolicy.php`: `update` and `delete` are allowed only when `review.user_id == user.id`.
Controllers call `Gate::authorize(...)` (the base `Controller` has no `authorize()` helper).

---

## 4. Admin panel (Blade)

New sidebar items: **Hotels** and **Reviews**.

| URL | What it does |
|---|---|
| `/admin/hotels` | List (all, including hidden), search by name |
| `/admin/hotels/create`, `/admin/hotels/{id}/edit` | One form for both |
| `/admin/reviews` | List of all reviews and replies, search in the text, **delete only** |

Hotel form:

- **Cover image**: cropped to 1200x800, saved as WebP. A new cover deletes the old file.
- **Gallery**: add up to 20 photos at once (max 1600 px wide, WebP). On the edit page each photo has a sort number and a "Delete" checkbox.
- Only images that belong to this hotel can be deleted.
- Deleting a hotel also deletes its cover, gallery files and review photos from the disk.
- Deleting a review in the admin panel deletes its replies and photo files, then refreshes the hotel rating.

---

## 5. Files added or changed

```
database/migrations/2026_11_11_100000_create_hotels_table.php        hotels + hotel_images
database/migrations/2026_11_11_100100_create_reviews_table.php       reviews + review_images
app/Models/Hotel.php  HotelImage.php  Review.php  ReviewImage.php     (City got hotels())
app/Policies/ReviewPolicy.php
app/Http/Resources/HotelResource.php  ReviewResource.php
app/Http/Controllers/Api/HotelController.php  ReviewController.php
app/Http/Controllers/Admin/HotelController.php  ReviewController.php
resources/views/admin/hotels/index.blade.php  form.blade.php
resources/views/admin/reviews/index.blade.php
resources/views/admin/layouts/app.blade.php                          (sidebar links)
routes/api.php  routes/admin.php
database/factories/HotelFactory.php  ReviewFactory.php
database/seeders/HotelSeeder.php  ReviewSeeder.php  DatabaseSeeder.php
tests/Feature/HotelApiTest.php  ReviewApiTest.php  AdminHotelTest.php
```

Project rule kept: no `$fillable`, fields are set one by one.

## 6. Try it

```
php artisan migrate                  # adds the 4 new tables
php artisan db:seed --class=HotelSeeder
php artisan db:seed --class=ReviewSeeder   # creates 2 extra users
php artisan storage:link             # once, so uploaded photos are reachable
php artisan test
```

`php artisan migrate:fresh --seed` rebuilds everything but **deletes all data**.

Example calls:

```
GET  /api/hotels?city=istanbul&min_rating=4&sort=rating
GET  /api/hotels/bosphorus-view-hotel
GET  /api/hotels/bosphorus-view-hotel/reviews
POST /api/hotels/bosphorus-view-hotel/reviews      (Bearer token, multipart: rating, body, photos[])
POST /api/reviews/1/reply                          (Bearer token, body)
```
