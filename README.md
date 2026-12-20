# TeamPool

TeamPool is a Laravel and Vue application for team pools, fan contributions, and allocation of paid funds to athletes. The database foundation, weighted allocation calculator, admin allocation-run endpoints, payment webhook intake, contribution processing, fan contributions, login, a role-based dashboard, and a shared branded UI are in place.

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js and npm
- MySQL, as configured in `.env.example`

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
| Database (default) | MySQL | configured in `.env.example` |
| Runtime used locally | Node.js / npm | 24.18.0 / 11.16.0 |

Create the local database before migrating:

```sql
CREATE DATABASE team_pool;
```

Update `.env` if your MySQL host, database, username, or password differ from `.env.example`. Set `WEBHOOK_SECRET` to the shared payment-provider secret. `.env.example` contains a dummy local value. `QUEUE_CONNECTION` is `database`.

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
php artisan migrate
npm install
npm run build
```

`composer setup` does not run seeders.

## Migrations

Current migrations:

- `0001_01_01_000000_create_users_table`
- `0001_01_01_000001_create_cache_table`
- `0001_01_01_000002_create_jobs_table`
- `2026_12_19_153410_add_role_to_users_table`
- `2026_12_19_153411_create_pools_table`
- `2026_12_19_153412_create_pool_members_table`
- `2026_12_19_153413_create_contributions_table`
- `2026_12_19_153414_create_payment_events_table`
- `2026_12_19_153415_create_allocation_runs_table`
- `2026_12_19_153416_create_allocation_lines_table`
- `2026_12_19_173505_add_immutability_triggers_to_allocation_tables`

Business tables:

| Table | Purpose |
| --- | --- |
| `users` | Authenticated accounts with `admin` or `fan` role |
| `pools` | Team pools and allocation periods |
| `pool_members` | Athletes and allocation weights |
| `contributions` | Fan contributions and payment status |
| `payment_events` | Incoming webhook events and duplicate protection |
| `allocation_runs` | Historical allocation calculations |
| `allocation_lines` | Amount allocated to each athlete |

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

## Seeding

Seed the demo data:

```bash
php artisan db:seed
```

Rebuild the schema and seed in one step:

```bash
php artisan migrate:fresh --seed
```

`DatabaseSeeder` calls `UserSeeder`, `PoolSeeder`, `PoolMemberSeeder`, and `ContributionSeeder`. Together they create:

- 1 admin and 2 fans
- 1 pool named `Team Pool`, starting 30 days ago and ending yesterday
- 3 athletes with weights `1`, `1`, and `2`
- 6 contributions: `c_001`, `c_002`, `c_003`, `c_004`, `c_005`, and `c_456`

Paid contributions total `10000` cents. Payment events, allocation runs, and allocation lines are not seeded.

Demo accounts use the password `password`:

| Name | Email | Role |
| --- | --- | --- |
| Admin | `admin@example.com` | admin |
| Fan One | `fan.one@example.com` | fan |
| Fan Two | `fan.two@example.com` | fan |

These credentials are for local development only. Sign in at `/login`.

## Running the application

Start the application:

```bash
composer run dev
```

This runs `php artisan dev`. The default application URL is `http://localhost:8000`.

Developer overview of the business flow: [APP-BUSINESS-LOGIC-FLOW.md](APP-BUSINESS-LOGIC-FLOW.md).

The UI uses the brand color `#93d962`, background `#f8f8f8`, and primary dark color `#0A090B`. Those values are defined as CSS variables in `resources/css/app.css` and reused through Tailwind theme tokens. The Hybrid Media Works logo is served from `public/images/logo.png` through the reusable `AppLogo` component on the login page and in the full-width header. The header shows the logo and app name on the left, and the signed-in user plus logout on the right. On desktop, the sidebar sits below the header. On smaller screens, a hamburger button in the header opens an off-canvas menu. Page titles appear in the main content area. Notifications use Vue Sonner toasts in the top-right corner. They support success, error, warning, and info messages from Laravel and Inertia flash data, include a close button, and dismiss automatically after 3 seconds.

Current flow:

1. Open `/` and sign in at `/login`.
2. Admins land on Allocations. Fans land on My Contributions.
3. The sidebar shows Allocations and Contributions for admins, and My Contributions for fans. On smaller screens, open that menu with the hamburger button. The menu closes after a link is chosen, or when the overlay, close button, or Escape key is used.
4. On Allocations, choose a closed pool from the dropdown, which uses a `ChevronDown` icon, then Run allocation, Rerun existing allocation, or View history. If the selected pool has no run yet, Confirm opens a confirmation alert before creating the allocation. Cancel, the overlay, or Escape closes the alert without submitting. Accepting it creates the allocation. Rerun uses the same alert before a correction is submitted. After a pool has been run, Run allocation is disabled, Confirm is hidden until Rerun existing allocation is selected, and this note appears: `This pool allocation is run once you can now rerun it.` Confirm stays disabled while the request is running. After a successful allocation or rerun, a toast appears and the page opens the View history tab. View history shows the selected pool's runs as stacked full-width cards, newest first. The current run uses a Hybrid green accent. Each card shows the run ID, status, total cents, creation date, correction reason, and superseded run reference. If no history exists, a centered empty state is shown. The allocation lines table remains below the cards, ordered by run ascending, and uses Laravel pagination with 4 records per page.
5. Contributions and My Contributions tables also use Laravel pagination with 4 records per page.

Admin allocation-run endpoints require `auth` and `admin` middleware. `GET /my-contributions` requires `auth` and `fan` middleware. JSON requests from guests receive `401`. Users without the required role receive `403`.

`AllocationRunPolicy` supplies frontend booleans for create, correct, view, and history actions. Route protection still uses middleware.

`POST /webhooks/payments` accepts payment-provider events. It does not require a user login. The request must include an `X-Signature` header containing the HMAC-SHA256 hex digest of the raw body, using `WEBHOOK_SECRET`. Valid events are stored as pending `payment_events` and queued. Duplicate `event_id` values return HTTP 200 without another insert or job. `ProcessPaymentEventJob` then calls `ContributionService` to mark matching contributions paid or refunded.

Process queued payment events with:

```bash
php artisan queue:work
```

Send a signed local webhook for contribution `c_456` with:

```bash
php artisan webhook:simulate
```

The command posts to `APP_URL` `/webhooks/payments`. The event ID stays `evt_123` so a second run tests idempotency.

| Method | Route | Purpose |
| --- | --- | --- |
| POST | `/admin/allocation-runs` | Create a run for a closed pool |
| POST | `/admin/allocation-runs/{run}/correct` | Insert a corrected run |
| GET | `/admin/pools/{pool}/allocation-runs/current` | Read the current run |
| GET | `/admin/pools/{pool}/allocation-runs/history` | Read run history |
| POST | `/webhooks/payments` | Accept a signed payment webhook |
| GET | `/my-contributions` | List the authenticated fan's paid and refunded contributions |
| GET | `/login` | Show the login form |
| POST | `/login` | Sign in |
| POST | `/logout` | Sign out |
| GET | `/dashboard` | Redirect to the role home page |
| GET | `/allocations` | Admin allocation dashboard |
| GET | `/contributions` | Role-based contributions page |

## Testing

Run the Pest suite:

```bash
php artisan test --compact
```

Run a single file or filter:

```bash
php artisan test --compact tests/Feature/ExampleTest.php
php artisan test --compact tests/Unit/AllocationServiceTest.php
php artisan test --compact tests/Feature/AllocationRunServiceTest.php
php artisan test --compact tests/Feature/AllocationRunControllerTest.php
php artisan test --compact tests/Feature/PaymentWebhookTest.php
php artisan test --compact tests/Feature/ContributionServiceTest.php
php artisan test --compact tests/Feature/FanContributionTest.php
php artisan test --compact tests/Feature/SimulateWebhookCommandTest.php
php artisan test --compact --filter=successful
```

`AllocationService` distributes integer cents by member weight. The seeded example of `10000` cents and weights `1`, `1`, and `2` allocates `2500`, `2500`, and `5000`.

Pest tests use Arrange, Act, and Assert comments to separate setup, the behavior under test, and the expected result.

Tests use an in-memory SQLite database.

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

## Review files

These files record setup, AI usage, and development history:

- [README.md](README.md) — setup, installation, migrations, seeding, and testing
- [AGENTS.md](AGENTS.md) — instructions and development rules for the AI agent
- [.cursor/rules/](.cursor/rules/) — Cursor-specific instructions
- [AI-LOG.md](AI-LOG.md) — main AI prompts, development plan, mistakes, and corrections
- [NOTES.md](NOTES.md) — implemented and skipped features, decisions, security checklist, future improvements, and time spent
- [APP-BUSINESS-LOGIC-FLOW.md](APP-BUSINESS-LOGIC-FLOW.md) — business flow and overall application hierarchy for developers

Keep those files updated as development continues so the recorded history stays complete.
