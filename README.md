# Boilerplate Symfony DDD

A reference boilerplate for building admin/back-office applications with a Symfony 8.1
(PHP 8.4) DDD/CQRS backend and a React 19 + TypeScript frontend. Meant to be cloned and
adapted, not installed as a library — read [ARCHITECTURE.md](docs/ARCHITECTURE.md) before
adding a new bounded context.

## Stack

| Layer      | Tech                                                                 |
|------------|-----------------------------------------------------------------------|
| Backend    | Symfony 8.1, PHP 8.4, Doctrine ORM, API Platform 4, PostgreSQL 16     |
| Auth       | JWT (LexikJWTAuthenticationBundle) in httpOnly cookies + double-submit CSRF |
| Async      | Transactional outbox + Symfony Messenger, consumed by Supervisor-managed workers |
| Email      | Symfony Mailer, Mailpit for local dev                                |
| Frontend   | React 19, TypeScript, Vite, TanStack Query, shadcn/ui, Tailwind      |
| Tests      | PHPUnit + `dama/doctrine-test-bundle` (backend), Vitest (frontend)    |
| Infra      | Docker Compose, nginx (reverse proxy + static SPA serving in prod)   |

## Getting started

Requires Docker and `make`.

```bash
git clone <this-repo>
cd boilerplate-symfony-ddd
make up          # builds + starts postgres, backend, worker, mailpit, frontend, nginx
```

In development, the backend entrypoint installs Composer dependencies, generates a local
JWT keypair, applies migrations, and seeds the initial data. Once `make ps` shows
everything healthy:

| URL                          | What                                              |
|-------------------------------|----------------------------------------------------|
| http://localhost:8084         | The app (nginx: frontend + `/api` proxy)          |
| http://localhost:8084/api/v1/docs | API Platform's OpenAPI docs for the external `/api/v1` API |
| http://localhost:8025         | Mailpit — inspect emails sent by the app          |
| `admin@admin.com` / `admin123` | Seeded admin login                               |

Common commands (see `make help` for the full list):

```bash
make logs            # tail all services
make test            # isolated backend suite (Docker + ephemeral PostgreSQL)
make test-unit       # backend unit tests (no Docker or PostgreSQL required)
make test-frontend   # frontend Vitest suite
make phpstan         # static analysis (level 10)
make deptrac         # architecture dependency boundaries
make cs-check         # PHP-CS-Fixer, dry-run
make tsc              # frontend type check
make console CMD="debug:router"   # any Symfony console command
make shell-backend    # shell into the backend container
```

## Testing

The backend has two intentionally separate test workflows:

```bash
make test-unit        # unit tests: local PHP only, no Docker or PostgreSQL
make test             # complete suite: Docker, PostgreSQL, migrations, PHPUnit
```

`make test` uses `compose.test.yml` and starts an isolated PostgreSQL 16 container with
the `boilerplate_ddd_test` database. It generates a temporary JWT keypair under `/tmp`,
runs all migrations and PHPUnit, then removes the test containers, network, and volumes
when the command finishes. It never connects to the development database or uses local
JWT keys.

This keeps unit tests fast and portable while functional and integration tests exercise
the real PostgreSQL and HTTP/security stack. Docker and `make` are the only requirements
for the full suite.

## Architecture at a glance

The backend uses DDD and CQRS with three dependency directions:

- `Domain` owns aggregates, value objects, business rules, and write repository ports.
- `Application` owns commands, queries, DTOs, read-model ports, and ports for external
  capabilities such as storage, mail, buses, and transactions.
- `Infrastructure` implements Doctrine persistence, read models, filesystem storage,
  HTTP, security, Messenger, and mail adapters.

Write handlers use domain repositories to load and save aggregates. Query handlers use
Application read-model ports (`ProductReadModelInterface`, `CustomerReadModelInterface`,
`OrderReadModelInterface`, and `AuditLogReadModelInterface`) for listing, exporting,
statistics, and detail views. This prevents pagination and UI-shaped DTOs from becoming
part of the Domain repository contracts.

Media uploads go through `Application/Shared/Storage/FileStorageInterface`; the local
filesystem implementation is `Infrastructure/Storage/LocalFileStorage`. Replacing local
storage with object storage therefore does not require changing a use case.

For the complete layout and conventions, see [ARCHITECTURE.md](docs/ARCHITECTURE.md).
For the current React frontend structure and the recommended direction for new features,
see [frontend architecture](docs/FRONTEND_ARCHITECTURE.md).

## Production

`compose.yml` (as opposed to `compose.dev.yml`) is the production compose file: it
builds a real frontend production build served statically by nginx (no Vite dev
server), and expects real secrets (`APP_SECRET`, `JWT_SECRET`, `MAILER_DSN`, ...) to be
supplied via environment, not the committed dev defaults in `backend/.env`. It also
requires `JWT_PRIVATE_KEY_PATH` and `JWT_PUBLIC_KEY_PATH`, which are mounted into the
backend and worker as Docker secrets rather than copied into their images. Run
the Doctrine migrations and `messenger:setup-transports` as a single deployment job
before starting or scaling application services; seed data remains an explicit
`app:seed` operation.
Application containers never run migrations, seed data, or queue setup during startup.

## Transactional outbox

Domain events are written as JSON payloads to `outbox_events` during Doctrine lifecycle
completion, using the same database transaction as the aggregate write. The outbox worker is the
only process that dispatches those events, so email, notification and audit subscribers never run
during a Doctrine flush. It claims ready rows with PostgreSQL `FOR UPDATE SKIP LOCKED`; leases
expire after five minutes and failures are retried with exponential backoff. Rows are retained
after processing for traceability. The envelope captures actor, email and client IP, which is
restored for audit handlers in the worker process.

## Two APIs

- **`/api/*`** — the internal API the React admin frontend talks to. JWT in httpOnly
  cookies, CSRF-protected (see `CsrfProtectionListener`), authorization by role.
- **`/api/v1/*`** — a separate external API (API Platform) for third-party/machine
  clients, authenticated with OAuth2-style client-credentials tokens (not the same JWTs
  as the frontend) and authorized by scope. Manage clients from the frontend's
  Usuarios → Clientes API externa tab, or `POST /api/admin/api-clients`.

### Product search with HTTP QUERY

API Platform 5 exposes an additional, safe and idempotent endpoint for structured product
searches: `QUERY /api/v1/products/search`. It requires the same `products:read` client
scope as `GET /api/v1/products`; the existing `GET /api/v1/products` remains the preferred
endpoint for simple, URL-cacheable filters.

```bash
curl -X QUERY http://localhost:8084/api/v1/products/search \
  -H 'Authorization: Bearer <access-token>' \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  --data '{
    "search": "keyboard",
    "stockLevel": "low_stock",
    "priceMin": 1000,
    "priceMax": 20000,
    "page": 1,
    "itemsPerPage": 20
  }'
```

Accepted criteria are `search`, `stockLevel` (`in_stock`, `low_stock`, `out_of_stock`),
`stockStatus` (`in_stock`, `out_of_stock`), `createdFrom`, `createdTo`, `priceMin`,
`priceMax`, `page`, and `itemsPerPage` (maximum 100). Invalid criteria return the API
Platform 5 validation response with HTTP 422.

## Where to go next

- [ARCHITECTURE.md](docs/ARCHITECTURE.md) — the DDD/CQRS layout, how a request flows through
  the layers, and how to add a new bounded context.
- [ARQUITECTURA_SOLID_Y_DTOS.md](docs/ARQUITECTURA_SOLID_Y_DTOS.md) — practical SOLID,
  DTO, port, and dependency-boundary guidance for this codebase.
- [FRONTEND_ARCHITECTURE.md](docs/FRONTEND_ARCHITECTURE.md) — current React structure,
  existing adapter boundaries, and guidance for future features.
- `.github/workflows/ci.yml` — what's checked on every push (tests, static analysis,
  lint, and that the production Docker images actually build).
