# AI Log

This file records TeamPool development phases, the main AI prompts, the development plan, implemented changes, actual mistakes, corrections, and verified test results.

History rules:

- Append a new section for each later phase.
- Do not delete or rewrite earlier phase records.
- Record only work that actually happened.
- Record only verified test results.
- Do not invent mistakes, corrections, or outcomes.

## Development plan

1. Initialize the review documentation and agent rules required for process review.
2. Keep `README.md`, `AGENTS.md`, `.cursor/rules/`, `AI-LOG.md`, and `NOTES.md` updated after later phases.
3. Implement TeamPool business features only when a later request specifies them.
4. Re-run and record tests after behavior changes.

## Phase 0 — Earlier documentation attempt

- **Date:** 2026-12-19
- **Started:** 05:28 PST
- **Ended:** 05:29 PST
- **Source:** Cursor agent transcript for this project path

### Main AI prompt

> Initialize the following documentation files in the TeamPool project root:
>
> - **README.md:** Project overview, technology stack, setup instructions, demo credentials, usage and testing commands.
> - **AI-LOG.md:** Record development phases, main AI prompts, implemented changes, actual mistakes, corrections and test results.
> - **NOTES.md:** Record implemented/skipped features, technical decisions, security checklist, assumptions, limitations, future improvements and actual time spent.
>
> Update the existing **AGENTS.md** and create an always-applied rule in `.cursor/rules/teampool.mdc`.
>
> Preserve existing Laravel Boost instructions and append TeamPool-specific rules requiring:
>
> - Review and update all three documentation files after every relevant development phase.
> - Document only actual implementations, decisions and verified test results.
> - Never fabricate mistakes, corrections or time spent.
> - Complete only the requested phase.
> - Never automatically commit or push changes.
>
> For now, initialize documentation and agent rules only. Do not implement any business logic.

### What that session recorded

The earlier session recorded that it created `README.md`, `AI-LOG.md`, `NOTES.md`, updated `AGENTS.md`, and created `.cursor/rules/teampool.mdc`. It also recorded that the workspace at that time was a Laravel Vue starter kit with teams, Fortify, and Laravel Boost instructions.

### Later observation

At 05:37 PST on 2026-12-19, the current workspace was the Laravel blank Vue starter kit. `README.md`, `AGENTS.md`, `AI-LOG.md`, `NOTES.md`, and `.cursor/rules/` were not present. This log keeps the earlier prompt so the review history is not lost.

### Mistakes

The earlier session described a teams-enabled starter kit and existing Boost files. Those files and features were not present in the workspace inspected at 05:37 PST.

### Corrections

Phase 1 recreated the required review files from the current blank starter kit and recorded the missing earlier files.

### Test results

The earlier session recorded that application tests were not run.

## Phase 1 — Review documentation and agent rules

- **Date:** 2026-12-19
- **Started:** 05:37 PST
- **Ended:** 05:39 PST
- **Duration:** about 2 minutes
- **Scope:** Create the required review files and keep a running history. No business logic.

### Main AI prompt

> the following files must be included for reviewing your development process and AI usage:
> File	                Required content
> README.md	Project setup, installation, migrations, seeding and testing instructions.
> AGENTS.md	Instructions and development rules given to the AI agent, if used.
> .cursor/rules/	Cursor-specific instructions, if used.
> AI-LOG.md	Main AI prompts, development plan, agent mistakes and what you corrected yourself.
> NOTES.md	Implemented/skipped features, technical decisions, security checklist, future improvements and rough time spent.
> These file must be manage with the pessage of time so that all recorded history we should have.

### Implemented changes

- Created `README.md` with setup, installation, migrations, seeding, and testing instructions based on the current starter kit.
- Created `AGENTS.md` with agent instructions for scope, documentation history, accuracy, verification, and git.
- Created always-applied Cursor rule `.cursor/rules/teampool.mdc`.
- Created `AI-LOG.md` and recorded Phase 0 and Phase 1.
- Created `NOTES.md` with current implementation status, decisions, security notes, future improvements, and time tracking.
- Updated `.gitignore` so `AGENTS.md` and `.cursor/rules/` can be included in review.

No application code, migrations, seeders, routes, or frontend pages were changed.

### Facts verified during this phase

- The project is the Laravel blank Vue starter kit on Laravel 13.48.0.
- Installed PHP is 8.4.16.
- The only application page route is `/`.
- There is no login, registration, or teams implementation in the current code.
- Starter migrations have already been run.
- `DatabaseSeeder` creates `Test User` / `test@example.com`.
- `UserFactory` hashes the password `password`.
- `php artisan test --compact` passed: 2 tests, 2 assertions.
- The workspace is not a Git repository.

### Mistakes

- The first file searches were too broad and returned `node_modules` results.
- A Tinker query that would have printed seeded user emails was blocked and was not needed for the documentation.

### Corrections

- Rechecked the project root and application directories directly.
- Documented the demo account from `DatabaseSeeder` and `UserFactory` instead of querying user records.

### Test results

Command:

```bash
php artisan test --compact
```

Result: passed. 2 tests, 2 assertions, 245 ms.

## Phase 2 — Database foundation

- **Date:** 2026-12-19
- **Started:** 07:33 PST
- **Ended:** 07:36 PST
- **Duration:** about 3 minutes
- **Scope:** Migrations, models, enums, factories, and seeders. No authentication screens, payment processing, or allocation workflows.

### Main AI prompt

> Now start with database foundation. Migrations, Models, Enums, Factories and Seeders.
>
> The prompt specified seven business tables: `users` with a new `role` column, `pools`, `pool_members`, `contributions`, `payment_events`, `allocation_runs`, and `allocation_lines`. It also specified enums, factory coverage, and seed data for one admin, two fans, one pool, three athletes, and six contributions. Payment events, allocation runs, and allocation lines were not to be seeded.

### Implemented changes

- Added enums `UserRole`, `ContributionStatus`, `PaymentEventType`, and `PaymentEventStatus`.
- Added a migration for `users.role` with default `admin`.
- Created migrations, models, and factories for pools, pool members, contributions, payment events, allocation runs, and allocation lines.
- Updated `User` with the role cast and contribution/allocation relationships.
- Replaced the starter seeder with one admin, two fans, `Team Pool`, three athletes, and six contributions.
- Updated `README.md` for MySQL setup, the new migrations, and the seeded demo accounts.
- Resolved leftover README merge-conflict markers that were still present at the start of this phase.

No routes, controllers, Vue pages, payment webhook handlers, or allocation calculation logic were added.

### Facts verified during this phase

- `.env` and `.env.example` use MySQL database `team_pool`.
- `php artisan migrate:fresh --seed --force` completed successfully on MySQL.
- Seeded counts: 3 users, 1 pool, 3 members, 6 contributions, 0 payment events, 0 allocation runs, 0 allocation lines.
- Paid contribution total is `10000` cents.
- Athlete weights are `1,1,2`.
- Contribution public IDs are `c_001` through `c_005` and `c_456`.
- Contribution timestamps fall inside the seeded pool period.

### Mistakes

- `php artisan make:enum` created the enum classes in `app/` instead of `app/Enums`.
- `PoolFactory` used `fake()->words(2, true)`, which PHPStan rejected.
- The first `pools` migration used two required `TIMESTAMP` columns. MySQL rejected `period_end` with `Invalid default value`.
- `README.md` still contained merge-conflict markers from an earlier Git merge.

### Corrections

- Moved the enums to `App\Enums`.
- Changed the pool factory name to `fake()->company().' Pool'`.
- Stored `period_start` and `period_end` as `DATETIME` columns so MySQL can create the table.
- Replaced `README.md` with the current setup, migration, seeding, and testing instructions.

### Test results

Command:

```bash
vendor/bin/phpstan analyse --memory-limit=1G
```

Result: passed. 0 errors.

Command:

```bash
php artisan test --compact
```

Result: passed. 2 tests, 2 assertions, 264 ms.

Command:

```bash
vendor/bin/pint --dirty --format agent
```

Result: passed.

## Phase 3 — Separate entity seeders

- **Date:** 2026-12-19
- **Started:** 07:42 PST
- **Ended:** 07:43 PST
- **Duration:** about 1 minute
- **Scope:** Split seed logic into entity seeder classes and call them from `DatabaseSeeder`.

### Main AI prompt

> For TeamPool, you need to separate each entity seeder a saperrate seeder class with its own seed logic and call them from DatabaseSeeder

### Implemented changes

- Created `UserSeeder`, `PoolSeeder`, `PoolMemberSeeder`, and `ContributionSeeder`.
- Moved the existing seed records and contribution timestamp logic into those classes.
- Updated `DatabaseSeeder` to call the entity seeders in dependency order.
- Updated `README.md` to describe the seeder classes.

Payment events, allocation runs, and allocation lines still have no seed records, so no seeders were added for those entities.

### Facts verified during this phase

- `php artisan migrate:fresh --seed --force` ran `UserSeeder`, `PoolSeeder`, `PoolMemberSeeder`, and `ContributionSeeder`.
- Seeded counts remained 3 users, 1 pool, 3 members, 6 contributions, 0 payment events, 0 allocation runs, and 0 allocation lines.
- Paid contribution total remained `10000` cents.
- Athlete weights remained `1,1,2`.
- Contribution public IDs remained `c_001` through `c_005` and `c_456`.

### Mistakes

None recorded for this phase.

### Corrections

None recorded for this phase.

### Test results

Command:

```bash
vendor/bin/phpstan analyse --memory-limit=1G
```

Result: passed. 0 errors.

Command:

```bash
php artisan test --compact
```

Result: passed. 2 tests, 2 assertions, 366 ms.

Command:

```bash
vendor/bin/pint --dirty --format agent
```

Result: passed.

## Phase 4 — AllocationService

- **Date:** 2026-12-19
- **Started:** 08:39 PST
- **Ended:** 08:41 PST
- **Duration:** about 2 minutes
- **Scope:** Implement `AllocationService`, `AllocationMemberData`, and unit tests only. Other planned services were out of scope.

### Main AI prompt

> now in the next phase we will have different services in the project. Our planned project services are:
>
> AllocationService: Calculate weighted money distribution.
>
> PaymentWebhookService: Receive verified webhooks, prevent duplicates and dispatch jobs.
>
> PaymentEventService: Process payment events and update contribution statuses.
>
> AllocationRunService: Retrieve paid contributions and member weights, call AllocationService and save immutable allocation records.
>
> FanContributionService: Retrieve only the authenticated fan's own contributions with safe data exposure.
>
> For now, you just only have to implement AllocationService only.
>
> The prompt required `app/Services/Allocation/AllocationService.php`, `app/DTOs/Allocation/AllocationMemberData.php`, and `tests/Unit/AllocationServiceTest.php`, with integer largest-remainder allocation and the listed validation and overflow rules.

### Implemented changes

- Created readonly DTO `AllocationMemberData` with integer `id` and `weight`, defaulting missing or null weights to `0`.
- Created pure `AllocationService::allocate()` with no database access, Eloquent models, or Laravel facades.
- Added Pest unit tests for the required allocation cases.
- Updated `README.md` with the allocation test command and seeded example result.

`PaymentWebhookService`, `PaymentEventService`, `AllocationRunService`, and `FanContributionService` were not implemented.

### Facts verified during this phase

- `10000` cents with weights `1`, `1`, and `2` allocates `[1 => 2500, 2 => 2500, 3 => 5000]`.
- Reordered members still return results sorted by member ID.
- All-zero weights distribute equally, with remainder cents going to the lowest member IDs.

### Mistakes

- The first all-zero-weight implementation changed the total weight to the member count but left each member weight at `0`. The equal-distribution test failed and leftover cents were assigned past the member list.

### Corrections

- When every weight is zero, each member is now given weight `1` before the largest-remainder calculation.

### Test results

Command:

```bash
vendor/bin/phpstan analyse --memory-limit=1G
```

Result: passed. 0 errors.

Command:

```bash
php artisan test --compact tests/Unit/AllocationServiceTest.php
```

Result: passed. 14 tests, 21 assertions, 20 ms.

Command:

```bash
php artisan test --compact
```

Result: passed. 16 tests, 23 assertions, 261 ms.

Command:

```bash
vendor/bin/pint --dirty --format agent
```

Result: passed.

## Phase 5 — Arrange, Act, Assert test comments

- **Date:** 2026-12-19
- **Started:** 08:52 PST
- **Ended:** 08:53 PST
- **Duration:** less than 1 minute
- **Scope:** Add Arrange, Act, and Assert comments to existing tests. No allocation or business-logic changes.

### Main AI prompt

> add just for reference and good practise add Arrange, Act, Assert comments where used in test so that developer gets well understand test parts

### Implemented changes

- Added Arrange, Act, and Assert comments to `tests/Unit/AllocationServiceTest.php`, `tests/Feature/ExampleTest.php`, and `tests/Unit/ExampleTest.php`.
- Rewrote exception tests so Act captures the allocating closure and Assert checks the thrown exception.
- Documented the Arrange, Act, Assert convention in `AGENTS.md`, `.cursor/rules/teampool.mdc`, and `README.md`.

### Facts verified during this phase

- The Pest suite still covers the same 16 tests after the comment-only restructuring.

### Mistakes

None recorded for this phase.

### Corrections

None recorded for this phase.

### Test results

Command:

```bash
php artisan test --compact
```

Result: passed. 16 tests, 23 assertions, 404 ms.

Command:

```bash
vendor/bin/pint --dirty --format agent
```

Result: passed.

PHPStan was not run. This phase changed tests, comments, and documentation only.

## Later phases

Add a new section for each later development phase. Include the prompt, implemented changes, actual mistakes, corrections, and verified test results. Leave earlier sections unchanged.




