---
paths:
  - "app/src/**"
---

# Controllers, forms and lists

- Permissions live in voters and are checked with `#[IsGranted]`; services do not check them.
- Repositories return a `QueryBuilder`; the controller passes it to `Paginator`. Sort by a unique last column so pages stay stable.
- Forms work on a DTO, not on the entity. The DTO carries `UniqueEntity`, the database index stays as the last guard.
- Confirmations use `ConfirmationType`, permanent deletions `DeleteConfirmationType`.
- Modal routes redirect when the `Turbo-Frame` header is missing.
