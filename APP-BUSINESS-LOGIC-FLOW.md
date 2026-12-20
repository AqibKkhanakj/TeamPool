# TeamPool — Business Flow

This file explains the application business flow and overall hierarchy for developers.

TeamPool collects fan contributions for a team pool, records payment events from a fake payment provider, and lets an admin allocate paid funds to weighted athletes after the pool period closes.

## Project architecture

- Laravel 13
- Vue.js
- Inertia
- MySQL
- Pest
- Five business services
- Seven business tables
- Asynchronous payment processing

### Business services

1. `PaymentWebhookService`
2. `ContributionService`
3. `AllocationService`
4. `AllocationRunService`
5. `FanContributionService`

### Business tables

1. `users`
2. `pools`
3. `pool_members`
4. `contributions`
5. `payment_events`
6. `allocation_runs`
7. `allocation_lines`

### Overall hierarchy

```text
TeamPool
├── Authentication and seed data
│   ├── Login and role-based access
│   └── Users, pools, weighted members, sample contributions
├── Payment intake
│   ├── POST /webhooks/payments
│   ├── PaymentWebhookService
│   ├── payment_events
│   └── ProcessPaymentEventJob on the database queue
├── Background payment processing
│   ├── Queue worker
│   ├── ProcessPaymentEventJob
│   └── ContributionService
│       └── contributions status updates
├── Allocation
│   ├── Admin Allocations page
│   ├── AllocationRunService
│   ├── AllocationService
│   └── allocation_runs and allocation_lines
└── Fan contributions
    ├── My Contributions page
    ├── GET /my-contributions
    └── FanContributionService
```

## 1. Authentication and initial data

- Admin and fans log in through role-based authentication at `/login`.
- After login, `/dashboard` sends an admin to Allocations and a fan to My Contributions.
- The admin sidebar shows Allocations and Contributions. The fan sidebar shows My Contributions.
- Seeders create users, pools, weighted pool members, and sample contributions.
- Demo seed data creates 1 admin, 2 fans, 1 closed pool named `Team Pool`, 3 athletes with weights `1`, `1`, and `2`, and 6 contributions.
- Contributions have `pending`, `paid`, or `refunded` statuses.
- Payment events, allocation runs, and allocation lines are not seeded.

## 2. Webhook processing — PaymentWebhookService

- Receives payment webhook requests from the fake payment provider at `POST /webhooks/payments`.
- Local testing can send a signed request with `php artisan webhook:simulate`.
- The webhook route is rate limited and does not require a user login.
- `VerifyWebhookSignature` checks the `X-Signature` HMAC-SHA256 digest of the raw body, using `WEBHOOK_SECRET`.
- `PaymentWebhookRequest` validates the payload: event `id`, `type`, `created`, `data.contribution_id`, and `data.amount_cents`.
- Supported event types are `payment.succeeded` and `payment.refunded`.
- `PaymentWebhookService` ensures idempotency by `event_id`. A duplicate event returns HTTP 200 and does not insert another row or dispatch another job.
- A new event is inserted into `payment_events` with status `pending`.
- The service then dispatches `ProcessPaymentEventJob` to the database queue.

## 3. Background processing — ContributionService

- A queue worker runs `php artisan queue:work` and executes `ProcessPaymentEventJob`.
- The job calls `ContributionService`.
- The service finds the existing contribution by public ID, such as `c_456`.
- A matching `payment.succeeded` event updates a pending contribution to `paid`.
- A matching `payment.refunded` event updates a pending or paid contribution to `refunded`.
- After a successful match, the payment event is marked `processed`.
- Duplicate processing is ignored when the event is already `processed` or `rejected`.
- Out-of-order events are handled safely: a succeeded event does not overwrite a paid or refunded contribution, and a later refund can still move a paid contribution to refunded.
- An unknown contribution or amount mismatch marks the payment event `rejected` and leaves the contribution unchanged.

## 4. Allocation calculation — AllocationService

- Receives the total paid amount in cents and member weights.
- Calculates each member's share using the largest remainder method.
- Uses integer cents only, so the allocation has no floating-point errors.
- Leftover cents go to the largest remainders. Equal remainders break ties by lowest member ID.
- If every weight is zero, each member is treated as weight `1`.
- The returned shares always sum to the original total.
- Performs no database operations.

## 5. Admin allocations — AllocationRunService

- An admin opens Allocations and selects an eligible closed pool from the dropdown.
- The page offers Create allocation run, Correct existing run, and View history.
- Run Allocation creates or corrects the selected pool run.
- `AllocationRunService` retrieves paid contributions in the pool period and the pool member weights.
- It calls `AllocationService` to calculate shares.
- It inserts the result into `allocation_runs` and `allocation_lines`.
- A pool can have only one current run. A second create is rejected.
- Corrections create a new run that supersedes the current run. Previous runs and lines stay unchanged.
- Allocation runs and lines are immutable at the application and database levels.
- Current allocation, correction, and history are available to admins. History can also show the selected pool's allocation lines.

## 6. Fan contributions — FanContributionService

- A fan selects My Contributions from the sidebar.
- The Inertia page lists only that fan's paid and refunded contributions.
- `GET /my-contributions` uses `FanContributionService` for the same fan-only paid and refunded list.
- Each row shows amount, date, status, and pool name.
- Pending contributions are omitted from the fan list.
- The service and fan routes prevent unauthorized data exposure: guests receive `401`, non-fans receive `403`, and a fan cannot read another fan's contributions.
- Admins use Contributions to see all fans' contributions, including pending rows and fan names.
