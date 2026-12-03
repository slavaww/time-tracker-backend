# Domain and API

## Records

- `User`: email, password, roles (`ROLE_USER`, `ROLE_SUPER_ADMIN`), `accessLevel` (`basic|standard|full`), timezone.
- `PaymentProfile`: several per user (label, legal name, tax id, address, bank, IBAN, SWIFT, payment details, default flag).
- `Client`: name, hourly rate, currency, free hours per month, billing requisites, optional payment profile, archived.
- `Project` belongs to a client. `Task` belongs to a project. `Tag` is optional and many-to-many on a task.
- `TimeEntry`: optional client, project, and task; description; `startedAt`; `endedAt` null while running; billable; `updatedAt`; `deletedAt`.

## Routes

- `GET /api/health` public.
- `POST /api/login` `{email, password}` → `{token, refresh_token}`.
- `POST /api/token/refresh` `{refresh_token}` → new pair.
- `GET /api/me`.
- `GET|POST /api/admin/users` superadmin only. Created users are `full`.
- API Platform CRUD under `/api/clients`, `/api/projects`, `/api/tasks`, `/api/tags`, `/api/payment_profiles`, `/api/time_entries`. JSON-LD and JSON. PATCH is `application/merge-patch+json`. Relations are IRIs.
- `POST /api/timer/start`, `POST /api/timer/stop`, `GET /api/timer/current`.
- `POST /api/sync/time-entries` `{entries: [{id, clientId, projectId, taskId, description, startedAt, endedAt, billable, updatedAt, deletedAt}]}`.
- `GET /api/reports?from&to` or `?period=day|week|month&date`, plus `groupBy=client|project|task` and optional `clientId`.

`app:ensure-superadmin` creates the superadmin from `SUPERADMIN_EMAIL` and `SUPERADMIN_PASSWORD` when that email does not exist.

Local API: `docker compose up` then http://localhost:8080. Default superadmin in Compose: `admin@example.com` / `adminadmin`.
