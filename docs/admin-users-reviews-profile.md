# Admin panel: users, review details, own profile

The admin panel (`/admin`, Blade + Bootstrap, session login) can now see and control everything the tourists do.
Covered by `tests/Feature/AdminUserTest.php`. These are Blade pages, not API routes, so they are not in `docs/openapi.json`.

## What the admin can do

| Page | URL | What it does |
|---|---|---|
| Dashboard | `/admin` | Cards with the number of users, cities, hotels and main reviews. Each card links to its list. |
| Users | `/admin/users` | All tourists, newest first, with avatar, phone and number of reviews. Search in name, username or phone. |
| User profile | `/admin/users/{id}` | Avatar, username, phone, registration date, number of active logins (API tokens), and **everything the user wrote**: review text, rating, hotel, photos (click to open full size), replies. |
| Delete user | button on the list and on the profile | See "What deleting a user removes". |
| Reviews | `/admin/reviews` | List of all reviews and replies. The user name links to the user profile. |
| Review details | `/admin/reviews/{id}` | Full text, rating, hotel, author, all photos, and the replies with their photos. A reply page links back to the main review. Delete button for each item. |
| My profile | `/admin/profile` (click your name in the top bar) | Your name and username, and a **Change password** form. |

Hotels, cities and hotel photos already had full admin pages (see `day-3-4-hotels-and-reviews.md`).

## What deleting a user removes

1. The user's API tokens (the user is logged out everywhere at once).
2. The avatar file.
3. All reviews and replies written by the user, and their photo files.
4. Replies written by **other** users under the deleted user's reviews, and their photo files (a reply cannot live without its review).
5. The `rating_avg` and `reviews_count` of every affected hotel are recalculated.

Implemented in `User::deleteWithFiles()`. The database cascades the rows, the method removes the files and the tokens
(`personal_access_tokens` has no foreign key, so tokens are deleted by hand).

## Admin password change

- Needs the **current password** (checked against the admin guard: `current_password:admin`).
- New password: at least 8 characters, must be repeated, must differ from the current one.
- After the change the admin stays logged in. Other admin sessions are not logged out.

## Files

```
app/Http/Controllers/Admin/UserController.php       index, show, destroy
app/Http/Controllers/Admin/ProfileController.php    show, updatePassword
app/Http/Controllers/Admin/ReviewController.php     + show
app/Http/Controllers/Admin/DashboardController.php  counts for the cards
app/Models/User.php                                 reviews(), deleteWithFiles()
resources/views/admin/users/index.blade.php  show.blade.php
resources/views/admin/reviews/show.blade.php  _card.blade.php
resources/views/admin/profile.blade.php  dashboard.blade.php
resources/views/admin/layouts/app.blade.php         "Users" link, name in the top bar links to the profile
routes/admin.php
tests/Feature/AdminUserTest.php
```
