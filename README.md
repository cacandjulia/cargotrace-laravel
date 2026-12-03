# CargoTrace — Global Shipment Visibility & Tracking Platform

A Laravel web application for logistics companies and their customers to track shipments across the world:
validated status lifecycle, historical tracking timeline, delay/ETA rules, exception management,
role-based access control, a Sanctum-secured REST API, interactive maps (sea and air routes), live weather,
news, exchange rates and shipping-cost estimates.

Course project: Web Programming 2 (UAS). Author: **Caca Nurul Dwi Julia**.
The user interface is in Indonesian; code, API and documentation are in English.

**Live demo:** https://cargotrace-laravel.ethiodeploy.app  ·  **Repository:** https://github.com/cacandjulia/cargotrace-laravel

## Problem and solution
Shipment information is scattered, customers do not know the latest status, delays are not visible in one place,
and operators have no way to prioritise follow-ups. CargoTrace centralises shipments, carriers, locations and
tracking events, shows the journey on a timeline and a map, detects delays with deterministic rules and
surfaces exceptions and operational metrics on a dashboard.

## Features
- **Shipment lifecycle** with backend-validated transitions: `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (`CANCELLED` allowed from `CREATED` / `BOOKED`). Terminal states cannot go back.
- **Tracking timeline**: append-only events with time, location, coordinates and description; normal and exception events are distinguished; current location comes from the latest valid event.
- **Delay and ETA rules**: delayed when the latest ETA is later than the expected arrival. Severity: ≤ 6 h `LOW`, > 6–24 h `MEDIUM`, > 24 h `HIGH`. Thresholds are configurable (`DELAY_LOW_MAX`, `DELAY_MEDIUM_MAX`).
- **Exception management**: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`; severity; `OPEN → INVESTIGATING → RESOLVED`; detection and resolution times stored.
- **Sea and air modes**: ship and plane icons on the map, great-circle arcs for air routes, ports for sea and airports for air shipments.
- **Cost and transactions**: freight cost per shipment (manual or estimated from distance, weight and mode), transaction count and total value on the shipments page and dashboard, CSV export.
- **Maps**: Leaflet + OpenStreetMap with origin, destination and tracking points, popups, OpenSeaMap shipping lanes and rain radar.
- **International news** with search and country editions (Google News RSS).
- **Dashboard** computed from the database: totals, in transit, delivered, delayed, open exceptions, by status and carrier, delay and exception rate.
- **Search, filter, sort and server-side pagination** by number, status, carrier, origin, destination, mode, date range and delay status.
- **In-app notifications** and an **audit log** (actor, action, time, entity).
- **Role-based access control** enforced on the server.

## Roles
| Role | Can do |
|---|---|
| Administrator | Everything an operator can, plus manage users, carriers, locations; view audit log; delete shipments |
| Logistics Operator | Create and update shipments, add tracking events, manage exceptions |
| Customer | View only their own shipments, status, ETA, timeline, map, notifications |

## Tech stack
PHP 8.3+, Laravel 13, Blade, Tailwind CSS (CDN), vanilla JavaScript + Fetch API, MySQL 8 (SQLite also works for quick local runs),
Eloquent ORM with migrations and seeders, Laravel Sanctum, Laravel HTTP Client, Leaflet.js, Chart.js, PHPUnit.

## Architecture
Routes and middleware → controllers → policies/services → Eloquent models → database; external APIs are called from services
with timeouts and fallbacks. Details and diagram: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md).
Database: [`docs/ERD.md`](docs/ERD.md) and [`docs/DATA_DICTIONARY.md`](docs/DATA_DICTIONARY.md).

## Setup
Requirements: PHP 8.3+, Composer, MySQL 8 (or SQLite), Git. On Windows, Laragon provides all of them
(see also `PANDUAN_LARAGON.md`, in Indonesian).

```bash
git clone <your-repository-url> cargotrace
cd cargotrace
composer install
cp .env.example .env
php artisan key:generate
```
Edit `.env`. For MySQL create an empty database first, then set:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```
(For SQLite use `DB_CONNECTION=sqlite` and create an empty `database/database.sqlite`.)
```bash
php artisan migrate --seed
php artisan serve
```
Open http://127.0.0.1:8000.

### Demo accounts
Shown on the login page (click to auto-fill). All data is synthetic and these credentials are intentionally public demo values for the course project.

| Role | Email | Password |
|---|---|---|
| Administrator | caca@gmail.com | cacabaikhati |
| Logistics Operator | operator@cargotrace.test | password123 |
| Customer | global@contoh.test | password123 |

Hide the box with `SHOW_DEMO_ACCOUNTS=false`. On an existing database run `php artisan db:seed --class=DemoAccountsSeeder`.
Sample air shipments: `php artisan db:seed --class=AirDemoSeeder`.

### Environment variables
See `.env.example`. Notable: `DELAY_LOW_MAX`, `DELAY_MEDIUM_MAX` (delay thresholds, hours), `FALLBACK_IDR_PER_USD`
(used when the exchange-rate service is unreachable), `SHOW_DEMO_ACCOUNTS`. No API key is required for the integrated services,
and no secret is committed to the repository.

## Tests
```bash
php artisan test
```
- `tests/Feature/CargoTraceTest.php`: login, guest redirect, access control, status transitions, delay and severity rules, validation, notifications, admin-only pages.
- `tests/Feature/ApiTest.php`: token login, 401 without token, role-based 403, 422 validation errors, 404, tracking history and transitions, registration cannot create admins, logout, demo accounts.

## REST API
Base URL `/api`, JSON only, Bearer token (Sanctum). Import
[`docs/CargoTrace.postman_collection.json`](docs/CargoTrace.postman_collection.json) into Postman, run a "Login as ..." request first
(the token is saved automatically) and set `base_url`.

| Method | Endpoint | Access |
|---|---|---|
| POST | `/api/register`, `/api/login` | Public (throttled). Registration always creates a customer |
| POST | `/api/logout` · GET `/api/user` | Authenticated |
| GET | `/api/shipments` | Authenticated. Filters: `q`, `status`, `carrier_id`, `origin_id`, `destination_id`, `delayed`, `date_from`, `date_to`, `sort`, `dir`; pagination: `page`, `per_page` (max 50). Customers only see their own |
| POST | `/api/shipments` | Admin, operator |
| GET | `/api/shipments/{id}` | Owner customer, admin, operator |
| PUT/PATCH | `/api/shipments/{id}` | Admin, operator |
| DELETE | `/api/shipments/{id}` | Admin |
| GET / POST | `/api/shipments/{id}/tracking` | View: authorised users · Add: admin, operator |
| GET / POST | `/api/shipments/{id}/exceptions` | View: authorised users · Add: admin, operator |
| PATCH | `/api/exceptions/{id}` | Admin, operator |
| GET | `/api/carriers`, `/api/locations` | Authenticated |
| POST | `/api/carriers`, `/api/locations` | Admin, operator |

Status codes: `200`/`201` success, `401` unauthenticated, `403` forbidden, `404` not found, `422` validation errors (`{"message": ..., "errors": {...}}`).

## Security
Password hashing, auth middleware, server-side authorization (policies and role middleware), form/request validation,
CSRF protection on web forms, Blade escaping (XSS), Eloquent parameter binding (SQL injection), mass-assignment protection
(`$fillable`, role never accepted from public registration), login/registration throttling, `.env` excluded from Git.

## Deployment
See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

## External services and attribution
No API key needed. Please respect each provider's usage policy.
- [Open-Meteo](https://open-meteo.com) weather · [open.er-api.com](https://www.exchangerate-api.com/docs/free) exchange rates · [RainViewer](https://www.rainviewer.com/api.html) radar
- Map data © [OpenStreetMap](https://www.openstreetmap.org/copyright) contributors; tiles from OpenStreetMap, OpenTopoMap, Esri, CARTO and [OpenSeaMap](https://www.openseamap.org)
- News headlines via Google News RSS (links lead to the original publishers)
- Libraries: Laravel, Laravel Sanctum, Leaflet, Chart.js, Tailwind CSS, Plus Jakarta Sans (Google Fonts)

AI assistance (Claude by Anthropic) was used during development; all code was reviewed and is explainable by the author.

## Known limitations and future work
- Demo data is synthetic; shipping costs are simulated estimates, not real carrier tariffs.
- Positions come from manually entered tracking events, not real GPS or carrier integrations.
- Tailwind is loaded from a CDN; a production build with Vite would remove that dependency.
- Air route points in demo data are simple interpolations.
- Future work: email notifications, carrier integrations, CI with GitHub Actions, Docker setup, soft deletes for shipments.
