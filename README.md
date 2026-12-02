# OrderFlow

Order processing, inventory management and fulfillment API for an online
retail business, built with PHP 8.4 and Symfony 7.1.

## Stack

- PHP 8.4, Symfony 7.1 (micro-kernel style, attribute routing)
- MySQL 8 via Doctrine ORM 3 + Doctrine Migrations
- Redis (cache, rate limiting, Messenger transport)
- Symfony Messenger for asynchronous background processing
- LexikJWTAuthenticationBundle for JWT auth, Symfony Security voters for RBAC
- NelmioApiDocBundle for OpenAPI/Swagger UI (a hand-written `openapi.yaml`
  is also included at the project root)
- PHPUnit 11 for tests
- Docker Compose (app, worker, MySQL, Redis)

## Architecture

```
src/
  Entity/         Doctrine entities (18): Organization, User, Category,
                  Product, ProductVariant, Warehouse, InventoryItem,
                  StockMovement, StockReservation, StockTransfer, Order,
                  OrderItem, OrderStatusHistory, Payment, Refund, Shipment,
                  ShipmentItem, ShipmentEvent, AuditLog
  Repository/     One Doctrine repository per entity, custom queries live here
  Enum/           UserRole, OrderStatus, PaymentStatus, ShipmentStatus,
                  StockMovementType - each enum owns its own valid-transition
                  table where relevant (OrderStatus, ShipmentStatus)
  Service/        Business logic, split deliberately into:
                    - pure, framework-free logic (PricingService,
                      OrderStateMachine, ShipmentStateMachine,
                      InventoryMathService, PaymentMathService, IdGenerator,
                      CsvExportService) - no EntityManager, no I/O, directly
                      unit-testable
                    - orchestration services (OrderService, InventoryService,
                      StockReservationService, StockTransferService,
                      PaymentService, RefundService, ShipmentService,
                      ReportingService, AuditLogService, NotificationService,
                      IdempotencyService) that wire the pure logic together
                      with persistence and DB transactions
    PaymentAdapter/ PaymentAdapterInterface + SimulatedPaymentAdapter - no
                    real payment gateway is contacted anywhere
  Controller/Api/ One controller per resource (Auth, Product, Category,
                  Warehouse, Inventory, Order, Payment, Shipment, Report)
  Security/       RBAC voters (ProductVoter, InventoryVoter, OrderVoter,
                  OrganizationVoter) - organization scoping + role checks
                  live here, not scattered through controllers
  Message/        Async messages dispatched over Messenger
  MessageHandler/ Handlers, each wrapped in IdempotencyService::once() so a
                  redelivered message is never processed twice
  EventSubscriber/ExceptionSubscriber (centralized error -> JSON mapping),
                  AuditLogSubscriber (Doctrine postUpdate listener on Order)
  Validator/      Custom constraints: PositiveQuantity, ValidSku
  Dto/Request/    Request DTOs validated via symfony/validator
  Exception/      DomainException hierarchy, each carrying an HTTP status
                  and a machine-readable error code
  DataFixtures/   AppFixtures - realistic seed data (see below)
migrations/       Version20261201000000 - full initial schema
tests/Unit/       Framework-free tests against the pure logic classes
tests/Integration/ Symfony WebTestCase tests against the full HTTP surface
openapi.yaml      Hand-written OpenAPI 3 spec (also served at /api/docs via
                  NelmioApiDocBundle once the app is actually running)
```

### Key design decisions

- **Inventory math lives in one place.** `InventoryMathService` is the only
  code that mutates `InventoryItem::quantityOnHand`/`quantityReserved`, and
  every method enforces the "available quantity never goes negative"
  invariant before touching state. The same invariant is additionally
  enforced at the database layer via a `CHECK` constraint on
  `inventory_items` (see migration), as a last line of defense against any
  future code path that bypasses the service layer.
- **Order/shipment state machines are table-driven.** `OrderStatus` and
  `ShipmentStatus` each own an `allowedTransitions()` method; the services
  (`OrderStateMachine`, `ShipmentStateMachine`) just enforce it, so the
  transition rules have one source of truth instead of being duplicated in
  `if` chains across controllers.
- **Payments can't double-process.** `payments.idempotency_key` is a unique
  database column, which is what actually prevents a duplicate charge under
  concurrent requests - the application-level check in
  `PaymentMathService::assertNotDuplicate()` is a fast-path, not the only
  guard.
- **Background jobs are idempotent.** Every Messenger handler wraps its
  work in `IdempotencyService::once()`, backed by the Redis cache pool, so
  an at-least-once redelivery from the broker never double-sends an email
  or double-releases a stock reservation.
- **No real payment gateway, ever.** `SimulatedPaymentAdapter` is the only
  shipped implementation of `PaymentAdapterInterface`. It never makes a
  network call; `PAYMENT_SIMULATED_FAILURE_RATE` exists purely so
  failure-handling code paths can be exercised deterministically.

## Running it

```bash
cp .env.example .env            # edit DATABASE_URL / secrets as needed
docker compose up -d --build
docker compose exec app php bin/console doctrine:migrations:migrate -n
docker compose exec app php bin/console doctrine:fixtures:load -n
```

The API is then reachable at `http://localhost:8080/api`, with interactive
docs at `http://localhost:8080/api/docs`.

Seeded users (see `src/DataFixtures/AppFixtures.php`), all with password
`ChangeMe123!`:

| Email                         | Role                |
|--------------------------------|---------------------|
| admin@acme-retail.test          | Administrator       |
| inventory@acme-retail.test      | Inventory Manager   |
| sales@acme-retail.test          | Sales Manager       |
| viewer@acme-retail.test         | Viewer              |

## Tests

```bash
composer install
vendor/bin/phpunit tests/Unit          # framework-free, fast
vendor/bin/phpunit tests/Integration   # needs a real/test DB + full framework boot
```

See `PROJECT_REPORT.md` for exactly what has and has not actually been
executed in the environment this project was built in.
