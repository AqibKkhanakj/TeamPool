<<<<<<< HEAD
# TeamPool

TeamPool is a Laravel application currently based on the official Laravel blank Vue starter kit. The repository contains the starter welcome page, user model, default migrations, and example tests. TeamPool business features have not been implemented yet.

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js and npm
- SQLite, or another database configured in `.env`

Verified local versions on 2026-12-19:

| Layer | Technology | Version |
| --- | --- | --- |
| Language | PHP | 8.4.16 |
| Framework | Laravel | 13.48.0 |
| SPA adapter | Inertia Laravel / Inertia Vue | 3.8.0 / 3.12.0 |
| Frontend | Vue | 3.5.48 |
| Styling | Tailwind CSS | 4.3.5 |
| Typed routes | Laravel Wayfinder | 0.1.23 |
| Bundler | Vite Plus | 1.8.0 |
| Language | TypeScript | 5.9.3 |
| Tests | Pest | 5.4.0 |
| Formatter | Laravel Pint | 1.33.0 |
| Static analysis | Larastan | 3.16.0 |
| Database (default) | SQLite | configured in `.env.example` |
| Runtime used locally | Node.js / npm | 24.18.0 / 11.16.0 |

## Setup and installation

From the project root:

```bash
composer setup
```

That script installs PHP and JavaScript dependencies, copies `.env.example` to `.env` when `.env` is missing, generates an application key, runs migrations, and builds frontend assets.

Manual equivalent:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
npm run build
```

`composer setup` does not run seeders.

## Migrations

The starter kit currently includes these migrations:

- `0001_01_01_000000_create_users_table`
- `0001_01_01_000001_create_cache_table`
- `0001_01_01_000002_create_jobs_table`

Run pending migrations:

```bash
php artisan migrate
```

Check migration status:

```bash
php artisan migrate:status
```

Rebuild the schema from scratch:

```bash
php artisan migrate:fresh
```

`migrate:fresh` deletes existing tables. Use it only on a local database.

On 2026-12-19, `php artisan migrate:status` reported all three starter migrations as ran.

## Seeding

Seed the starter demo user:

```bash
php artisan db:seed
```

Rebuild the schema and seed in one step:

```bash
php artisan migrate:fresh --seed
```

`DatabaseSeeder` creates one user:

| Field | Value |
| --- | --- |
| Name | Test User |
| Email | `test@example.com` |
| Password | `password` |

The password comes from `UserFactory`, which hashes `password` for factory users. These credentials are for local development only. The current starter kit has no login page.

## Running the application

Start the application:

```bash
composer run dev
```

This runs `php artisan dev`. The default application URL is `http://localhost:8000`.

Current starter flow:

1. Open `/` for the welcome page.

## Testing

Run the Pest suite:

```bash
php artisan test --compact
```

Run a single file or filter:

```bash
php artisan test --compact tests/Feature/ExampleTest.php
php artisan test --compact --filter=successful
```

Other project commands:

```bash
composer test
composer lint
composer lint:check
composer types:check
npm run types:check
npm run check
```

`composer test` clears config, runs Pint in check mode, runs PHPStan, then runs `php artisan test`.

On 2026-12-19, `php artisan test --compact` passed: 2 tests, 2 assertions.

## Review files

These files record setup, AI usage, and development history:

- [README.md](README.md) — setup, installation, migrations, seeding, and testing
- [AGENTS.md](AGENTS.md) — instructions and development rules for the AI agent
- [.cursor/rules/](.cursor/rules/) — Cursor-specific instructions
- [AI-LOG.md](AI-LOG.md) — main AI prompts, development plan, mistakes, and corrections
- [NOTES.md](NOTES.md) — implemented and skipped features, decisions, security checklist, future improvements, and time spent

Keep those files updated as development continues so the recorded history stays complete.
=======
# TeamPool
>>>>>>> 8e34865e92b87eb74cd298459d423425c53a1d42
