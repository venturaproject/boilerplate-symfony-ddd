# Documentation

This directory is the project's knowledge base. Its guides describe the implementation
that exists today and distinguish it from recommendations that have not yet been adopted.
Use the source code and tests as the final reference if a guide becomes stale.

## Guides

- [Backend architecture](ARCHITECTURE.md): DDD/CQRS layers, dependency direction,
  transactional outbox, ports and adapters, and adding bounded contexts.
- [SOLID and DTOs](ARQUITECTURA_SOLID_Y_DTOS.md): practical design guidance with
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
