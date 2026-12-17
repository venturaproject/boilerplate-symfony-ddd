# Frontend architecture

This guide describes the React/TypeScript application as it exists today and gives a
pragmatic direction for future features. The frontend has useful separation by technical
area and feature, plus a real authentication port/adapter seam. It does **not** currently
implement Clean Architecture or Hexagonal Architecture consistently across every feature.

The backend has explicit DDD layers and dependency rules; do not assume that the frontend
inherits those boundaries automatically. This document separates observable structure from
recommended conventions.

## Current structure

The SPA is organized as a hybrid of shared technical areas and business-feature folders:

| Responsibility | Current location | What it does |
| --- | --- | --- |
| Composition root | `frontend/src/main.tsx`, `app.tsx`, `providers.tsx` | Mounts React, installs providers and builds the app router. |
| Route registry | `frontend/src/app-routes.tsx`, `lib/route-modules.ts` | Defines guest/private paths, lazy route modules, and route prefetch imports. |
| Route wrappers | `frontend/src/routes/` | Reads route state, runs React Query calls, coordinates data and chooses a screen. |
| Screens and feature UI | `frontend/src/pages/{feature}/` | Forms, tables, detail screens, and feature-specific components. |
| API services | `frontend/src/services/*-api.ts` | Makes Axios requests by feature and sometimes maps backend payloads. |
| Shared technical code | `frontend/src/lib/`, `config/`, `hooks/` | Axios, endpoint definitions, utilities, shared hooks and configuration. |
| Shared UI and app state | `frontend/src/components/`, `context/`, `layouts/` | Reusable UI, layouts and client-side React context. |

For example, `routes/users-route.tsx` uses React Router and React Query and calls
`services/users-api.ts`. That service imports Axios directly, owns endpoint calls, and
normalizes some backend response fields. This is a useful boundary between UI and HTTP,
but the route still knows about both the query library and the concrete service.

## Existing hexagonal seam: authentication

`frontend/src/lib/auth-adapter.ts` defines the `AuthAdapter` contract and the concrete
`CookieSessionAuthAdapter`. `lib/auth.ts`, the Axios interceptors and authentication UI
obtain the adapter through `getAuthAdapter()`; `setAuthAdapter()` allows a different
implementation to be supplied. The adapter owns cookie-session HTTP calls, CSRF headers,
refresh and password-reset operations.

This is a real ports-and-adapters pattern in one capability. It is not evidence that all
feature services already follow the same pattern: for example, `usersApi` and other
`*-api` modules expose concrete Axios-backed objects without application-level ports.

## Recommended direction for new features

Prefer **feature-first organization with inward dependency direction**. Put boundaries
inside the feature that owns them; avoid large global folders full of unrelated use cases
or interfaces.

```text
frontend/src/
├── app/                              # composition root and app-wide wiring
├── features/
│   └── users/
│       ├── domain/                   # pure business rules/types, only when needed
│       ├── application/              # use cases and ports
│       ├── infrastructure/           # HTTP adapters and backend DTO mapping
│       └── presentation/              # React routes, hooks, screens and components
└── shared/
    ├── ui/                           # generic UI primitives
    └── infrastructure/               # genuinely shared HTTP/config adapters
```

This is a **target convention**, not a description of the current directory tree and not
a requirement to move all existing files before adding features. A small CRUD feature can
remain simple if it has no meaningful business rules or replaceable boundary. Add a layer
when it separates a real responsibility, business decision, external dependency, or test
seam.

### Dependency direction

```text
Presentation ──> Application ──> Domain
Infrastructure ──> Application/Domain (implements ports)
App ──> wires the concrete adapters
```

- **Domain**: framework- and browser-independent business rules. Do not import React,
  Axios, React Router, TanStack Query, or Symfony API details.
- **Application**: user-visible operations and coordination through ports. It should not
  depend on React, browser APIs, query libraries, or the HTTP client.
- **Infrastructure**: implementations of ports, HTTP/JSON conversion, browser storage,
  and other external integrations. Axios and backend-specific field formats belong here.
- **Presentation**: React components, routes, forms and hooks. It may use React Query for
  server state, but should not contain domain invariants or construct transport requests.
- **App/composition root**: installs providers, registers routes and connects concrete
  adapters. Keep business logic out of this wiring.

Feature internals should not be imported by another feature through deep paths. When a
second feature genuinely needs a capability, expose a small public contract or extract a
shared abstraction with clear ownership; `shared/` should not become a general-purpose
dumping ground.

## Conceptual example: list users

Application defines the capability without prescribing Axios or an endpoint:

```ts
export interface UserRepository {
  list(filters: UserFilters): Promise<UserPage>
}

export function createListUsers(repository: UserRepository) {
  return (filters: UserFilters) => repository.list(filters)
}
```

Infrastructure adapts the Symfony API response to the application's types:

```ts
export class HttpUserRepository implements UserRepository {
  async list(filters: UserFilters): Promise<UserPage> {
    const response = await http.get('/api/admin/users', { params: filters })
    return mapUserPage(response.data)
  }
}
```

Presentation invokes the operation from a React Query hook and renders loading, error
and success states. React Query remains a presentation-side server-state tool, not the
domain model. This example illustrates a boundary; it does not mean every endpoint needs
a repository class or a use-case wrapper.

## Responsibilities of current libraries

- **TanStack Query** owns remote/server state: caching, refetching and mutation
  invalidation. Avoid duplicating the same remote data in Zustand.
- **Zustand/React context** are for client-side state shared across the UI, not a second
  cache for API responses.
- **Axios** is an HTTP implementation detail. Keep it behind services/adapters rather
  than importing it into domain/application code.
- **React Hook Form and Zod** can handle form state and input validation. A rule that is a
  business invariant must not exist only in the browser; the backend must enforce it too.
- **`components/ui/`** should remain generic. Components that know about `User`, `Order`,
  or another business feature belong with that feature.
- **`app-routes.tsx` and `route-modules.ts`** are composition/navigation concerns. Route
  code splitting and retry behavior are explained in the existing comments on
  `lazyWithRetry` and the route registry.

## Testing guidance

The frontend uses Vitest, Testing Library, TypeScript, Oxlint and Oxfmt. Prefer a test at the
smallest useful boundary:

1. Unit-test pure mapping, validation and business functions without rendering React.
   `pages/users/user-payload.ts` and its tests show this style.
2. Test an HTTP adapter's DTO mapping and error behavior independently where it has
   meaningful logic.
3. Use component tests for important user interactions and accessibility behavior, not
   as a substitute for pure unit tests.
4. Keep a small number of integration/route tests for the wiring that could realistically
   break across layers.

Run the existing checks from the project root:

```bash
make test-frontend
make tsc
make fmt-check
docker compose -f compose.dev.yml run --rm --no-deps --entrypoint pnpm frontend run lint
```

These tools validate types, formatting, lint rules and tests, but **there is no automated
import-boundary checker for frontend layers**. The target dependency rules in this guide
are conventions until an architecture linter is added.

## Evolve without a rewrite

1. Use the current feature (`users`, `products`, `orders`, ...) as a starting point, not
   as proof that every feature already follows the target structure.
2. For new work, keep the feature's UI and presentation state together, then extract a
   use case or domain rule only when there is a real business responsibility.
3. Define a port when the use case needs to be independent of HTTP, storage, or another
   variable external capability; implement the adapter at the edge.
4. If migrating an existing feature, preserve a temporary facade for old imports and
   migrate callers incrementally.
5. Add import-boundary enforcement only after the folder and public-export conventions are
   stable enough to encode without excessive exceptions.

The aim is a reusable and understandable starting point, not maximum abstraction. Each
application should tune its feature boundaries to its own domain and scale.
