---
paths:
  - ".github/**"
---

# CI

- The PHPUnit job needs Tailwind built (`tailwind:build`) before the tests; pages fail with 500 without it.
- The PostgreSQL service creates `app_test` directly (Doctrine adds the `_test` suffix).
