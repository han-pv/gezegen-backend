# Day 5 + Day 6: airports, flights, bookings

Everything here is covered by `FlightApiTest`, `BookingApiTest`, `ExpireBookingsCommandTest` and `AdminTravelTest`.
**Full API reference with request and response examples: open `/docs`** (source: `docs/openapi.json`).
Staff roles and the permission boxes: see `roles-and-permissions.md`.

## The rules, in one place

The three numbers are **constants at the very top of `app/Models/Booking.php`**. Change them there, nowhere else.

| Constant | Now | Meaning |
|---|---|---|
| `Booking::PAYMENT_TIMEOUT_MINUTES` | 5 | A new booking must be paid within this many minutes, or it is cancelled and the seats go back. |
| `Booking::FULL_REFUND_HOURS_BEFORE_DEPARTURE` | 24 | Cancelled **more than** this many hours before departure: full refund. |
| `Booking::LATE_CANCELLATION_FEE_PERCENT` | 40 | Cancelled this many hours before departure or later: the company keeps this percent (the customer gets the rest back). |
| `Booking::MAX_PASSENGERS` | 9 | Most passengers in one booking. |

`ExpireBookingsCommandTest::test_the_three_rules_are_constants` fails when a number changes, to show what the rules are now.

## The life of a booking

```
POST /api/bookings                      seats are taken at once
        |
     pending  ----- POST /pay within 5 minutes ----->  confirmed
        |                                                   |
        | 5 minutes pass, no /pay                           | POST /cancel (customer) or staff cancel
        v                                                   v
    cancelled (reason: payment_timeout)                 cancelled (reason: customer or staff)
    seats go back, no money                             seats go back, money rules below
```

- **Seats**: `flights.seats_left` goes down when the booking is made and up when it is cancelled.
  The change runs in a transaction that locks the flight row (`lockForUpdate`), so two buyers cannot take the last seat together.
  Seats go back only if the flight has **not left yet**.
- **Price**: calculated by the server (`price x passengers`). A copy of the flight price is kept in `price_per_passenger`,
  so changing the flight price later does not touch old bookings.
- **Pay** is fake: calling `POST /api/bookings/{code}/pay` is the payment. No body.
- **Too late**: `/pay` after the deadline cancels the booking and answers **422** with `code: payment_expired` and the message
  *"Time is up: the payment was not made within 5 minutes, so the booking was cancelled. Please make a new booking."*
  The same answer comes if the scheduler had already cancelled it.
- **Codes**: bookings are addressed by their code (`GZ-7K3M9Q`), not by id. Only the owner can see, pay or cancel (403 for others).
- **Passport numbers** are stored in full, masked in the API (`*****567`) and shown in full to staff.

## Cancelling and money

Only for a booking that was **paid**. A booking that was never paid has no money to give back.

| Who cancels, and when | Company keeps | Customer gets |
|---|---|---|
| Customer, **more than 24 h** before departure | 0 | 100% |
| Customer, **24 h or less** before departure, or after it | 40% | 60% |
| **Staff** (admin panel), any time | 0 | 100% |

There is no real money movement. `cancellation_fee`, `refund_amount` and `refund_status = "paid"` are only a record.
Before cancelling, `refund_if_cancelled_now` on a confirmed booking shows the customer what they would get.
The 24-hour line is exact: 24 h + 1 min is free, 24 h - 1 min costs 40% (tested).

## Automatic cancel of unpaid bookings

`php artisan bookings:expire` cancels every pending booking whose time is over. It is scheduled **every minute** in `routes/console.php`.

- Local: keep `php artisan schedule:work` running.
- Server: one cron line `* * * * * cd /path && php artisan schedule:run`.
- Even without the scheduler, the booking lists (customer list, admin list and detail, flight page) cancel late bookings **when they are opened**,
  so nobody sees a stale "pending". The cancelled rows stay in the admin table with the reason **payment timeout**.

## API

| Method | URL | Lock | What |
|---|---|---|---|
| GET | `/api/airports` | open | All airports A to Z. `q`, `city` filters. |
| GET | `/api/flights` | open | Search: `from`, `to` (airport code **or** city slug), `date` (YYYY-MM-DD), `passengers`, `sort` (departure, price), `per_page`. Only flights that have not left and have enough free seats. |
| GET | `/api/flights/{id}` | open | One flight. A flight that left or is in the trash: 404. |
| GET | `/api/bookings` | token | My bookings, newest first. |
| POST | `/api/bookings` | token | Book: `flight_id`, `passengers[]` (full_name, passport_number, birth_date). |
| GET | `/api/bookings/{code}` | token, owner | One booking with passengers. |
| POST | `/api/bookings/{code}/pay` | token, owner | The Buy button. |
| POST | `/api/bookings/{code}/cancel` | token, owner | Cancel. |

Business errors answer **422** with `{"message": ..., "code": ...}`:
`not_enough_seats`, `flight_unavailable`, `payment_expired`, `already_paid`, `booking_cancelled`, `already_cancelled`.
Bad input answers the usual 422 with `errors`.

All booking logic is in `app/Services/BookingService.php` (`create`, `pay`, `cancel`, `expireDue`), used by the API, the admin panel and the command.

## Admin panel

| Page | Permission | What |
|---|---|---|
| Airports | airports.* | CRUD. The code (3 letters) is upper-cased and unique, also against the trash. |
| Flights | flights.* | CRUD. The limit (`seats_total`) cannot go below the seats already sold. New flights must leave in the future. Airports cannot change while bookings hold seats. |
| Flight page | flights.view | Seats (limit, sold, left, progress bar) and **every booking of the flight with its passengers**, with a Cancel button. |
| Bookings | bookings.view | All customers' bookings. Filters: status, code or customer. Detail: customer, flight, money, passengers with full passport numbers. |
| Cancel booking | bookings.update | Staff cancel: always a full refund. Records who cancelled. |
| Trash | bookings / flights / airports `.delete` | See below. |
| Dashboard | - | Cards: bookings, upcoming flights, airports. |

## Soft delete and the trash

"Delete" in Airports, Flights and Bookings moves the record to the **trash** (soft delete: `deleted_at`). The row stays, customers no longer see it,
and `deleted_by` remembers which admin did it (`App\Models\Concerns\Trashable`).

The **Delete box covers three things**: move to the trash, restore, delete for good.

**What may be trashed**

| Record | Allowed when |
|---|---|
| Booking | it is **cancelled**, or its flight **already left**. A living booking (pending, or confirmed on a future flight) must be cancelled first. |
| Flight | no pending or confirmed booking waits for it (a flight that already left is always fine). |
| Airport | no flight that has not left yet uses it. |

**Who sees the trash** (`/admin/trash`): a Super Admin sees everything and who deleted it. Everybody else sees **only what they deleted**, in sections where their role has Delete.

**Restore**: a booking cannot come back before its flight, a flight not before its airports.
**Delete for good**: not possible while other records point to it: a flight with bookings (even trashed or cancelled ones), an airport with flights (even trashed ones).
A booking deleted for good takes its passengers with it.

**Other guards**
- A **city** with airports (even in the trash) cannot be deleted.
- A **user** with active bookings cannot be deleted from the admin panel. Cancel the bookings first, so the seats go back.
- A trashed booking still shows its flight to the customer if the flight is trashed later; trashed bookings are hidden from the customer's list.

## Files

```
database/migrations/2026_11_18_110000_create_airports_and_flights_tables.php
database/migrations/2026_11_18_120000_create_bookings_tables.php
app/Models/Airport.php  Flight.php  Booking.php  BookingPassenger.php  Concerns/Trashable.php
app/Services/BookingService.php
app/Exceptions/BookingException.php
app/Console/Commands/ExpireBookings.php        + Schedule in routes/console.php
app/Policies/BookingPolicy.php
app/Http/Resources/AirportResource.php  FlightResource.php  BookingResource.php
app/Http/Controllers/Api/AirportController.php  FlightController.php  BookingController.php
app/Http/Controllers/Admin/AirportController.php  FlightController.php  BookingController.php  TrashController.php
resources/views/admin/airports/*  flights/*  bookings/*  trash/*
database/factories/AirportFactory.php  FlightFactory.php  BookingFactory.php
database/seeders/AirportSeeder.php  FlightSeeder.php        (DatabaseSeeder calls them)
tests/Feature/FlightApiTest.php  BookingApiTest.php  ExpireBookingsCommandTest.php  AdminTravelTest.php
```

## Try it

```
php artisan migrate
php artisan db:seed --class=AirportSeeder      # needs the cities from CitySeeder
php artisan db:seed --class=FlightSeeder
php artisan schedule:work                      # in a second terminal
```

Then in Bruno (import `docs/openapi.json`): log in, `GET /flights?from=ASB&to=istanbul`, `POST /bookings`, wait 5 minutes (or call `/pay` at once), `POST /bookings/{code}/cancel`.
