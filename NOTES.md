# Notes

This file records TeamPool implementation status, technical decisions, security notes, future improvements, and time spent.

History rules:

- Append new phase records.
- Do not delete earlier history.
- Record only work, decisions, and measurements that actually happened.

## Implemented features

### Phase 1 — Review documentation and agent rules (2026-12-19)

- Created `README.md`, `AGENTS.md`, `AI-LOG.md`, and `NOTES.md`.
- Created always-applied Cursor rule `.cursor/rules/teampool.mdc`.
- Updated `.gitignore` so `AGENTS.md` and `.cursor/rules/` can be included in review.

### Existing starter-kit baseline (present before Phase 1)

These capabilities were already in the repository. They were not implemented in Phase 1.

- Laravel blank Vue starter kit
- Welcome page at `/`
- User model, factory, and users/cache/jobs migrations
- Database seeder that creates `Test User` / `test@example.com`
- Pest example tests

## Skipped features

### Phase 1

- TeamPool business logic
- Authentication, teams, and dashboard features
- New models, migrations, seeders, routes, controllers, or Vue pages
- Git commit and push

No product specification for later TeamPool features was provided in this phase, so later domain features are not listed as skipped product requirements.

## Technical decisions

- Documentation describes the repository as it exists now: a Laravel blank Vue starter kit named TeamPool, without additional domain features.
- Stack versions in `README.md` come from `composer show --direct`, `package-lock.json`, `php -v`, `php artisan --version`, `node -v`, and `npm -v`.
- Demo credentials come from `DatabaseSeeder` and `UserFactory`. User records were not queried.
- Setup instructions follow the existing `composer setup` script and note that seeding is a separate step.
- Review history is append-only in `AI-LOG.md` and `NOTES.md`.
- `.gitignore` previously ignored `/AGENTS.md` and `/.cursor`. Those ignore rules were narrowed so the required review files can be included.
- Time spent is recorded from the conversation start and the local clock.

## Security checklist

Current starter-kit observations, not a completed TeamPool security review:

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [ ] Authentication, authorization, and login rate limiting are not implemented in the current starter kit
- [ ] TeamPool-specific authorization rules are not defined yet
- [ ] Demo credentials are suitable for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

## Assumptions

- Later phases will add TeamPool business features on top of the current starter kit.
- Local development uses the default `.env.example` values unless a developer changes `.env`.
- The documented demo user is available after `php artisan db:seed`.
- SQLite remains the default database unless `.env` is changed.
- Review files must stay updated so the full development history remains available.

## Limitations

- TeamPool domain features are not implemented.
- The application currently serves the starter welcome page only.
- There is no login or registration flow.
- `APP_NAME` is currently `Laravel`.
- This repository is not a Git repository in the current workspace.
- Seeded database contents were not queried in this phase.
- Browser verification was not performed in this phase.

## Future improvements

- Implement the requested TeamPool business features in later phases.
- Add authentication if later features require signed-in users.
- Add TeamPool-specific seed data and demo accounts if later phases require them.
- Update `APP_NAME` and related branding when product work begins.
- Re-run and record the Pest suite after behavior changes.
- Expand the security checklist as TeamPool authorization and data rules are added.
- Initialize Git when the project is ready to be versioned for review.

## Phase 2 — Database foundation (2026-12-19)

### Implemented features

- User roles: `admin` and `fan`
- Pools with allocation periods
- Pool members as athletes with weights
- Contributions with public IDs, amounts, statuses, and paid/refunded timestamps
- Payment event storage for later webhook processing
- Allocation runs and allocation lines
- Factories for all business models
- Demo seed data for 1 admin, 2 fans, 1 pool, 3 athletes, and 6 contributions

### Skipped features

- Authentication screens and login
- Payment provider integration and webhook handling
- Allocation calculation and history UI
- Seeded payment events, allocation runs, and allocation lines
- Git commit and push

### Technical decisions

- The prompt mixed some contribution columns into the `payment_events` list. `amount_cents`, `status`, `paid_at`, and `refunded_at` were added to `contributions` because the seed data requires amounts, statuses, and paid/refunded timestamps.
- `users.role` defaults to `admin`, matching the requested default.
- Pool members are athletes and are not linked to user accounts.
- `allocation_runs` stores `created_at` only. Superseded state is derived from `supersedes_id` on a later run.
- `period_start` and `period_end` use `DATETIME` because MySQL rejected two required `TIMESTAMP` columns without valid defaults.
- Standard Laravel `created_at` and `updated_at` columns were added to the new tables except `allocation_runs`.
- Factory users default to `fan`. The database default remains `admin`.
- Demo passwords remain `password`.
- The starter `Test User` seeder record was replaced by the requested admin and fans.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [ ] Authentication, authorization, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] TeamPool-specific authorization rules are not defined yet
- [ ] Demo credentials are suitable for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Assumptions

- Later phases will add authentication, contribution flows, webhook handling, and allocation.
- Local development uses MySQL database `team_pool`.
- Tests continue to use in-memory SQLite.
- Seeded contribution dates should stay inside the pool period.

### Limitations

- The application still serves the starter welcome page only.
- There is no login or registration flow.
- Payment events and allocations exist only as schema.
- `APP_NAME` is currently `Laravel`.
- Browser verification was not performed in this phase.

### Future improvements

- Add authentication and role-based access.
- Build contribution and fake payment flows.
- Process payment webhooks idempotently through `payment_events`.
- Implement allocation calculation, remainder handling, and superseding runs.
- Add feature tests for seeding, contributions, webhooks, and allocations.

## Phase 3 — Separate entity seeders (2026-12-19)

### Implemented features

- `UserSeeder` creates the admin and two fans.
- `PoolSeeder` creates `Team Pool`.
- `PoolMemberSeeder` creates the three athletes.
- `ContributionSeeder` creates the six contributions.
- `DatabaseSeeder` calls those seeders in dependency order.

### Skipped features

- Seeders for payment events, allocation runs, and allocation lines, because those tables are still seeded with zero records.
- Authentication, payments, allocation workflows, commit, and push.

### Technical decisions

- Each entity seeder owns its records and looks up required parent rows by the seeded email or pool name.
- Seed order is users, pool, pool members, then contributions.
- Demo data values were left unchanged.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [ ] Authentication, authorization, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] TeamPool-specific authorization rules are not defined yet
- [ ] Demo credentials are suitable for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add seeders later if payment events or allocations need demo records.
- Continue with authentication, contribution flows, webhooks, and allocation.

## Phase 4 — AllocationService (2026-12-19)

### Implemented features

- `AllocationMemberData` DTO
- Pure `AllocationService` for weighted cent distribution
- Unit tests for normal distribution, rounding, equal and zero weights, missing weights, mixed weights, tie-breaking, empty members, negative inputs, duplicate IDs, zero total, reordered members, and integer overflow

### Skipped features

- `PaymentWebhookService`
- `PaymentEventService`
- `AllocationRunService`
- `FanContributionService`
- Authentication, payment webhooks, allocation persistence, commit, and push

### Technical decisions

- Allocation uses integer cents, `intdiv()`, and modulo only.
- Leftover cents use the largest remainder method. Equal remainders go to the lowest member ID.
- Missing or null weights become `0`. If every weight is `0`, members are treated as equal weight `1`.
- Valid non-empty results are sorted by member ID and must sum to the total.
- Invalid totals, weights, duplicate IDs, and overflow throw exceptions.
- The service has no database, Eloquent, or facade dependencies.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [ ] Authentication, authorization, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] TeamPool-specific authorization rules are not defined yet
- [ ] Demo credentials are suitable for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Implement the remaining planned services.
- Persist allocation runs through `AllocationRunService`.
- Add authentication and fan-scoped contribution access.

## Phase 5 — Arrange, Act, Assert test comments (2026-12-19)

### Implemented features

- Arrange, Act, and Assert comments in the existing Pest tests
- Agent and Cursor rules that keep later tests on the same structure

### Skipped features

- New allocation behavior
- Remaining planned services
- Commit and push

### Technical decisions

- Each test now labels setup as Arrange, the behavior under test as Act, and the expected outcome as Assert.
- Exception tests assign the allocating closure in Act and assert the exception separately.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [ ] Authentication, authorization, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] TeamPool-specific authorization rules are not defined yet
- [ ] Demo credentials are suitable for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Keep Arrange, Act, and Assert comments in later service and feature tests.

## Phase 6 — AllocationRunService (2026-12-19)

### Implemented features

- `AllocationRunService` for create, correct, current, and history
- Admin allocation-run HTTP endpoints
- Store and correct form requests
- Admin-only `AllocationRunPolicy`
- Application and database immutability for allocation records
- Feature tests for calculation, authorization, filtering, corrections, immutability, and rollback

### Skipped features

- Login and registration screens
- Payment webhook processing
- Fan contribution listing
- Allocation UI
- Commit and push

### Technical decisions

- Contribution eligibility uses `created_at` within the pool period and current `paid` status, so delayed confirmations can be included later.
- A pool may have only one unsuperseded run. Corrections insert a new run with `supersedes_id`.
- Queries are scoped by pool ID and wrapped in transactions with row locks.
- Allocation records cannot be updated or deleted at model or trigger level.
- Admin JSON endpoints return JSON. Guests are redirected to `/` for non-JSON requests because no login route exists.
- `Pool` uses `AllocationRunPolicy` for current and history authorization.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run actions are restricted to administrators
- [x] Allocation records are immutable at application and database levels
- [ ] Login, registration, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Limitations

- There is still no login screen, so admin routes cannot be used from the browser without an authenticated session.
- Browser verification was not performed in this phase.

### Future improvements

- Add authentication screens.
- Process payment webhooks.
- Add fan-scoped contribution access.
- Build an admin allocation UI on top of the new endpoints.

## Phase 7 — Auth and admin middleware (2026-12-19)

### Implemented features

- `auth` and `admin` middleware on allocation-run routes
- `EnsureUserIsAdmin` middleware
- Removed `AllocationRunPolicy` and policy authorization calls

### Skipped features

- Recreating an allocation-run policy for later frontend use
- Login screens
- Commit and push

### Technical decisions

- Route protection uses `auth` and `admin` middleware instead of policies.
- Form requests validate input only. They no longer perform policy authorization.
- `AllocationRunService` still verifies the admin on create and correct.
- Controllers no longer call `authorize()`.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [ ] Login, registration, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add an allocation-run policy later if frontend triggers need it.
- Add authentication screens.

## Phase 8 — AllocationRunPolicy for later frontend use (2026-12-19)

### Implemented features

- `AllocationRunPolicy` with `create`, `correct`, `view`, and `viewAny`
- Policy tests for admin, fan, and superseded-run correction

### Skipped features

- Vue and Inertia allocation screens
- Passing policy booleans through Inertia props
- Changing allocation routes back to policy authorization
- Commit and push

### Technical decisions

- Allocation routes remain protected by `auth` and `admin` middleware.
- The policy is ready for later frontend permission props.
- `correct()` is limited to the current unsuperseded run.
- Update and delete remain denied because allocation records are immutable.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [ ] Login, registration, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Evaluate the policy in the Vue and Inertia frontend and pass the boolean props.
- Add authentication screens.

## Phase 9 — Simplify immutability migration (2026-12-19)

### Implemented features

- Looped creation and rollback of allocation immutability triggers

### Skipped features

- Changes to trigger names, abort messages, or allocation behavior
- Commit and push

### Technical decisions

- Nested loops iterate the allocation tables and update/delete events.
- Literal SQL is selected per driver so PHPStan and both SQLite and MySQL remain supported.
- Rollback still drops the same four triggers with `DROP TRIGGER IF EXISTS`.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [ ] Login, registration, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Keep later trigger migrations looped when more immutable tables are added.

## Phase 10 — Payment webhook intake (2026-12-19)

### Implemented features

- `POST /webhooks/payments` for signed payment-provider events
- HMAC-SHA256 verification of `X-Signature` against the raw request body
- Form Request validation for `payment.succeeded` and `payment.refunded`
- Pending `payment_events` insertion and `ProcessPaymentEventJob` dispatch
- Duplicate `event_id` handling that returns HTTP 200 without another insert or job
- Rate limiting and a CSRF exception for this endpoint only
- Pest coverage for valid events, signatures, duplicates, job dispatch, validation, and rate limiting

### Skipped features

- Contribution updates from payment events
- Full `ContributionService` processing
- Queue worker
- Laravel Event or Listener classes
- Authentication screens
- Commit and push

### Technical decisions

- The webhook stays on the web route stack so CSRF can exclude only this endpoint.
- Signature verification uses the raw body, `WEBHOOK_SECRET`, and `hash_equals()`.
- Event insertion and database-queue dispatch share one transaction on the default database connection.
- Duplicate protection uses the unique `event_id` constraint and catches concurrent unique-constraint failures.
- `QUEUE_CONNECTION` remains `database`. Tests fake the queue and do not process jobs.
- A throwing `ContributionService` stub exists only so the job type hint can resolve. It does not update contributions.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [ ] Login, registration, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Implement `ContributionService::processPaymentEvent()` and start the queue worker.
- Replace the dummy webhook secret outside local development.

## Phase 11 — Contribution payment processing (2026-12-19)

### Implemented features

- `ContributionService::processPaymentEvent()` for queued payment events
- Pending contributions become paid on `payment.succeeded`
- Pending or paid contributions become refunded on `payment.refunded`
- Refund-before-success leaves the contribution refunded
- Processing-level idempotency for processed or rejected events
- Rejection of unknown contributions and amount mismatches
- Timestamp protection for repeated success or refund events
- Pest coverage for contribution processing and queued job execution

### Skipped features

- New contributions created from payment events
- Allocation record changes
- Additional endpoints or controllers
- Authentication screens
- Local queue worker process
- Commit and push

### Technical decisions

- All contribution updates happen in `ContributionService` inside one database transaction.
- The payment event and matching contribution are locked with `lockForUpdate()`.
- Success events change only pending contributions. Refunded status is never overwritten.
- Repeated success or refund events mark the new event processed without changing existing timestamps.
- Invalid events use rejected status and the failure codes `unknown_contribution` and `amount_mismatch`.
- Unexpected exceptions roll back the transaction so the queued job can retry.
- `ProcessPaymentEventJob` remains a thin wrapper around the service.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [ ] Login, registration, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Run `php artisan queue:work` in local development so webhook events are processed.
- Replace the dummy webhook secret outside local development.
- Add authentication screens.

## Phase 12 — Fan contributions endpoint (2026-12-19)

### Implemented features

- `GET /my-contributions` for authenticated fans
- Read-only `FanContributionService::getMyContributions()`
- Paid and refunded contributions with pool names
- Pest coverage for authorization, scoping, status filters, response shape, and empty results

### Skipped features

- Fan contributions Vue page
- Authentication screens
- Write operations on contributions
- Commit and push

### Technical decisions

- Route protection uses `auth` and `fan` middleware, matching the existing admin middleware pattern.
- The controller passes the authenticated user to the service and ignores request user IDs.
- Contributions are filtered by `user_id` and `ContributionStatus` paid or refunded.
- Pool names are eager-loaded to avoid N+1 queries.
- The response contains only `amount_cents`, `date`, `status`, and `pool_name`.
- `date` comes from `created_at`. Amounts remain integer cents.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [ ] Login, registration, and login rate limiting are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add a Vue page that consumes `GET /my-contributions`.
- Add authentication screens.

## Phase 13 — Login and role-based dashboard (2026-12-20)

### Implemented features

- Session login and logout
- Dashboard layout with sidebar and header components
- Role-based sidebar links
- Fan My Contributions page
- Admin Allocations and Contributions pages
- Allocation create and correct buttons gated by `AllocationRunPolicy`

### Skipped features

- Registration and password reset
- Additional sidebar modules beyond Allocations and Contributions
- Full demo database seed during browser verification
- Commit and push

### Technical decisions

- Login uses the existing users table and Laravel session guard.
- Guests are redirected to `/login`. Authenticated users visiting login are redirected to `/dashboard`.
- `/dashboard` sends admins to `/allocations` and fans to `/contributions`.
- Sidebar items are defined in one component so later modules can be added in the same list.
- Shared Inertia props include the user role and allocation policy booleans.
- Allocation page buttons read `allocationCan` and per-run `can_correct` / `can_view` flags.
- Styling uses Tailwind. Icons use `@lucide/vue`, the current Lucide Vue package used by shadcn-style UIs.
- The login form is a dedicated Vue component.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add more sidebar modules as they are implemented.
- Add registration only if a later request requires it.
- Seed the full demo dataset before a complete allocation walkthrough.

## Phase 14 — Remove frontend tests (2026-12-20)

### Implemented features

- Removed the login and dashboard Pest tests.

### Skipped features

- Frontend tests for login, dashboard, and role-based pages
- New frontend or backend behavior
- Commit and push

### Technical decisions

- Login, dashboard, and Vue pages remain in the application.
- Backend Pest tests remain, including allocation, webhook, contribution, and fan-contribution coverage.
- `tests/Feature/ExampleTest.php` remains as the home-route smoke test.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 15 — Admin allocations page controls (2026-12-20)

### Implemented features

- Closed-pool dropdown on the admin allocations page
- Create allocation run, Correct existing run, and View history buttons
- Run Allocation button for creating or correcting the selected pool run

### Skipped features

- Frontend Pest tests
- Open pools in the allocations dropdown
- New allocation backend rules
- Commit and push

### Technical decisions

- The dropdown lists only pools whose period has ended.
- Create allocation run and Correct existing run choose the action. Run Allocation submits that action.
- View history only displays existing runs for the selected closed pool.
- Existing create and correct endpoints remain the write path.
- AllocationRunPolicy still controls create, correct, and history visibility.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 16 — Allocation run toasts and processing state (2026-12-20)

### Implemented features

- Run Allocation disabled while a create or correct request is processing
- Shared toast for allocation success and failure messages

### Skipped features

- Frontend Pest tests
- A third-party toast package
- Laravel database or mail notifications
- Commit and push

### Technical decisions

- Toasts read Laravel session flash `success` and `error`, plus Inertia validation errors.
- Allocation run exceptions flash `error` for Inertia requests.
- JSON clients still receive JSON validation and allocation errors.
- Inertia admin requests keep redirect and error-bag responses so the toast can render.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 17 — Allocation history line details (2026-12-20)

### Implemented features

- View history shows the selected pool's allocation lines in a detail table when lines exist

### Skipped features

- Frontend Pest tests
- Allocation lines for pools other than the selected closed pool
- Commit and push

### Technical decisions

- History remains scoped to the selected closed pool.
- Line details come from the existing history payload, with athlete name and weight from the related pool member.
- The allocation lines table is shown only when the selected pool has lines.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 18 — Allocation lines order and pagination (2026-12-20)

### Implemented features

- Allocation lines table ordered by run ascending
- Laravel pagination of 10 allocation line records per page

### Skipped features

- Frontend Pest tests
- Pagination of the run history list
- Commit and push

### Technical decisions

- Pagination uses Laravel `paginate(10)` on `allocation_lines` for the selected pool.
- Table order is `allocation_run_id` ascending, then line id ascending.
- Pagination links keep `pool_id` and `view=history` so the history table stays open.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 19 — Four-record pagination for contribution tables (2026-12-20)

### Implemented features

- Allocation lines table pagination at 4 records per page
- Admin and fan contribution tables paginated at 4 records per page

### Skipped features

- Frontend Pest tests
- Pagination of `GET /my-contributions`
- Commit and push

### Technical decisions

- Contribution tables use the same Laravel pagination size as the allocation lines table.
- Fan contribution pages still exclude pending rows and stay scoped to the signed-in fan.
- The JSON fan contributions endpoint is unchanged.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 20 — webhook:simulate Artisan command (2026-12-20)

### Implemented features

- `php artisan webhook:simulate` sends a signed local payment webhook

### Skipped features

- Running `webhook:simulate`
- Running the queue worker
- Command arguments or options
- Commit and push

### Technical decisions

- The webhook secret is read from `config('services.webhook.secret')`.
- The signed raw JSON body is posted with Laravel's HTTP client.
- The event ID stays `evt_123` so repeated runs test idempotency.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 21 — Pest tests for webhook:simulate (2026-12-20)

### Implemented features

- Pest tests for `php artisan webhook:simulate`

### Skipped features

- Running `webhook:simulate` against the live app
- Running the queue worker
- Frontend tests
- Commit and push

### Technical decisions

- The command tests fake HTTP so they do not post to the live webhook endpoint.
- `Http::preventStrayRequests()` fails the test if a request is not faked.
- The tests use `Artisan::call()` and `Artisan::output()` to assert the printed status and body.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 22 — Business flow documentation (2026-12-20)

### Implemented features

- Developer documentation of the TeamPool business flow and overall hierarchy in `APP-BUSINESS-LOGIC-FLOW.md`

### Skipped features

- Application code changes
- Tests
- Commit and push

### Technical decisions

- The business-flow document is a separate file from `NOTES.md`, so the append-only implementation history stays intact.
- The outline follows the requested six business-flow sections and records the current routes, services, and role-based pages.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 23 — Global branding and UI styling (2026-12-20)

### Implemented features

- Global brand color `#93d962` and background `#f8f8f8`
- Reusable logo on the login page, sidebar, and header
- Consistent styling for login, dashboards, forms, dropdowns, tables, buttons, and toasts
- Responsive stacked layout on small screens

### Skipped features

- Backend or business-logic changes
- New modal components, because the current UI has no modals
- Frontend Pest tests
- Commit and push

### Technical decisions

- Brand and background colors live in CSS variables and Tailwind theme tokens.
- Shared classes such as `btn-primary`, `field-control`, `panel`, and `data-table` reuse those tokens.
- The provided logo is served from `public/images/logo.png` through `AppLogo`.
- The logo sits on a dark background because its wordmark is nearly white.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 24 — Header, sidebar, and form UI improvements (2026-12-20)

### Implemented features

- Primary dark color `#0A090B` in the global theme
- Full-width header with the sidebar below it
- Single logo with app name on the left and user information plus logout on the right
- Page titles in the main content area
- Input placeholders and password visibility toggle

### Skipped features

- Backend or business-logic changes
- Frontend Pest tests
- Commit and push

### Technical decisions

- `#0A090B` is stored as `--dark` and reused through Tailwind `dark` tokens.
- Hybrid green remains the primary brand color.
- `AppLogo` is unframed on the dark header and framed on the light login page.
- Page titles moved from the header into `AppLayout` main content.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 25 — Allocation history cards (2026-12-20)

### Implemented features

- Allocation history cards stacked vertically
- Current-run highlight and superseded-run neutral styling
- Empty history state with a history icon
- Run ID, status, total cents, creation date, correction reason, and superseded run reference on each card

### Skipped features

- Allocation lines table changes
- Pagination changes
- Allocation business-logic changes
- Frontend Pest tests
- Commit and push

### Technical decisions

- History cards reuse the existing newest-first history payload.
- Current status is derived by comparing each history run with the current run.
- `supersedes_id` was added to the allocations page payload for display only.
- Missing reason or superseded-run values display as `—`.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 26 — ChevronDown dropdown icon (2026-12-20)

### Implemented features

- `ChevronDown` icon on the closed-pool dropdown

### Skipped features

- Backend or business-logic changes
- Frontend Pest tests
- Commit and push

### Technical decisions

- The native select arrow is hidden with `appearance-none`.
- The Lucide icon is decorative and does not receive pointer events.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 27 — Responsive hamburger dashboard (2026-12-20)

### Implemented features

- Hamburger button on smaller dashboard screens
- Off-canvas sidebar with overlay
- Menu close on navigation, overlay click, close button, and Escape
- Desktop sidebar remains visible below the header

### Skipped features

- Backend or business-logic changes
- Frontend Pest tests
- Commit and push

### Technical decisions

- Mobile breakpoint uses Tailwind `md`.
- The header stays `h-14` so the mobile drawer can start below it.
- Role-based sidebar links are unchanged.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 28 — Allocation confirm flow and Sonner toasts (2026-12-20)

### Implemented features

- Vue Sonner toast notifications for success, error, warning, and info
- Top-right toasts with icons, colors, a close button, and 5-second dismissal
- Allocation Confirm hidden and Run allocation disabled after a pool has been run
- Confirm disabled while an allocation or rerun request is running
- Success toast and redirect to the history tab after allocation or rerun
- Rerun note under the allocation action buttons

### Skipped features

- Allocation calculation or persistence changes
- Frontend Pest tests
- Commit and push

### Technical decisions

- The blank Vue starter kit had no Sonner toasts, so the official Laravel Vue starter kit flash pattern was added.
- Existing session flash keys are mapped to the same toast payload to avoid a second notification path.
- Successful Inertia allocation requests redirect to the history view. JSON allocation endpoints are unchanged.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 29 — Three-second toast dismissal (2026-12-20)

### Implemented features

- Automatic toast dismissal after 3 seconds

### Skipped features

- Toast type, position, or close-button changes
- Backend or business-logic changes
- Frontend Pest tests
- Commit and push

### Technical decisions

- Both the per-toast flash duration and the shared toaster default were set to 3000 ms so every notification uses the same timeout.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Phase 30 — Allocation confirmation alert (2026-12-20)

### Implemented features

- Confirmation alert before allocation Confirm submits a create or rerun request

### Skipped features

- Allocation calculation or persistence changes
- Frontend Pest tests
- Commit and push

### Technical decisions

- The alert stays on the allocations page and uses the existing Confirm action only after it is accepted.
- Cancel, the overlay, and Escape close the alert without sending a request.

### Security checklist

- [x] Passwords are hashed through the user model `hashed` cast
- [x] Password and remember token are hidden on the user model
- [x] `.env` is gitignored
- [x] User roles are stored as a constrained enum cast
- [x] Contribution public IDs and payment event IDs are unique
- [x] Allocation math rejects negative values, duplicate IDs, and integer overflow
- [x] Allocation-run routes require authentication
- [x] Allocation-run routes require the admin role
- [x] Allocation-run write methods still verify the admin
- [x] Allocation records are immutable at application and database levels
- [x] Allocation-run policy abilities are limited to administrators
- [x] Payment webhooks verify HMAC signatures with a timing-safe comparison
- [x] Payment webhooks are rate limited
- [x] Only `/webhooks/payments` is excluded from CSRF verification
- [x] Payment events reject unknown contributions and amount mismatches
- [x] Fan contribution listing requires authentication and the fan role
- [x] Fan contribution listing is scoped to the authenticated user
- [x] Fan contribution responses omit internal IDs, emails, weights, and allocation amounts
- [x] Login is available and rate limited
- [x] Dashboard pages require authentication
- [x] Fans cannot open the allocations page
- [ ] Registration and password reset are not implemented
- [ ] Role is mass assignable on the user model and must be protected when registration or profile updates are added
- [ ] Demo credentials are suitable for local development only
- [ ] `.env.example` contains a dummy `WEBHOOK_SECRET` for local development only
- [ ] `APP_DEBUG` is `true` in the local `.env`

### Future improvements

- Add frontend Pest tests later if they are requested.

## Time spent








| Phase | Date | Start | End | Duration |
| --- | --- | --- | --- | --- |
| Phase 0 — Earlier documentation attempt | 2026-12-19 | 05:28 PST | 05:29 PST | about 2 minutes |
| Phase 1 — Review documentation and agent rules | 2026-12-19 | 05:37 PST | 05:39 PST | about 2 minutes |
| Phase 2 — Database foundation | 2026-12-19 | 07:33 PST | 07:36 PST | about 3 minutes |
| Phase 3 — Separate entity seeders | 2026-12-19 | 07:42 PST | 07:43 PST | about 1 minute |
| Phase 4 — AllocationService | 2026-12-19 | 08:39 PST | 08:41 PST | about 2 minutes |
| Phase 5 — Arrange, Act, Assert test comments | 2026-12-19 | 08:52 PST | 08:53 PST | less than 1 minute |
| Phase 6 — AllocationRunService | 2026-12-19 | 09:34 PST | 09:36 PST | about 2 minutes |
| Phase 7 — Auth and admin middleware | 2026-12-19 | 09:40 PST | 09:42 PST | about 2 minutes |
| Phase 8 — AllocationRunPolicy for later frontend use | 2026-12-19 | 09:45 PST | 09:46 PST | less than 1 minute |
| Phase 9 — Simplify immutability migration | 2026-12-19 | 09:51 PST | 09:53 PST | about 2 minutes |
| Phase 10 — Payment webhook intake | 2026-12-19 | 10:29 PST | 10:31 PST | about 2 minutes |
| Phase 11 — Contribution payment processing | 2026-12-19 | 10:46 PST | 10:48 PST | about 2 minutes |
| Phase 12 — Fan contributions endpoint | 2026-12-19 | 10:59 PST | 11:00 PST | about 2 minutes |
| Phase 13 — Login and role-based dashboard | 2026-12-20 | 01:16 PST | 01:30 PST | about 14 minutes |
| Phase 14 — Remove frontend tests | 2026-12-20 | 01:39 PST | 01:40 PST | about 1 minute |
| Phase 15 — Admin allocations page controls | 2026-12-20 | 02:01 PST | 02:04 PST | about 3 minutes |
| Phase 16 — Allocation run toasts and processing state | 2026-12-20 | 02:08 PST | 02:11 PST | about 3 minutes |
| Phase 17 — Allocation history line details | 2026-12-20 | 02:11 PST | 02:13 PST | about 2 minutes |
| Phase 18 — Allocation lines order and pagination | 2026-12-20 | 02:14 PST | 02:16 PST | about 2 minutes |
| Phase 19 — Four-record pagination for contribution tables | 2026-12-20 | 02:18 PST | 02:20 PST | about 2 minutes |
| Phase 20 — webhook:simulate Artisan command | 2026-12-20 | 02:43 PST | 02:44 PST | about 1 minute |
| Phase 21 — Pest tests for webhook:simulate | 2026-12-20 | 03:05 PST | 03:07 PST | about 2 minutes |
| Phase 22 — Business flow documentation | 2026-12-20 | 03:17 PST | 03:17 PST | less than 1 minute |
| Phase 23 — Global branding and UI styling | 2026-12-20 | 03:40 PST | 03:43 PST | about 3 minutes |
| Phase 24 — Header, sidebar, and form UI improvements | 2026-12-20 | 03:48 PST | 03:51 PST | about 3 minutes |
| Phase 25 — Allocation history cards | 2026-12-20 | 03:56 PST | 03:58 PST | about 2 minutes |
| Phase 26 — ChevronDown dropdown icon | 2026-12-20 | 04:04 PST | 04:05 PST | about 1 minute |
| Phase 27 — Responsive hamburger dashboard | 2026-12-20 | 04:11 PST | 04:14 PST | about 3 minutes |
| Phase 28 — Allocation confirm flow and Sonner toasts | 2026-12-20 | 04:40 PST | 04:43 PST | about 3 minutes |
| Phase 29 — Three-second toast dismissal | 2026-12-20 | 05:02 PST | 05:05 PST | about 3 minutes |
| Phase 30 — Allocation confirmation alert | 2026-12-20 | 05:08 PST | 05:10 PST | about 2 minutes |

Phase 0 duration comes from the earlier session timestamps. Later phase start times are the conversation timestamps. End times are the local clock after the phase work and documentation updates. Durations are rounded to the nearest minute.
