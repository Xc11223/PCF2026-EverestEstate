# Élite Estates

A Laravel 12 luxury property marketplace with a responsive editorial storefront, listing search, map view, saved homes, property comparison, inquiries, private viewing requests, client and advisor workspaces, administrator tools, and illustrative investment calculators.

## Requirements

- PHP 8.2+ with `pdo_sqlite`, `pdo_mysql`, `fileinfo`, and `mbstring`
- Composer
- Node.js and npm
- MySQL is supported; the supplied local configuration uses SQLite so the demo runs without a separate database service

## Run locally (Windows)

From `C:\Users\lonir\OneDrive\Desktop\projekti final\final`:

```powershell
composer install
npm install
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000) for the sign-in, account creation, and guest-browsing entry page. Choosing **Browse as Guest** opens the editorial homepage at `/discover`. For live asset rebuilding, use a second terminal and run `npm run dev`.

The demo seeder creates 32 residences across Dubai, London, Monaco, New York, Paris, and Zurich; eight advisors; private opportunities; categories; amenities; editorial stories; and populated client activity, including a saved home, comparison, pending viewing, saved deal, and illustrative portfolio. Account preferences offer English or Albanian and local, AED, CHF, EUR, GBP, or USD display currency. Currency conversions use indicative demo rates, not live exchange quotes. To recreate this sample data from scratch, run `php artisan migrate:fresh --seed`. **That command deletes existing database data.**

## Run with Docker

Install Docker Desktop, then start the application from the project directory:

```powershell
docker compose up --build
```

Open [http://localhost:8000](http://localhost:8000). On first startup, Docker creates the MySQL database, generates an application key, applies migrations, and loads the demo seed data. Use the development demo accounts listed below to sign in. The first build needs an internet connection to download the container images and build dependencies.

The database and uploaded files are stored in named Docker volumes, so they survive container restarts and `docker compose down`. Each laptop gets the same seeded starting dataset, then keeps its own changes. This setup does not synchronize changes between laptops; for shared, live data, point the app at a single centrally hosted database instead. To intentionally delete the local database and uploads and start over, run `docker compose down --volumes`.

## Development demo accounts

These are seeded development-only credentials. Change them before exposing the application beyond a local environment.

| Access | Email | Password |
| --- | --- | --- |
| Administrator | `admin@elite.test` | `password` |
| Property advisor | `agent1@elite.test` | `password` |
| Client | `client@elite.test` | `password` |

Additional advisors use `agent2@elite.test` through `agent8@elite.test`, with the same development password.

## MySQL configuration

Create a database, update the local `.env` values, then run migrations and the seeder:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=elite_estates
DB_USERNAME=root
DB_PASSWORD=
```

```powershell
php artisan config:clear
php artisan migrate --seed
```

Never use demo credentials in production. Configure a real mail transport before relying on password-reset email delivery; the default local mail configuration is intended for development.

## Main routes

- `/` — entry page with sign-in, registration, and guest browsing
- `/discover` — editorial homepage
- `/properties` — filtered marketplace with grid, list, and map views
- `/properties/{slug}` — property gallery, advisor inquiry, viewing request, calculators, and portfolio action
- `/properties/compare` — client comparison shortlist
- `/deals` — exclusive opportunities
- `/architecture` — Arché editorial collection
- `/intelligence` — listing-derived market snapshots, ROI calculator, and mortgage estimate
- `/my-estate` — client dashboard
- `/agent` — advisor listings, inquiries, and viewing requests
- `/admin` — platform, users, listings, deals, catalog, and editorial management

All yield, ROI, mortgage, and market figures are illustrative estimates based on demonstration data and user-entered assumptions—not verified market data, financial advice, or a lending offer.

## Checks

```powershell
php artisan test
npm run build
```
