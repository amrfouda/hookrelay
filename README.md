# hookrelay

Webhook delivery platform. A Laravel API takes events from a sender. In later milestones, Python workers deliver them to receivers with retries, idempotency and observability.

Status: v1 done. See `ROADMAP.md` for the plan and `DECISIONS.md` for the choices and why.

## v1: Event ingest

**Problem:** a sender posts an event for hookrelay to deliver later. If the API says "accepted" and then loses the event, the receiver never hears about it and nobody knows.

**Design choice:** `POST /api/events` validates the body, saves the event as `pending` in PostgreSQL, and only then answers `202 Accepted`. 202 means "received, delivery comes later" (D-002).

**Failure handled:** a missing `type` or `payload` returns 422 and saves nothing, instead of a 500 from the database's NOT NULL rule.

**How tested:** Pest feature tests run against real PostgreSQL, in a separate test database. GitHub Actions runs them on every push, on a clean machine.

## Run the tests locally

Needs PHP 8.2 with `pdo_pgsql`, Composer, and PostgreSQL with user `hookrelay`, password `hookrelay` and a database named `hookrelay_test`.

    cd api
    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan test