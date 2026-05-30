# Book Haven

Book Haven is a bookstore web application with a React storefront and PHP API functions. The frontend provides the user interface, while PHP handles authentication, book data, checkout, receipts, transaction history, and admin totals.

## Live Demo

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
- SQLite for local development
- Supabase PostgreSQL for deployed persistence

## Tech Stack

- React
- Vite
- PHP
- PDO
- SQLite
- Supabase PostgreSQL
- Docker
- Render

## Project Structure

```text
api/                      PHP JSON API endpoints
includes/bootstrap.php     Shared PHP database/session/helper functions
src/                      React frontend source
docker/.htaccess          Apache routing for Render deployment
Dockerfile                Render Docker build
render.yaml               Render service blueprint
DEPLOY_RENDER_SUPABASE.md Deployment guide
```

## Usage

Open the live web app:

```text
https://bookstorephp.onrender.com
```

Basic flow:

1. Browse or search for books.
2. Open a book to view its details.
3. Register or log in.
4. Add books to the cart.
5. Enter payment and finish checkout.
6. View transaction history and receipts.

Admin users can log in to view total earnings, orders, and customer counts.

## Local Development

Requirements:

- PHP with PDO SQLite enabled
- Node.js and npm

Install dependencies:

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

Local:

```text
http://localhost:8000/api/health.php
```

Deployed:

```text
https://bookstorephp.onrender.com/api/health.php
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

Full instructions are in:

```text
DEPLOY_RENDER_SUPABASE.md
```

## Demo Admin

The app seeds a demo admin account on first database initialization:

```text
Email: admin@bookhaven.test
Password: admin123
```

Change this password before using the project outside a demo environment.

## Repository Notes

- `data/`, `node_modules/`, and `dist/` are ignored.
- Local SQLite data is not committed.
- Render builds the frontend from source during deployment.
- Supabase free projects may pause after inactivity.
