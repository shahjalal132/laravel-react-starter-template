# Laravel, React Starter Template

Laravel 13, Inertia 3, React 19, TypeScript, Vite 8, and Tailwind CSS. Development works either natively in WSL or in Laravel Sail.

## Requirements

**Native:** PHP 8.3+ with the extensions required by Composer, Composer, Node.js 22.12+ with npm, and SQLite (or another database configured in `.env`). PHP 8.5.12 and Node 24 are supported.

**Sail:** Docker Engine with Compose, plus host PHP 8.3+ and Composer for the initial `vendor/laravel/sail` bootstrap. Sail builds a PHP 8.5 and Node 24 container, MySQL 8.4, and Mailpit. Host Node.js is not needed for Sail setup.

The Sail web container checks for PHP 8.5.12 or newer before starting Laravel. This is the patched 8.5 release in the [October 2026 PHP security advisory](https://www.php.net/archive/2026.php#2026-10-21-5). Check the actual container version with `./vendor/bin/sail php -v` after startup.

## Native WSL setup

```bash
./setup.sh native
composer dev
```

The script creates `.env` only when absent, installs dependencies with `composer install` and `npm ci`, generates an app key only when missing, then migrates, seeds, typechecks, and builds. The native configuration in `.env` uses SQLite by default. Run `./setup.sh native` again to apply migrations and seed updates; it retains the app key and the existing demo admin password.

## Laravel Sail setup

```bash
./setup.sh sail
./vendor/bin/sail npm run dev
```

Open the app at [http://localhost:8000](http://localhost:8000) and Mailpit at [http://localhost:8025](http://localhost:8025). The demo administrator seeded by `DatabaseSeeder` is `admin@mail.com` with password `12345678` on a fresh database. Change this password for any nonlocal deployment.

The Sail script starts the containers, then runs Composer, migrations, seeding, `npm ci`, TypeScript checks, and the production build inside Sail. Vite binds to the container network for hot reload; keep `./vendor/bin/sail npm run dev` running in a separate terminal while developing.

Sail receives MySQL, Mailpit, and `APP_URL=http://localhost:8000` settings from `compose.yaml`. Your host `.env` remains configured for native SQLite development. Sail's MySQL starts with a **fresh, separate database** in the `sail-mysql` Docker volume; the existing SQLite database and its data are not imported or modified by Sail setup. `./setup.sh sail` can be run again without replacing the app key, admin password, or MySQL volume data.

Sail starts Laravel with `artisan serve --no-reload` so the HTTP worker retains the Compose database and mail settings even though `.env` contains native SQLite values. Restart Sail after editing `.env` values that Laravel needs to read.

## Sail commands

```bash
./vendor/bin/sail up -d             # Start existing containers
./vendor/bin/sail stop              # Stop containers; retain MySQL data
./vendor/bin/sail artisan migrate   # Run Artisan inside PHP 8.5 container
./vendor/bin/sail artisan db:seed
./vendor/bin/sail composer install
./vendor/bin/sail npm ci
./vendor/bin/sail npm run dev
./vendor/bin/sail test              # PHPUnit uses in-memory SQLite
./vendor/bin/sail npm run typecheck
./vendor/bin/sail npm run build
```

Use `./vendor/bin/sail down` to remove containers while retaining the MySQL volume. Avoid `down -v` unless you intend to delete Sail's database. The host MySQL port is 3307; internal container connections use port 3306. Mailpit SMTP is available on host port 1025 and inside Sail at `mailpit:1025`.

To change host ports or Sail database credentials, add these optional values to `.env` before the first Sail startup:

```dotenv
SAIL_APP_PORT=8000
VITE_PORT=5173
FORWARD_DB_PORT=3307
FORWARD_MAILPIT_PORT=1025
FORWARD_MAILPIT_DASHBOARD_PORT=8025
SAIL_DB_DATABASE=laravel
SAIL_DB_USERNAME=sail
SAIL_DB_PASSWORD=password
SAIL_DB_ROOT_PASSWORD=rootpassword
```

The values above are local defaults. Database credential changes after MySQL has initialized require updating the existing database users or creating a fresh volume. PHPUnit is forced to use in-memory SQLite and the array mailer even when run through Sail.

## Native checks and browser test

```bash
composer test
npm run typecheck
npm run build
TEST_EMAIL=admin@mail.com TEST_PASSWORD=12345678 npm run test:browser
```

The browser test checks language switching with a user who has `edit-settings` permission. Point it to Sail with `APP_URL=http://localhost:8000` if desired.
