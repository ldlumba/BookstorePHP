# Book Haven

Book Haven is a bookstore web application with a React storefront and PHP API functions. The frontend handles the user interface, while PHP handles the main application logic: authentication, book data, checkout, receipts, transaction history, and admin totals.

Live demo:

```text
https://bookstorephp.onrender.com
```

Render free-tier apps may take a moment to wake after inactivity.

## Features

- Responsive React bookstore interface
- PHP JSON API endpoints under `/api`
- Customer registration and login
- Member checkout discount support
- Book catalog, search, categories, and detail pages
- Cart and checkout flow
- Receipt view with print support
- Per-user transaction history
- Admin dashboard for earnings, orders, and customers
- Database support for SQLite, MySQL, and PostgreSQL

## Tech Stack

- Frontend: React, Vite, CSS
- Backend: PHP, PDO
- Local database: SQLite
- Deployment database: Supabase PostgreSQL
- Deployment target: Render Docker web service
- Alternative legacy hosting: InfinityFree with MySQL

## Project Structure

```text
api/                     PHP JSON API endpoints
includes/bootstrap.php    Shared PHP database/session/helper functions
src/                     React frontend source
docker/.htaccess         Apache routing for Render deployment
Dockerfile               Render Docker build
render.yaml              Render service blueprint
DEPLOY_RENDER_SUPABASE.md Deployment guide for Render + Supabase
DEPLOY_INFINITYFREE.md   Legacy PHP/MySQL deployment guide
```

The older PHP page files such as `shop.php`, `login.php`, and `admin.php` remain in the project for legacy PHP-page hosting. The recommended deployment uses the React app and `/api` PHP endpoints.

## Local Development

Requirements:

- PHP with PDO SQLite enabled
- Node.js and npm

Install frontend dependencies:

```bash
npm install
```

Start the PHP API server:

```bash
php -S localhost:8000
```

In another terminal, start the React dev server:

```bash
npm run dev
```

Open:

```text
http://localhost:5173
```

The local SQLite database is created automatically at:

```text
data/bookstore.sqlite
```

## Build

Create a production frontend build:

```bash
npm run build
```

The build output is generated in `dist/`. This folder is ignored by git because Render builds it during deployment.

## API Health Check

When the PHP server is running, verify the API:

```text
http://localhost:8000/api/health.php
```

Expected response:

```json
{"ok":true,"status":"healthy"}
```

## Deployment

Recommended deployment:

```text
Render Docker web service + Supabase PostgreSQL
```

Use Supabase's **Transaction pooler** connection string as the Render `DATABASE_URL`.

Required Render environment variable:

```text
DATABASE_URL=postgresql://...
```

Optional environment variable:

```text
CORS_ALLOWED_ORIGIN=
```

Leave `CORS_ALLOWED_ORIGIN` blank when React and PHP are served by the same Render app.

Full instructions are available in:

```text
DEPLOY_RENDER_SUPABASE.md
```

## Legacy InfinityFree Deployment

InfinityFree can host the older PHP-page version with MySQL. This is no longer the recommended deployment path, but it remains documented in:

```text
DEPLOY_INFINITYFREE.md
```

## Demo Admin

The app seeds a demo admin account on first database initialization:

```text
Email: admin@bookhaven.test
Password: admin123
```

Change this password before using the project outside a demo environment.

## Notes

- Do not commit `config.php`; use `config.example.php` as a template.
- Do not commit `data/`, `node_modules/`, or `dist/`.
- Render free services may sleep after inactivity.
- Supabase free projects may pause after inactivity.
