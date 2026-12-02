# Sabbath Offering & Friday Sunset Schedule

A small web app that produces a printable **Friday sunset & Sabbath offering schedule**
(web page or PDF) for one or many locations. It replaces the Excel/VBA workflow.

- **Visitors (no login)** pick a year and locations, optionally add their own locations by
  **ZIP code** with a custom column heading (e.g. "Someville SDA Church"), then view the
  schedule or open the PDF in the browser's viewer (to print or save). The URL of the page can be shared or bookmarked.
- **One-page year:** with one or two locations, January–June and July–December sit side by side so the whole year fits on a single page (web and PDF).
- **Responsive:** on screens 1100px and wider the full table is shown (at about 125% size). On narrower screens
  (phones, tablets) a separate layout shows one location at a time, chosen from a dropdown (remembered on that
  device), with the months as headings above the rows.
- **Admins** log in to manage the offering calendar, the default locations and the headings.
- Built with Laravel, SQLite and dompdf (pure PHP, no external PDF tools needed).

## Requirements

PHP 8.3+ with the `sqlite3`/`pdo_sqlite`, `mbstring`, `gd`, `dom`, `zip` and `curl` extensions, and Composer.

## Install

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed        # creates tables, the 9 Carolina cities and the 2027 offering calendar
php artisan zips:import           # downloads US ZIP code coordinates (needed for custom ZIP columns)
php artisan admin:create you@example.com --name="Your Name"   # prompts for a password
php artisan serve                 # http://localhost:8000
```

Set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL` in `.env` for a real server, and point the
web server's document root at `public/`. Back up `database/database.sqlite` — it holds all your data.

## Adding the logo

Put your logo in the **`branding/`** folder at the project root, named **`logo.svg`**:

```
branding/logo.svg
```

(`logo.png` or `logo.jpg` are used if there is no SVG.) It appears at the top-left of the PDF and in
the site header. Image files in `branding/` are git-ignored, so the logo is never committed — copy it
onto each server yourself. **If there is no logo, or the logo can't be drawn, everything still works**:
the schedule and PDF are simply produced without it. A simple SVG (plain shapes/paths) renders most
reliably in the PDF; if a complex SVG fails, export it as a PNG instead.

## Admin guide

Log in at `/admin/login`.

- **Offerings** — one row per **Sabbath (Saturday)** date. The sunset shown is for the **Friday before**.
  Add, edit and delete rows per year, or paste many with *Bulk add* (`2028-01-01, Local Church Budget`
  per line). For a new year, use the next-year button.
- **Locations** — the default columns (name, state, latitude/longitude, time zone, order, and whether it
  is pre-selected for visitors). Use *Fill in from ZIP code* to look up coordinates and a time zone.
- **Settings** — the heading (organization name) and subtitle (`{year}` is replaced).

## JSON API

Read-only, no authentication, CORS enabled (`Access-Control-Allow-Origin: *`), limited to 60 requests/minute per IP.

```
GET /api/years
GET /api/schedule?year=2027&zip=28202
GET /api/schedule?year=2027&zip=28202,28801      # several ZIP codes (or zip[]=28202&zip[]=28801, max 20)
```

`year` defaults to the latest year with a schedule. Example response (abridged):

```json
{
  "year": 2027,
  "locations": [
    {"zip": "28202", "city": "Charlotte", "state": "NC", "latitude": 35.229, "longitude": -80.8419, "timezone": "America/New_York"}
  ],
  "offerings": [
    {
      "sabbath_date": "2027-01-02",
      "sunset_date": "2027-01-01",
      "name": "Local Church Budget",
      "sunsets": {
        "28202": {"time": "5:22", "time24": "17:22", "iso": "2027-01-01T17:22:00-05:00"}
      }
    }
  ]
}
```

`sunset_date` is the Friday before `sabbath_date`; times are local to the location, rounded to the nearest
minute. A sunset value of `null` means the sun does not set that day. Invalid input returns HTTP 422 with
`{"message": ..., "errors": {...}}`. The ZIP codes must be in the imported ZIP table (`php artisan zips:import`).

## How times are calculated

`app/Services/SolarCalculator.php` is a PHP port of the medium-precision solar model in
[`reference/sunrise_sunset.js`](reference/sunrise_sunset.js) (and the VBA version in `reference/`):
accurate to roughly 10–15 seconds for 1980–2050, horizon altitude −0.833° (no refraction or elevation
adjustments). The PHP and JavaScript versions agree to the millisecond. Details:

- The sunset is computed for the Friday before each listed Sabbath, converted to the location's local
  time (daylight saving is handled by the IANA time zone) and **rounded to the nearest minute**.
  (The VBA helper `RoundedTime` adds 20 seconds before truncating instead, i.e. rounds up from :40.)
- Polar day/night (no sunset) shows `—`.
- Checked against the 2027 Excel schedule: all 468 values are within one minute, and about 90% match
  exactly using approximate city-centre coordinates. The exact coordinates used in Excel are unknown;
  the remaining one-minute differences are what a few hundredths of a degree of location difference
  produce (0.04° of longitude is about 10 seconds).
- Time zones for ZIP codes are a best-effort lookup by state/county/longitude. A few border ZIP codes in
  states split across zones may be wrong, and Arizona's Navajo Nation (which observes DST) is not
  special-cased. Default locations use the time zone an admin sets.

## Data sources

ZIP code coordinates come from [GeoNames](https://www.geonames.org/) postal code data, licensed
[CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Re-run `php artisan zips:import` to refresh it.

## Development

```bash
php artisan test
```

`tests/fixtures/offering_2027.json` holds the values from the 2027 Excel schedule used as a regression check.
The original JavaScript and VBA implementations are kept in `reference/`.

## License

MIT — see [LICENSE](LICENSE).
