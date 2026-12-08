# Gezegen - 8 Day Plan

Every day: **morning** read the doc of the day + play the chain game,
**day** AI writes the code and you read every function, **evening** build a chain yourself, run tests, commit.

| Day | Topic | Main thing to learn | Status |
|---|---|---|---|
| 1 | Sanctum + register/login + **City** (API read, admin CRUD) | Request life: route -> middleware -> controller -> model -> resource. Token vs session. | done |
| 2 | **User profile**: update name/phone, avatar upload, change password | File upload, `storage:link`, `$request->user()` | done |
| 3 | **Hotels + hotel images** (API read with filters, admin CRUD) | `belongsTo` / `hasMany`, query filters, pagination | done |
| 4 | **Reviews**: rating, comment, photos, replies | Policies (only the owner can edit), `parent_id`, average rating | done |
| - | **Admin roles and permissions** (done before day 5, so day 5 and 6 pages are built with it): staff, roles, a permission matrix with View / Create / Update / Delete boxes | Middleware with parameters, `config/` registry, Blade `@adminCan` | done |
| 5 | **Airports + Flights**: search (from, to, date, passengers). Admin CRUD, soft delete, trash | Building a search query, dates, soft deletes | done |
| 6 | **Bookings**: book (seats held), fake pay within 5 minutes, "My bookings", cancel with refund rules, admin cancel, trash | `DB::transaction`, `lockForUpdate`, scheduler, status | done |
| 7 | **AI chat bot** (OpenRouter free model via Laravel `Http`, `POST /api/chat`, stateless with `history`, plus read-only tool calling: `app/Services/ChatTools.php`, max 4 rounds) | Calling an outside service | in progress |
| 8 | **Vue** (separate project `../gezegen-frontend-new`): every page, 3 languages (en, ru, tk), TMT prices | axios, vue-router, vue-i18n, Vite proxy instead of CORS | done |
| 9 | **Hotel rooms + hotel bookings**: room types per hotel, free rooms by date, book, fake pay within 5 minutes, cancel with refund rules, admin rooms + hotel bookings + trash | Availability by date ranges (night by night), the same booking pattern as flights | done |

## Planned tables

| Table | Columns |
|---|---|
| users | + phone, avatar (day 2) |
| hotels | city_id, name, slug, description, address, stars, phone, email, cover_image, latitude, longitude, rating_avg, reviews_count, is_active |
| hotel_images | hotel_id, path, sort_order |
| reviews | hotel_id, user_id, parent_id (reply), rating (empty for replies), body |
| review_images | review_id, path |
| roles, role_permissions | name, is_super / role_id, section, action. `admins` got role_id and is_active |
| airports | city_id, name, code + soft delete (deleted_at, deleted_by) |
| flights | from_airport_id, to_airport_id, airline, flight_number, departs_at, arrives_at, price, seats_total, seats_left + soft delete |
| bookings | user_id, flight_id, code, passengers_count, price_per_passenger, total_price, status, expires_at, paid_at, cancelled_at, cancel_reason, cancelled_by_admin_id, cancellation_fee, refund_amount, refund_status + soft delete |
| booking_passengers | booking_id, full_name, passport_number, birth_date |
| rooms | hotel_id, name, description, max_guests, beds, size_m2, price_per_night, quantity, image, is_active |
| hotel_bookings | user_id, hotel_id, room_id, code (GH-...), check_in, check_out, nights, rooms_count, guests_count, guest_name, guest_phone, price_per_night, total_price, status, expires_at, paid_at, cancelled_at, cancel_reason, cancelled_by_admin_id, cancellation_fee, refund_amount, refund_status + soft delete |
| chat_messages | user_id, role, content |

Day 3 and 4 notes: [day-3-4-hotels-and-reviews.md](day-3-4-hotels-and-reviews.md)

Roles and permissions: [roles-and-permissions.md](roles-and-permissions.md)

Day 5 and 6 notes (flights, bookings, refunds, trash): [day-5-6-flights-and-bookings.md](day-5-6-flights-and-bookings.md)

Day 7 chat flow (animated, open by double click): [chat-flow-explained.html](chat-flow-explained.html)
