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

Read-only, no authentication, CORS enabled, 60 requests/minute per IP. Documented at `/api-docs`
(`resources/views/api-docs.blade.php`).

```
GET /api/years
GET /api/zip/28202
GET /api/schedule?year=2027&zip=28202,28801
GET /api/schedule?year=2027&lat=35.229&lon=-80.8419                       # custom location (tz optional)
```

## How times are calculated

`app/Services/SolarCalculator.php` is a PHP port of the medium-precision solar model in
[`reference/sunrise_sunset.js`](reference/sunrise_sunset.js) (and the VBA version in `reference/`):
accurate to roughly 10–15 seconds for 1980–2050, horizon altitude −0.833° (no refraction or elevation
adjustments). The PHP and JavaScript versions agree to the millisecond. Details:

- The sunset is computed for the Friday before each listed Sabbath, converted to the location's local
  time (daylight saving is handled by the IANA time zone) and **rounded to the nearest minute**.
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

## Time zones for coordinates

When `/api/schedule` is called with `lat`/`lon` and no `tz`, `app/Services/TimezoneLookup.php` resolves the
IANA zone offline from `resources/data/timezones.bin` (about 2.5 MB). That file is generated by
`scripts/build_tz_data.py` (Python + Shapely) from the
[timezone-boundary-builder](https://github.com/evansiroky/timezone-boundary-builder) `timezones-with-oceans`
GeoJSON release, with borders simplified to about 500 m. The data is © OpenStreetMap contributors, licensed
[ODbL](https://opendatacommons.org/licenses/odbl/1-0/). To refresh it, download the release asset, unzip it and run
`python3 scripts/build_tz_data.py combined-with-oceans.json resources/data/timezones.bin 0.005`.
Against the unsimplified data, 1 of 4,000 random points worldwide resolved differently (a disputed border area).

The calculator page uses the same data in the browser: `reference/timezone_lookup.js` (a port of the PHP class)
reads `/reference/timezones.bin`, downloaded once when coordinates are typed in.

## Caching (Cloudflare)

`/schedule.pdf` and the JSON API send `Cache-Control: public, max-age=300, s-maxage=1800` and an `ETag`:
browsers reuse a response for 5 minutes, shared caches such as Cloudflare for 30 minutes, and both then
revalidate by ETag. The PDF's ETag is computed from its inputs (schedule data, share URL, logo, template files),
so a revalidation gets a `304` without running the PDF engine. An edit to offerings, cities, settings or the logo
shows up within about 30 minutes; to show it sooner, purge the cache in Cloudflare (Caching > Purge Cache).
Session/XSRF cookies are stripped from `public` responses (`StripCookiesFromPublicResponses`), because a
response that sets a cookie is not cached. Cloudflare caches `.pdf` URLs by default; add a Cache Rule
("eligible for cache", respect origin TTL) to cache `/api/*` too. Check `cf-cache-status` in the response headers.
