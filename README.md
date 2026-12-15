# vnc-wall

> 🚧 **Work in progress** — no working version yet; structure and assumptions may change.

A web application for viewing many screens at once — e.g. TVs and monitors across a company — on a single display, in a configurable grid.

## Planned features

- **Screen sources** — configure VNC connections.
- **Views** — tile grids with automatic sizing or a fixed number of rows and columns.
- **Kiosk mode** — full-screen wall view without login (token-based access).
- **Secure preview** — the application connects to sources itself and serves only images; the browser never accesses VNC endpoints directly.
- **REST API** — integration with other systems (managing sources and views, fetching previews).

## Planned stack

- PHP / Symfony, API Platform, Doctrine + MySQL 8
- Redis — frame and status exchange between the app and the worker
- Capture worker (Python) — VNC connections and preview generation
- Stimulus (Symfony UX), Docker Compose

## Status

Architecture design and proof of concept.
