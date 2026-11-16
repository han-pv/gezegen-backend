# Gezegen - 8 Day Plan

Every day: **morning** read the doc of the day + play the chain game,
**day** AI writes the code and you read every function, **evening** build a chain yourself, run tests, commit.

| Day | Topic | Main thing to learn | Status |
|---|---|---|---|
| 1 | Sanctum + register/login + **City** (API read, admin CRUD) | Request life: route -> middleware -> controller -> model -> resource. Token vs session. | done |
| 2 | **User profile**: update name/phone, avatar upload, change password | File upload, `storage:link`, `$request->user()` | done |
| 3 | **Hotels + hotel images** (API read with filters, admin CRUD) | `belongsTo` / `hasMany`, query filters, pagination | done |
| 4 | **Reviews**: rating, comment, photos, replies | Policies (only the owner can edit), `parent_id`, average rating | done |
| 5 | **Airports + Flights**: search (from, to, date, passengers) | Building a search query, dates | |
| 6 | **Bookings** up to the "Buy" button, "My bookings", cancel | `DB::transaction`, seats, status | |
| 7 | **AI chat bot** (OpenRouter free model via Laravel `Http`, `POST /api/chat`, stateless with `history`, plus read-only tool calling: `app/Services/ChatTools.php`, max 4 rounds) | Calling an outside service | in progress |
| 8 | **Vue**: login, cities, hotels, flight search, chat. Map if time is left. | CORS, Bearer token from Vue | |

## Planned tables

| Table | Columns |
|---|---|
| users | + phone, avatar (day 2) |
| hotels | city_id, name, slug, description, address, stars, phone, email, cover_image, latitude, longitude, rating_avg, reviews_count, is_active |
| hotel_images | hotel_id, path, sort_order |
| reviews | hotel_id, user_id, parent_id (reply), rating (empty for replies), body |
| review_images | review_id, path |
| airports | city_id, name, code |
| flights | from_airport_id, to_airport_id, airline, flight_number, departs_at, arrives_at, price, seats_total, seats_left |
| bookings | user_id, flight_id, code, passengers_count, total_price, status |
| booking_passengers | booking_id, full_name, passport_number, birth_date |
| chat_messages | user_id, role, content |

Day 3 and 4 notes: [day-3-4-hotels-and-reviews.md](day-3-4-hotels-and-reviews.md)

Day 7 chat flow (animated, open by double click): [chat-flow-explained.html](chat-flow-explained.html)
