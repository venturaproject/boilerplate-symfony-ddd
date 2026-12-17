# Agent instructions

## Working rules

- Follow the most specific `AGENTS.md` that applies to the files being changed;
  more local instructions supplement these repository rules.
- Keep changes within the requested scope. Avoid unrelated refactors and review
  the final diff for accidental changes.
- Read the backend or frontend guides below only when changing that area. For
  other work, consult only the relevant documentation.
- Treat the linked guides as the source of truth; do not duplicate their detailed
  conventions here.
- Keep this as a single Git repository rooted here. `backend/` and `frontend/`
  are ordinary project directories, not nested Git repositories or submodules.

Before making backend changes, read:

- `docs/ARCHITECTURE.md` for implemented backend boundaries and workflows.
- `docs/SOLID_AND_DTOS.md` for design principles and DTO conventions.

Before making frontend changes, read:

- `docs/FRONTEND_ARCHITECTURE.md` for current structure and recommended direction.

## Backend architecture rules

- Preserve the dependency direction: `Domain` <- `Application` <-
  `Infrastructure`. Infrastructure and the composition root wire concrete
  implementations.
- Keep command/query handlers and use cases in Application. HTTP controllers,
  API Platform resources, providers, and processors are transport adapters, not
  places for business logic.
- Define repository and service ports inward. Keep Doctrine, Symfony, Messenger,
  and third-party details in Infrastructure unless the architecture guide
  documents a deliberate exception.
- Keep repositories cohesive around aggregates or bounded contexts; avoid
  generic CRUD abstractions without a demonstrated need.
- Use CQRS and domain events where they clarify the model. Preserve the
  transactional outbox and its delivery/idempotency guarantees; do not bypass it
  for domain-event side effects.
- Preserve public HTTP contracts, authorization, transaction semantics, and
  domain invariants unless the task explicitly changes them.
- Add or update tests at the appropriate boundary: domain unit tests,
  application tests with fake ports, and adapter/HTTP integration tests for
  persistence and transport behavior.
- Run relevant checks in Docker. Common checks include `make test-unit`,
  `make test`, `make phpstan`, `make deptrac`, and `make cs-check`.

These are rules for incremental work, not permission to perform an unrelated
rewrite. Document and test intentional architectural exceptions.

## Frontend rules

- Follow the current structure and distinguish existing implementation from
  recommended architecture as described in `docs/FRONTEND_ARCHITECTURE.md`.
- Prefer shared primitives in `frontend/src/components/ui/`; keep
  feature-specific UI with its feature.
- Keep domain rules out of presentation components and transport details out of
  domain/application code. Do not add layers or abstractions without a real
  boundary, business rule, or testing need.
- Use Oxfmt for formatting and Oxlint for linting. Do not reintroduce Prettier
  as the project formatter without an explicit decision.
- Add or update tests for behavior changes. For UI changes, check responsive
  layouts and light/dark themes when relevant.
- Run relevant checks in Docker: `make fmt-check`, `make tsc`,
  `make test-frontend`, and the frontend Oxlint command. Run the production
  build after changes that can affect compilation or bundling.

## Dependencies and documentation

- Keep dependency manifests and lockfiles in sync. Prefer Docker for dependency
  installation, audits, and project checks.
- Rerun the relevant security audit after dependency changes:
  `composer audit` in the backend container and `pnpm audit` in the frontend
  container. Do not treat an earlier clean audit as current.
- Update the relevant documentation when an intentional architecture,
  dependency, security, or workflow change makes it stale. Documentation in
  `docs/` must be written in English.
- Report which checks passed, failed, or were not run; a build or formatting
  check does not imply tests or dependency audits passed.
