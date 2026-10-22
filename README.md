# Laravel, React Starter Template

This is a Laravel + Inertia.js (React) Starter template. The stack uses Vite for bundling and Tailwind CSS for styling.

## Tech Stack

- Backend: Laravel 13, PHP 8.3+
- Frontend: Inertia.js, React 19, Vite 8
- Styling/UI: Tailwind CSS, Headless UI, Lucide icons
- Auth: built-in Laravel authentication scaffolding, Sanctum
- Tooling: Ziggy, Axios

## Requirements

- PHP 8.3+
- Composer
- Node.js 22.12+ and npm
- A database (MySQL/PostgreSQL/SQLite)

## Installation

1) Install backend dependencies

```
composer install
```

2) Create environment file and app key

```
cp .env.example .env
php artisan key:generate
```

3) Configure your database in `.env`, then run migrations

```
php artisan migrate
```

4) Install frontend dependencies and build assets

```
npm ci
npm run typecheck
npm run build
```

## Development

Start the app server, queue worker, logs, and Vite together:

```
composer dev
```

Or run the backend and Vite separately in two terminals:

```
php artisan serve
```

```
npm run dev
```

## Tests

```
composer test
```

## Useful Composer Scripts

- `composer setup` — install deps, create `.env`, key, migrate, build assets
- `composer dev` — run app server, queue, logs, and Vite
- `composer test` — run test suite
- `npm run typecheck` — check TypeScript types
- `npm run test:browser` — run the language-switcher browser test with `TEST_EMAIL` and `TEST_PASSWORD` set; the user needs `edit-settings` permission
