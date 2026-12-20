# Decisions

Format: what we chose, why, rejected alternative.

## D-001 Repo name: hookrelay
- Chose: `hookrelay`, one public monorepo.
- Why: short, says what it does.
- Rejected: separate repos per service (harder to follow as one story).

## D-002 Ingest returns 202 Accepted
- Chose: `POST /api/events` returns 202; the event row is saved with `status = pending` before the response.
- Why: delivery happens later in the worker; 202 says "received, work continues".
- Rejected: 201 Created (valid, since a row is created, but it doesn't signal that delivery is still to come).

## D-003 Laravel 12 and Pest 3
- Chose: Laravel 12, Pest 3.
- Why: local PHP is 8.2.24; Laravel 13 needs 8.3+, Pest 5 needs 8.4+.
- Rejected: Laravel 13 (not installable on this PHP). PHP upgrade planned as a separate step; 8.2 security support ends Dec 2026.

## D-004 Monorepo layout
- Chose: `api/` (Laravel), `worker/` (Python), `infra/` (Docker Compose, Prometheus/Grafana).
- Why: one repo tells the whole story and one CI.
- Rejected: one repo per service.

## D-005 PostgreSQL
- Chose: PostgreSQL.
- Why: `FOR UPDATE SKIP LOCKED` for the v2 queue; `jsonb` for payloads.
- Rejected: SQLite (no row locking). MySQL 8 would also work; PostgreSQL was the choice.

## D-006 Database as queue (v2)
- Chose: workers claim rows with `FOR UPDATE SKIP LOCKED`.
- Why: no new tool until its problem shows up; one fewer moving part.
- Rejected: Redis/RabbitMQ for now. Revisit when the pain shows.

## D-007 At-least-once delivery
- Chose: at-least-once. Retry on timeouts and 5xx, not on 4xx. Schedule decided in v3.
- Why: losing an event is worse than a duplicate; duplicates are handled by idempotency in v4.
- Rejected: at-most-once (loses events).

## D-008 Tests run against real PostgreSQL
- Chose: PostgreSQL in Docker for tests.
- Why: SQLite would hide locking behavior needed in v2.
- Rejected: SQLite in-memory tests.

## D-009 Commits and branches
- Chose: Conventional Commits; `main` only until v1, then one branch per milestone merged by PR; tag per milestone.
- Why: readable history, CI on every PR.
- Rejected: free-form commit messages.

## D-010 CI on every push
- Chose: GitHub Actions runs the tests on every push and pull request, with PostgreSQL as a service.
- Why: proves the tests pass on a clean machine, catches breakage before it sits in main, and gives the v2 concurrency tests real PostgreSQL.
- Rejected: running tests only by hand (breakage goes unnoticed, and results depend on my machine).

## D-011 Registered endpoints, event targets one endpoint
- Chose: receivers are registered in an `endpoints` table; each event carries an `endpoint_id`; the worker looks up the URL.
- Why: a receiver's secret (v4) needs a home; URLs are checked once, not trusted per request; a URL change touches one row.
- Rejected: full URL in every event (unsafe and no place for a secret). Fan-out and per-type subscriptions are postponed until the need shows up.

## D-012 Mock receiver is a separate small service
- Chose: a small FastAPI app in `mock-receiver/` with `POST /hooks` (stores what it gets, answers 200) and `GET /received` (returns everything stored). Flaky behavior is added in v3.
- Why: tests need a receiver whose behavior we control and can inspect.
- Rejected: a real or public receiver (can't be made to fail on demand or inspected).

## D-013 Claim with status and timestamp, not a long lock
- Chose: the worker claims an event with a short transaction (`FOR UPDATE SKIP LOCKED`), sets `processing` and `claimed_at`, commits, then does the HTTP call. A stale `processing` event can be claimed again.
- Why: no database connection is held during the HTTP call; a crashed worker can't leave an event stuck forever.
- Rejected: holding the row lock for the whole delivery (ties up connections, long transactions).
- Accepted cost: a crash after the receiver answered but before `delivered` is saved gives a duplicate delivery (D-007; v4 handles it).

## D-014 Worker tests build their schema from Laravel's migrations
- Chose: the worker's test database gets its tables by running the Laravel migrations.
- Why: one source of truth for the schema; a column added in `api/` shows up in the worker's tests automatically.
- Rejected: copying table definitions into Python test code (drifts silently).