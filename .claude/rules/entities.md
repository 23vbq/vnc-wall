---
paths:
  - "app/src/**/Entity/**"
  - "app/migrations/**"
---

# Entities and migrations

- Defaults never grant privileges. `User::getRoles()` always includes `ROLE_USER`; only additional roles are stored.
- Required fields go through the constructor; add setters only together with code that calls them.
- Enum lists are stored as `simple_array` with `enumType`, and `nullable: true` when the list may be empty (Doctrine stores an empty list as `NULL`).
- Never edit a committed migration; generate a new one with `make:migration`.
