# ClockIn API

Staff attendance backend built for **Univasa**. Employees clock in and out from their phone; every record is verified with **GPS coordinates, a reverse-geocoded address and a selfie**, so attendance can't be faked by a colleague or from home.

The web client lives in [clockin-app](https://github.com/ighoiggueiruesiri/clockin-app).

## What it does

- **Staff ID login** with token auth (Laravel Sanctum). Staff sign in with a staff ID, not an email.
- **Clock in / clock out** with latitude, longitude and a base64 selfie captured in the browser.
- **Photo checks** before anything is saved: real image, allowed type (JPEG/PNG/WebP), under 5 MB. Photos are resized to 800 px and re-encoded as JPEG, so a ~1 MB webcam capture is stored at well under 100 KB.
- **Address lookup** from coordinates via OpenStreetMap Nominatim, with a 3-second timeout. If the geocoder is slow or down, the clock-in still succeeds and the failure is logged.
- **Admin reports**: paginated attendance list, filter by staff ID and date, and secure photo viewing.

## Engineering decisions worth a look

| Problem | How it's handled |
|---|---|
| Double-tap creates two clock-ins | The insert runs in a DB transaction that locks the user's row (`lockForUpdate`), so concurrent requests are serialized and the second one is rejected with `409` |
| Wasted work on invalid requests | A fast, non-locking rule check runs first; the photo processing and network call only happen if the request can succeed |
| Slow network call holding a lock | Geocoding runs *before* the transaction, never inside it |
| Orphaned photos | If a request loses the race, its saved photo is deleted |
| Night shifts | Clock-in/out rules use the open shift, not the calendar date, so shifts can cross midnight. A clock-in older than 16 hours is treated as abandoned |
| Shared hosting without `storage:link` | Photos are streamed through an authenticated route instead of a public symlink, with a strict filename pattern to block path traversal |

## API

All routes are prefixed with `/api`. Everything except login needs `Authorization: Bearer <token>`.

| Method | Route | Who | Purpose |
|---|---|---|---|
| `POST` | `/login` | anyone | `{ staff_id, password }` → token + user |
| `POST` | `/attendance` | staff | `{ type: clock_in \| clock_out, latitude, longitude, photo }` |
| `GET` | `/attendance/status` | staff | Am I clocked in, and since when? |
| `GET` | `/attendance` | admin | Paginated records. Query: `staff_id`, `date`, `per_page` (1–100) |
| `GET` | `/attendance/photo/{filename}` | admin | Stream a stored selfie |

## Stack

PHP 8.1+ · Laravel 10 · Laravel Sanctum · MySQL · GD (image processing) · OpenStreetMap Nominatim

## Run it locally

```bash
composer install
cp .env.example .env          # set DB_* and SEED_ADMIN_PASSWORD
php artisan key:generate
php artisan migrate --seed    # creates the first admin from your .env
php artisan serve
```

No credentials live in the code. The seeder reads `SEED_ADMIN_STAFF_ID` and `SEED_ADMIN_PASSWORD` from `.env`; in the local environment it also creates three demo staff accounts using `SEED_STAFF_PASSWORD`.

## Data model

- `users`: `name`, `staff_id` (unique), `password`, `is_admin`
- `attendances`: `user_id`, `type`, `latitude`, `longitude`, `address`, `photo_path`, `date` (Africa/Lagos), timestamps

---

Built by [Iruesiri Igho-Iggue](https://github.com/ighoiggueiruesiri) · [Portfolio](https://www.resourcexity.com/portfolio)
