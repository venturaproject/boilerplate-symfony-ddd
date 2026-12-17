# Documentation

This directory is the project's knowledge base. Its guides describe the implementation
that exists today and distinguish it from recommendations that have not yet been adopted.
Use the source code and tests as the final reference if a guide becomes stale.

## Guides

- [Backend architecture](ARCHITECTURE.md): DDD/CQRS layers, dependency direction,
  transactional outbox, ports and adapters, and adding bounded contexts.
- [SOLID and DTOs](SOLID_AND_DTOS.md): practical design guidance with
  codebase examples and explicit implemented/recommended distinctions.
- [Frontend architecture](FRONTEND_ARCHITECTURE.md): current React structure, the
  existing authentication adapter, and a pragmatic target for new features.

## Keeping the knowledge base useful

1. Read the relevant guide before changing a boundary or adding a feature.
2. Prefer updating the guide alongside a change that alters architectural behavior.
3. Do not document a recommendation as a guarantee until it is implemented and tested.
4. Avoid adding layers or abstractions that do not protect a real business rule,
   dependency boundary, test seam, or likely change point.

The [project README](../README.md) remains the entry point for setup and operations.

## Engineering checks

Run checks from the project root, preferably in Docker:

```bash
make fmt-check
make tsc
make test-frontend
docker compose -f compose.dev.yml run --rm --no-deps --entrypoint pnpm frontend run lint
docker compose -f compose.dev.yml run --rm --no-deps --entrypoint composer backend audit
docker compose -f compose.dev.yml run --rm --no-deps --entrypoint pnpm frontend audit
```

Oxfmt is the frontend formatter. Use `make fmt` to apply formatting and `make fmt-check`
to verify it without changing files. Dependency audits should be rerun after dependency
updates; resolve advisories or document a specific, justified exception rather than
assuming that a previous clean audit still applies.

When reporting validation, distinguish checks that passed from checks that were not run
or failed. A successful build or formatter check does not imply that tests or dependency
audits passed.
