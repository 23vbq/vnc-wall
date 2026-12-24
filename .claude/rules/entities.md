---
paths:
  - "app/src/**/Entity/**"
  - "app/migrations/**"
---

# Entities and migrations

- Defaults never grant privileges: the default role is `Role::User`.
- Required fields go through the constructor; add setters only together with code that calls them.
- Enum lists are stored as `simple_array` with `enumType`.
- Never edit a committed migration; generate a new one with `make:migration`.
