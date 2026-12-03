---
name: time-tracker-backend
description: Symfony 8.2 API conventions for the Time Tracker backend. Use when editing time-tracker-backend, Doctrine entities, API Platform resources, auth, reports, billing, offline sync, or Docker.
---

# Time Tracker backend

Work only in `time-tracker-backend`. Do not change `time-tracker-frontend`.

## Stack

Symfony 8.2, PHP >= 8.4, Doctrine ORM, MariaDB, API Platform 5, Lexik JWT, FrankenPHP. Install packages with Composer and Flex recipes. Schema changes go through `doctrine:migrations:diff` and `doctrine:migrations:migrate`.

## Rules

- Every catalog and time record belongs to the authenticated user. Filter queries by that user. A missing foreign record owned by someone else is 422, not a leak of the other user's data.
- Identifiers are UUID. Time entries accept a client-supplied id on create and on `POST /api/sync/time-entries`.
- New users get `accessLevel=full`. Do not enforce basic/standard yet. `FeatureVoter` is the hook for later `FEATURE_*` checks. Only `ROLE_SUPER_ADMIN` creates users.
- Secrets stay in `.env.local` or the process environment. Do not commit `.env.local` or `config/jwt/*.pem`.
- Money is calculated on the server. Free hours are per client, per calendar month in the user timezone, billable entries only, and do not roll over.
- One running timer per user. A second start returns 409. Sync applies a row only when its `updatedAt` is newer than the server; otherwise the row is `conflict` and the batch responds 409 with the server entry. Equal payloads are `unchanged`. Deletes are soft.
- Run `php bin/phpunit` against MariaDB before finishing an API change.

Read [reference.md](reference.md) for the domain model and routes.
