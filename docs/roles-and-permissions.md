# Admin roles and permissions

The admin panel (`/admin`) is used by staff. Each staff member has **one role**, and the role decides what they can see and do.
Covered by `tests/Feature/AdminRolesTest.php` (and the role checks inside the other `Admin*Test` files).

## The idea in one picture

```
Staff member  --has one-->  Role  --has many-->  Permissions
 "Ayna"                    "Support"             bookings: View, Update
                                                 flights:  View
```

A permission is **a section + an action**. The actions are four boxes:

| Action | Meaning |
|---|---|
| View | open the list and detail pages |
| Create | add new records |
| Update | edit records (in Bookings: **cancel**) |
| Delete | remove records (in trash sections: move to trash, **restore**, delete for good) |

Not every section has all four. A "-" in the role form means the action does not exist there
(for example Reviews has no Create: customers write reviews in the API, not in the panel).

## Sections

Defined in `config/permissions.php`. The role form is drawn from this file.

| Section | View | Create | Update | Delete |
|---|---|---|---|---|
| Users | yes | - | - | yes |
| Cities | yes | yes | yes | yes |
| Hotels | yes | yes | yes | yes |
| Reviews | yes | - | - | yes |
| Airports | yes | yes | yes | yes (trash) |
| Flights | yes | yes | yes | yes (trash) |
| Bookings | yes | - | yes (cancel) | yes (trash) |
| Staff | yes | yes | yes | yes |
| Roles | yes | yes | yes | yes |

Open to **every** logged-in admin (no permission needed): the dashboard (its cards show only sections the role may view) and **My profile** (change own password).

> A section is tied to code: a controller and its routes. A new module adds its section to `config/permissions.php`
> and locks its routes with `->middleware('admin.can:section,action')`. There is no screen to invent a permission, because a permission with no code behind it would do nothing.

## Super Admin

- The migration creates the role **Super Admin** (`is_super = true`) and gives it to every admin that exists. Nothing breaks on upgrade.
- A Super Admin can do everything and is not limited by `config/permissions.php`.
- The Super Admin role cannot be edited or deleted.
- Login `admin` / `password` (from `AdminSeeder`) is a Super Admin.

## How a request is checked

1. `AdminAuth` middleware: logged in? Not disabled? Otherwise back to the login page.
2. `AdminCan` middleware (`admin.can:cities,view`): does the role have that box? Otherwise a **403 "No permission"** page.
3. Both run **before** Laravel looks up the record of the URL, so a person without rights gets 403 even for an id that does not exist (not a 404 that leaks anything).
4. Views: the sidebar link, the "New ..." button, "Edit" and "Delete" show only when the role allows them. In Blade:

```blade
@adminCan('cities', 'create')  <a ...>New city</a>  @endadminCan
@adminSuper  ...  @endadminSuper
```

In PHP: `$admin->hasPermission('bookings', 'update')`, `$admin->isSuper()`.

## Pages

| Page | URL | Permission |
|---|---|---|
| Roles list | `/admin/roles` | roles.view |
| Role form: name, description, the matrix (a row "All" ticks the whole row) | `/admin/roles/create`, `/admin/roles/{id}/edit` | roles.create / roles.update |
| Staff list, search | `/admin/staff` | staff.view |
| Staff form: name, username, role, password, active | `/admin/staff/create`, `/admin/staff/{id}/edit` | staff.create / staff.update |

Leaving the password empty when editing keeps the old password.

## Safety rules (all tested)

**Staff**
- You cannot delete yourself, switch yourself off or change your own role.
- The **last active Super Admin** cannot be deleted, disabled or demoted.
- Only a Super Admin can give the Super Admin role, and only a Super Admin can edit or delete a Super Admin.
- A **disabled** admin cannot log in, and one who is switched off while logged in is logged out at the next click.
- An admin without a role can open only the dashboard and own profile.

**Roles**
- A role that still has staff cannot be deleted.
- **You cannot give a permission you do not have yourself.** Otherwise someone who may edit roles could make their own role all-powerful.
  Boxes you cannot tick are greyed out in the form. If you edit a role that already has such a box, it keeps its old value.
- Unknown sections or actions sent to the server are ignored.

## Trash visibility

The trash (`/admin/trash`) holds soft-deleted bookings, flights and airports (see `day-5-6-flights-and-bookings.md`).

- A **Super Admin** sees everything that was deleted, and who deleted it.
- Everybody else sees **only what they deleted themselves**, and only in sections where their role has the Delete box.
- The same rule applies to restore and delete-for-good: someone else's record answers 404.

## Files

```
config/permissions.php                          sections and actions
database/migrations/2026_11_18_100000_create_roles_and_permissions.php
app/Models/Role.php  RolePermission.php  Admin.php (role(), hasPermission(), isSuper(), isLastActiveSuper())
app/Http/Middleware/AdminCan.php  AdminAuth.php
app/Http/Controllers/Admin/RoleController.php  StaffController.php
app/Providers/AppServiceProvider.php            Blade @adminCan and @adminSuper
bootstrap/app.php                               alias admin.can, middleware order
resources/views/admin/roles/*  staff/*  errors/403.blade.php
routes/admin.php                                every route has its admin.can middleware
tests/TestCase.php                              createAdmin(), createRole(), actingAsAdmin() for tests
```

## Try it

```
php artisan migrate
```

1. Log in as `admin` / `password`.
2. **Roles > New role**: name "Support", tick Bookings: View + Update, Flights: View. Save.
3. **Staff > New staff member**: name "Ayna", username `ayna`, role Support, a password.
4. Log in as `ayna`: the sidebar shows only Bookings and Flights, she can cancel a booking, but cannot delete it or open Users.
