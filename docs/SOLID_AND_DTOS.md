# SOLID and DTOs in the backend

This guide uses real classes from `backend/` to explain the project's DDD, Clean
Architecture, and Hexagonal Architecture conventions. It distinguishes existing,
verified behavior from recommendations; a suggested design is not a guarantee until it
has been implemented and tested.

## Layers and dependency direction

```text
Infrastructure  ->  Application  ->  Domain
```

- **Domain** contains business entities, value objects, events, and repository contracts.
- **Application** contains use cases, commands, queries, response DTOs, and ports for
  external services.
- **Infrastructure** contains HTTP, API Platform, Doctrine, Messenger, storage, and
  concrete port implementations.

[Deptrac](../backend/deptrac.yaml) enforces these boundaries. Run it in Docker:

```bash
docker compose -f compose.dev.yml exec -T backend \
  vendor/bin/deptrac analyse --config-file=deptrac.yaml --no-progress --report-uncovered
```

Deptrac classifies `Domain`, `Application`, `Infrastructure`, the explicitly accepted
Doctrine collection types in the domain, and framework/third-party adapters. `Domain`
must not depend on Symfony, PSR, or Doctrine ORM; `Application` must not depend on the
framework either. Messenger wiring belongs in `config/services.php`.

## SOLID

### S — Single Responsibility Principle

A class should have one well-defined responsibility. A handler coordinates a use case,
the entity enforces business rules, the repository persists, and the DTO carries output
data. HTTP adapters serialize the response.

`backend/src/Application/Product/Command/AdjustStockHandler.php` illustrates the
separation: the handler validates the adjustment, loads the product, invokes a domain
operation, persists it, and returns a response DTO. It contains no SQL, HTTP `Request`,
`JsonResponse`, or Doctrine details.

**Implemented:** the handler rejects `delta = 0` before reaching the aggregate, and
`AdjustStockHandlerTest` covers that behavior.

The name `reserveStock()` should reflect the actual business semantics. A reservation
for an order, a sale that decreases stock, and releasing a reservation may be distinct
operations. Use names such as `decreaseStockForSale()` when they better express intent,
or model the reservation lifecycle explicitly.

**Concurrency status:** the current handler uses `findById()`, so this guide does not
claim that stock adjustments are protected against lost updates.

**Recommendation:** for concurrent stock changes, use the repository's existing
`findByIdForUpdate()` within a transaction, or add optimistic versioning. The guarantee
exists only when the use case runs transactionally and actually uses the lock/version;
verify it with an integration or concurrency test. A method declaration alone is not
proof.

### O — Open/Closed Principle

New behavior can be added through implementations of a contract without changing its
consumers. For example, `DomainEventPublisherInterface` is an application-owned port
implemented by `OutboxPublisher`, which currently records events in `outbox_events`.

Kafka or RabbitMQ should not directly replace the outbox when atomic persistence between
the domain change and event record is required. A broker can be a destination for an
outbox-delivery process that reads persisted events, publishes them, and records or
retries delivery.

**Recommendation:** document and test that aggregate writes and outbox records share a
transaction, and make broker consumers idempotent. A fake publisher is appropriate in
tests that do not need to verify delivery guarantees.

### L — Liskov Substitution Principle

An implementation must be usable in place of its contract without changing behavior
expected by consumers. `Application/Shared/Mail/MailerInterface.php` defines the mail
port; `Infrastructure/Mail/SymfonyMailer.php` implements it with Symfony Mailer. An SES,
Mailgun, or test implementation can replace it while honoring the same contract.

### I — Interface Segregation Principle

Contracts should be small and focused on their consumers. For example,
`FileStorageInterface` exposes only `store()` and `delete()`. Image use cases do not
depend on listing, public URL, or local-disk APIs that they do not need.

### D — Dependency Inversion Principle

Use cases depend on application-owned abstractions, not Doctrine, Symfony, or concrete
providers. `GlobalSearchHandler` depends on `GlobalSearchReadModelInterface`; the
infrastructure implementation `DoctrineGlobalSearchReadModel` uses Doctrine. This
allows Doctrine to be replaced by Elasticsearch, an API, or a test implementation
without changing the handler.

## DTOs: usage patterns

A DTO transports data; it should not contain business rules or persistence details.
This project uses three useful categories.

### 1. HTTP input DTO: mutable and owned by Infrastructure

Symfony-deserialized JSON input DTOs live in `Infrastructure/Http/Input`. Their
mutability is intentional because the framework populates their properties. The
controller maps the DTO into an Application command and adds route identifiers, which
must not be controlled by the request body.

HTTP validation remains in Infrastructure, for example in
`backend/config/validator/auth_command.yaml`; Application does not import Symfony
Validator.

### 2. Application command or query: immutable

Commands express use-case intent and should not be mutable after creation. Immutable
messages avoid hidden changes between controller, middleware, and handler, make tests
explicit, and can be queued without later mutation.

### 3. Response DTO: immutable and does not expose an entity

The API returns a projection prepared for its consumer, not a domain aggregate or
Doctrine entity. `Application/Product/DTO/ProductResponse.php` extracts only permitted
output fields. This avoids coupling the API to internal getters, Doctrine associations,
sensitive fields, or incidental entity changes.

The typical flow is:

```text
HTTP JSON
  -> Infrastructure input DTO (mutable)
  -> Application Command/Query (readonly)
  -> Handler
  -> Domain entity and Domain/Application ports
  -> Response DTO (readonly)
  -> HTTP JSON
```

For example:

```text
PATCH /api/products/42/stock-adjustments
  -> AdjustStockInput { delta: -2, reason: "order-reservation" }
  -> AdjustStockCommand { id: 42, delta: -2, reason: "order-reservation" }
  -> AdjustStockHandler
  -> Product::reserveStock(2, "order-reservation")
  -> ProductResponse
```

## Practical rules

- HTTP input DTOs stay in Infrastructure.
- Application commands, queries, and response DTOs do not depend on HTTP, Doctrine, or
  API Platform.
- Domain entities contain behavior and rules, not JSON or SQL formats.
- External dependencies are accessed through inward-facing ports and outward-facing
  adapters.

## Forbidden dependencies: concrete examples

**Domain must not depend on Infrastructure:**

```php
// ❌ src/Domain/Product/Entity/Product.php
use App\Infrastructure\Persistence\Doctrine\DoctrineProductRepository;
```

An entity must not know how it is persisted. A use case accesses data through an
appropriate contract, such as `ProductRepositoryInterface`.

**Application must not depend on a concrete adapter:**

```php
// ❌
public function __construct(DoctrineProductRepository $products) {}

// ✅
public function __construct(ProductRepositoryInterface $products) {}
```

**HTTP controllers must not query Doctrine directly.** The current convention is
Controller → Query Bus → Handler → read port → adapter; `GlobalSearchHandler` and
`DoctrineGlobalSearchReadModel` are the reference implementation. A Query Bus is not a
Clean Architecture requirement: a controller may invoke a use case directly if it
still depends on an Application abstraction rather than Infrastructure details.

## Guarantees each port should declare

An interface alone is not enough; its contract should state observable behavior.

| Port | Guarantees to declare and test |
| --- | --- |
| Write repository | Error for a missing resource; whether `save()` flushes; transaction boundaries; pessimistic or optimistic locking for concurrent aggregate changes. |
| Read port | Ordering, pagination, supported filters, expected consistency, and whether it returns projections or aggregates. |
| Event publisher | Idempotency, atomic persistence with the domain change, and safe retries. The outbox is implemented; atomicity and retries must still be documented and tested explicitly. |
| File storage | Behavior for missing files, `store()` atomicity, cleanup after errors, and whether names are idempotent. |
| Mailer | Whether sending is synchronous or queued, retry policy, and behavior on provider failure. |

**Implemented:** `DomainEventPublisherInterface::publish()` is implemented by
`OutboxPublisher`, which records events in `outbox_events`.

**Recommendation:** define and test the transaction boundary, consumer idempotency, and
delivery retries before claiming reliable end-to-end delivery.
