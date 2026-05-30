# Deploy Book Haven on Render + Supabase

This is the recommended deployment path for the React + PHP version:

- React UI is built by Vite.
- PHP API functions run in Apache/PHP inside Docker.
- Supabase provides persistent Postgres storage.
- Render hosts the Docker web service.

## 1. Create Supabase Project

1. Create a Supabase project.
2. Go to **Project Settings > Database**.
3. Copy the Postgres connection string.
4. Use the pooled/transaction connection string if Supabase recommends it for serverless-style hosts.
5. Make sure the connection string starts with either:

```text
postgresql://
```

or:

```text
postgres://
```

The app will create its own tables on first request.

## 2. Push This Project to GitHub

Render deploys most easily from GitHub.

Do not commit `config.php`, `data/`, `node_modules/`, or local database files.

## 3. Create Render Web Service

1. Open Render.
2. Click **New > Web Service**.
3. Connect the GitHub repository.
4. Choose **Docker** as the runtime.
5. Select the free instance type for demo use.
6. Add environment variables:

```text
DATABASE_URL=your_supabase_postgres_connection_string
CORS_ALLOWED_ORIGIN=
```

Leave `CORS_ALLOWED_ORIGIN` blank when React and PHP are served by the same Render app.

## 4. Deploy

Render will:

1. Install React dependencies.
2. Build the React app.
3. Install PHP Postgres/MySQL extensions.
4. Serve React from `/`.
5. Serve PHP API routes from `/api`.

Useful check URL:

```text
https://your-app.onrender.com/api/health.php
```

Expected response:

```json
{"ok":true,"status":"healthy"}
```

## 5. First Login

The app seeds a demo admin user on first database initialization:

```text
admin@bookhaven.test
admin123
```

For a real demo, change this in Supabase after first deploy.

## Free Tier Notes

Render free web services sleep after inactivity and may take about a minute to wake.

Supabase free projects can pause after inactivity. If the app suddenly cannot connect, open Supabase and resume the project.

This stack is good for a demo project, not production.
