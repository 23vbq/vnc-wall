---
paths:
  - "app/templates/**"
  - "app/assets/**"
---

# Frontend

- Modals, drawers and toasts come from `23vbq/top-layer-bundle`.
- `page` is the whole layout, `view` only the content. Links that change the sidebar state target `page`; links inside `view` need `data-turbo-action="advance"` to change the URL.
- After changing a template, check it in the browser, also with a full page of data: tests do not catch layout bugs.
