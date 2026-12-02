# OrderFlow — Project Report

Backend Project 13 (global Portfolio ID 70, Category "Backend 13"). Built in
a cloud sandbox with no device shell access (file staging/commit to the
portfolio folder only) and **no outbound network access to Packagist, Docker
Hub, or any package registry** (confirmed via a direct `curl` test — see
"Environment" below). This report states plainly what was and was not
actually executed; nothing below should be read as "tests passed" unless
this document says a real run produced that result.

## Environment

| Tool | Available in sandbox? |
|---|---|
| PHP 8.3.6 (CLI, with `pdo_mysql`, `pdo_sqlite`, `redis` extensions) | Yes |
| Composer 2.8.12 | Yes (binary only — `composer install` cannot resolve/download any package: Packagist is behind the sandbox's network allowlist, confirmed `403 Forbidden`) |
| Symfony CLI | No |
| MySQL server/client | No (`mysql`/`mysqld` not installed) |
| Redis server (`redis-server` 7.0.15) + `redis-cli` + PHP `redis` extension | Yes — real server started and used |
| Docker Engine 29.9.3 / Compose v5.7.1 | Binaries present, but **no daemon running** (`/var/run/docker.sock` does not exist) — `docker compose config` works (pure YAML resolution, no daemon needed); `docker compose up`/build/run do not |

Because the project targets PHP 8.4/Symfony 7.1/MySQL 8 and none of
Composer, a Symfony runtime, or a MySQL server could actually be obtained or
started, **the application itself has never been booted** — no HTTP request
has ever been served by it, and no controller/Doctrine/Messenger code has
executed inside a real Symfony kernel. What follows is exactly what *was*
verified, and how.

## What was implemented

All items from the spec's feature list (sections 3.A–3.I) are present in
the source tree:

- **Auth & permissions**: registration (first user in a new organization
  becomes Administrator), JWT login (`lexik/jwt-authentication-bundle`),
  4 roles, role hierarchy, 4 Security voters enforcing both role checks and
  organization-scoping (`OrganizationVoter`, `ProductVoter`,
  `InventoryVoter`, `OrderVoter`).
- **Product catalog**: products, SKU/barcode-bearing variants, categories
  (self-referencing, parent/child), JSON variant attributes, price +
  percentage discount, search/filter/pagination (`ProductRepository`).
- **Inventory management**: per-warehouse stock (`InventoryItem`),
  reservations, adjustments, transfers between warehouses
  (`StockTransferService`, atomic — both legs happen or neither does),
  low-stock reporting, an append-only `StockMovement` ledger for every
  change, and negative inventory is rejected both in application code
  (`InventoryMathService`) and by a database `CHECK` constraint.
- **Order management**: multi-line orders, subtotal/tax/shipping/discount/
  total calculation (`PricingService`), a table-driven state machine
  (`pending → confirmed → processing → shipped → delivered`, plus
  `cancelled` from any non-terminal state) that rejects invalid transitions,
  full status history, and partial fulfillment tracking per line item.
- **Payments**: `Payment`/`Refund` entities, pending/successful/failed/
  refunded/partially-refunded statuses, a unique `idempotency_key` column
  that is the real duplicate-prevention mechanism, and a
  `SimulatedPaymentAdapter` — **no real payment gateway is contacted
  anywhere in this codebase.**
- **Fulfillment & shipping**: shipments (full or partial), tracking
  references, shipment events/history, a shipment state machine mirroring
  the order one.
- **Background processing**: 3 Messenger message/handler pairs
  (order-confirmed notification, expired-reservation release, generic
  notification dispatch), routed over a Redis transport, each wrapped in
  `IdempotencyService::once()` so broker redelivery can't double-process.
  Symfony Messenger's built-in retry policy (`max_retries: 5`, exponential
  backoff) handles "retry failed jobs safely."
- **Business reporting**: order-status summary, best-selling products,
  low-stock report, and a CSV export endpoint (`CsvExportService`).
- **Security & reliability**: centralized exception handling
  (`ExceptionSubscriber` maps every `DomainException` to structured JSON
  with an HTTP status + machine-readable code instead of leaking stack
  traces), a Doctrine `postUpdate` audit-log listener on `Order`, a login
  rate limiter (`symfony/rate-limiter`), request validation via DTOs +
  custom constraints, and every multi-step write wrapped in
  `$em->wrapInTransaction()`.

106 PHP source files (`src/`) + migration + fixtures, all confirmed to
parse with `php -l` (see `sample_output/php_lint_full_run.txt` — 124/124
project PHP files, source and tests, pass with "No syntax errors detected").

## What was actually run, and the real results

### 1. Framework-free Unit tests — real pass/fail, not a parse check

`tests/Unit/` contains 7 test classes covering every piece of pure business
logic that has no Doctrine/Symfony runtime dependency:
`PricingServiceTest`, `OrderStateMachineTest`, `ShipmentStateMachineTest`,
`InventoryMathServiceTest`, `PaymentMathServiceTest`, `IdGeneratorTest`,
`CsvExportServiceTest`, `IdempotencyServiceTest`.

Since `phpunit/phpunit` could not be downloaded (no Packagist access), these
were executed for real with a small (~90-line) custom runner
(`/home/claude/verify/run_unit_tests.php`, not part of the delivered
project) that provides a minimal `PHPUnit\Framework\TestCase`-compatible
shim supporting exactly the assertions this suite uses
(`assertSame`, `assertTrue/False`, `expectException`,
`assertEqualsWithDelta`, `assertArrayHasKey`, `assertStringStartsWith`,
`assertNotEmpty`), plus tiny stand-ins for two other undownloadable
packages the entities/tests touch: `doctrine/collections`'s
`ArrayCollection` (used in entity constructors) and
`symfony/cache`'s `ArrayAdapter` + the PSR-6 interfaces (used by
`IdempotencyServiceTest`). **The test files themselves are the real,
unmodified project test files** — only the test *runner* and these two
small dependency shims are sandbox-only scaffolding.

**Result: 49/49 passed.** (`sample_output/unit_test_run.txt`)

Two real bugs were found and fixed while getting this to a clean run:

1. `CsvExportServiceTest` originally asserted the CSV used `\r\n` line
   endings; a direct check showed `CsvExportService` (via PHP's
   `fputcsv()`) actually produces `\n`. Fixed the test's expectation, not
   the service — `\n` is correct, the test's assumption was wrong.
2. The SQLite schema-integrity script's step 8 (transaction rollback)
   originally updated the *original* `WH-EAST` inventory row, but that row
   had already been removed in step 7 by a cascading delete
   (`organizations → warehouses → inventory_items`), so the "invalid"
   update matched zero rows, raised no error, and the transaction committed
   instead of rolling back — a false pass masked as a failure. Fixed by
   creating a fresh warehouse/inventory row inside the transaction under
   test so the `CHECK` violation is actually exercised.

### 2. SQLite-backed schema integrity check — a real database, real SQL

MySQL 8 itself is unavailable, so `/home/claude/verify/sqlite_schema_check.php`
(not part of the delivered project) created a **real SQLite database file**
with a direct translation of `migrations/Version20261201000000.php`'s core
tables and constraints (same `UNIQUE`, `CHECK`, and `FOREIGN KEY ... ON
DELETE CASCADE` clauses MySQL would enforce) and ran real
`INSERT`/`UPDATE`/`DELETE` statements against it.

**Result: 8/8 checks passed** (`sample_output/sqlite_schema_check.txt`):
negative `quantity_on_hand` rejected, `reserved > on_hand` rejected, a
valid update still succeeds, duplicate SKU rejected, duplicate
(variant, warehouse) inventory row rejected, duplicate payment
`idempotency_key` rejected, `ON DELETE CASCADE` actually removes a
dependent warehouse when its organization is deleted, and a multi-statement
transaction that hits a `CHECK` violation partway through rolls back fully
(no orphaned warehouse left behind).

This demonstrates the *constraints* are correctly specified and do what
they're supposed to — it does not prove MySQL 8 specifically will behave
identically (SQLite's `CHECK`/FK semantics are close to but not byte-for-byte
MySQL's), and it does not exercise InnoDB locking, MySQL's JSON column type,
or the real Doctrine ORM mapping layer at all.

### 3. Redis — a real server, real round trip

A real `redis-server 7.0.15` instance was started locally and exercised
with PHP's actual `redis` extension (the same one `config/packages/
framework.yaml`'s cache pool and `IdempotencyService` are built against):
`PING` → `PONG`, `SETEX` a key with the same 86400s TTL
`IdempotencyService` uses, confirmed `EXISTS`/`GET` round-trip correctly.
This is the real extension talking to a real (if ephemeral, local) Redis
server — not a mock.

### 4. `docker compose config` — real YAML resolution, no daemon

`docker compose config` (which only parses/resolves the Compose file — it
needs no running daemon) was run against the actual `docker-compose.yml`
and resolved cleanly with no errors
(`sample_output/docker_compose_config_resolved.yml`). The Docker *daemon*
itself was not available (`/var/run/docker.sock` missing), so
`docker compose up`, the `Dockerfile` build, and the `app`/`worker`/`mysql`/
`redis` containers actually starting and talking to each other have never
been run.

## What was NOT run / remains unverified

- **The Symfony application has never been booted.** No HTTP request has
  been served by any controller; `App\Kernel` has never been instantiated
  by a real Symfony runtime.
- **Doctrine ORM has never executed against a real database.** Entity
  mapping (attributes), migrations, and all repository queries are
  unexecuted — the SQLite check above verifies the *constraint design*
  translated by hand, not the ORM layer.
- **All 30 written `tests/Integration/*Test.php` cases** (`AuthControllerTest`,
  `OrderControllerTest`, `PaymentControllerTest`, `InventoryControllerTest`,
  `MessengerHandlerTest`) are real Symfony `WebTestCase`/`KernelTestCase`
  tests against the actual controller/service surface, but have never been
  executed — they require the full Composer dependency tree and a
  migrated test database. See `tests/Integration/README.md`.
- **Messenger + Redis transport integration** (a message actually being
  published to and consumed from a Redis stream by a real worker process)
  is unverified — only the idempotency *logic* (`IdempotencyService`) was
  exercised directly, and only against the in-memory `ArrayAdapter` shim,
  not a real Messenger consumer loop.
- **JWT issuance/validation** (the `lexik/jwt-authentication-bundle` flow,
  including generating the RSA keypair under `config/jwt/`) has not been
  exercised — no keypair is included in this delivery; generate one with
  `php bin/console lexik:jwt:generate-keypair` after `composer install`.
- **Docker image build and container startup** are unverified (no Docker
  daemon in this sandbox).
- **MySQL-specific behavior** (JSON column type, InnoDB locking under
  concurrent `PESSIMISTIC_WRITE` reads in `InventoryItemRepository::
  findOneForUpdate()`, `serverVersion=8.0` dialect quirks) is entirely
  unverified.

## Delivery

- Project folder: `Backend_Projects/14_OrderFlow_PHP_Symfony/`
- ZIP backup: `Backend_Projects/14_OrderFlow_PHP_Symfony.zip`
  (excludes `vendor/`, `.phpunit.cache/`, `var/`, `.env` — none of which
  exist in this delivery since `composer install` was never run)
- Tracker: one row added to `Software_Engineering_Portfolio_Tracker.xlsx`,
  Project ID 70, Category "Backend 13" (see note below on two missing
  prior rows found while doing this).

### Tracker anomaly found (not fixed, out of scope for this request)

While determining the next Project ID, the live
`Software_Engineering_Portfolio_Tracker.xlsx` was found to be missing **two
rows that should already exist**: Project ID 68 (MediaVault, "Backend 11")
and Project ID 69 (FleetOps, "Backend 12") — the sheet's last row jumps
directly from ID 67 (InvoiceOps) to this session's new row. A separate file,
`Software_Engineering_Portfolio_Tracker_UPDATED_FleetOps.xlsx`, already
sitting in the portfolio folder, has the FleetOps row but still lacks
MediaVault. This was **not fixed as part of this request** (only one new
row for OrderFlow was asked for, and the instructions say not to touch
unrelated rows) — the user should reconcile those two missing rows and
decide whether `..._UPDATED_FleetOps.xlsx` is still needed once that's
done.
