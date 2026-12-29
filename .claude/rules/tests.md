---
paths:
  - "app/tests/**"
---

# Tests

- Given / when / then: three sections separated by blank lines, no comments. `expectException()` and `expectNotToPerformAssertions()` go in the given section.
- Layout mirrors `src`: `tests/{Unit,Integration,Functional}/<Module>/…`.
- Test data comes from Foundry factories in `tests/Factory`, with states such as `disabled()` and `withRoles()`. No shared step traits; private helpers only for a sequence repeated within one class.
- Check persisted state by calling `clear()` on the entity manager and reading through the repository.
- Assert external contracts with literals (`'ROLE_ADMIN'`), everything else with enum values (`Role::Admin->value`).
- Values that must not exist use names that never will, e.g. `ROLE_NONEXISTENT`.
- No data providers (they need PHPDoc): one test per case, with a helper taking named arguments.
- Cache pools are reset between requests in tests; clear the `cache.rate_limiter` pool in `setUp()` instead of using an array adapter.
- Requests to modal routes need the `HTTP_TURBO_FRAME` server parameter, also in `submitForm()`.
