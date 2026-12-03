# time-tracker-backend

Symfony 8.2 API for Time Tracker.

```bash
docker compose up --build
```

API: http://localhost:8080. This port has no application page. The React app is http://localhost:5173 (`npm run dev` in `time-tracker-frontend`). Local superadmin from Compose: `admin@example.com` / `adminadmin`.

Copy `.env.example` if you run PHP on the host. Tests: `php bin/phpunit` with MariaDB on `127.0.0.1:3306`.
