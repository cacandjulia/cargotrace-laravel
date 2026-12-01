# Deployment

CargoTrace is a standard Laravel app (PHP 8.3+). Any host that can run PHP, Composer and a MySQL database works.

## 1. Production `.env`
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
APP_KEY=            # php artisan key:generate --show

DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
CACHE_STORE=database
SHOW_DEMO_ACCOUNTS=true   # keep true for the course demo, false for a real system
```
Never commit `.env`. Only `.env.example` is in the repository.

## 2. Install and migrate
```
composer install --no-dev --optimize-autoloader
php artisan key:generate        # only on first install
php artisan migrate --force
php artisan db:seed --force     # demo data and demo accounts (first install only)
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
The web server's document root must be the `public/` folder. `storage/` and `bootstrap/cache/` must be writable.

## 3. Using MySQL locally (Laragon)
1. Start MySQL in Laragon and create an empty database, e.g. `cargotrace` (HeidiSQL or `CREATE DATABASE cargotrace;`).
2. In `.env` set `DB_CONNECTION=mysql`, `DB_DATABASE=cargotrace`, `DB_USERNAME=root`, `DB_PASSWORD=` (Laragon default is empty).
3. Run `php artisan migrate --seed`.

## 4. Hosting options
| Option | Notes |
|---|---|
| Shared hosting with cPanel | Easiest. Upload the project, point the domain to `public/`, create a MySQL database in cPanel, set `.env`, run migrations (Terminal or a one-time route). |
| Railway / Render | Connect the GitHub repository, add a MySQL service, set the environment variables, build with Composer. Free tiers have limits. |
| VPS | Nginx/Apache + PHP-FPM + MySQL. Most control, most setup. |

## 5. After deploying
- Open `/login` and check the demo accounts work.
- Run through the demo scenario: create a shipment, add tracking events, trigger a delay/exception, open the map and the API.
- Put the live URL in the README.
