---
paths:
  - ".github/**"
---

# CI

- The PHPUnit job needs importmap packages installed (`importmap:install`) and Tailwind built (`tailwind:build`) before the tests; pages fail with 500 without them.
- The PostgreSQL service creates `app_test` directly (Doctrine adds the `_test` suffix).
