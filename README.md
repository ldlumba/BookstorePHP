# Book Haven

Book Haven is now a React storefront backed by PHP API functions. The important application work, including authentication, book data, checkout, orders, receipts, and admin totals, is handled by PHP. The React layer provides the user interface.

## Features

- React shop interface with responsive layout
- PHP JSON API endpoints under `/api`
- Customer registration and login
- Optional member status for checkout discounts
- Book search, categories, and detail pages
- Order checkout saved to SQLite locally, MySQL on classic hosting, or Postgres on Supabase
- Per-user transaction history
- Admin dashboard with total earnings, customer count, order count, and all transactions

## Run Locally

Install PHP with the SQLite PDO extension enabled, then run the PHP API:

```powershell
php -S localhost:8000
```

In another terminal, run the React app:

```powershell
npm install
npm run dev
```

Open the Vite URL, usually:

```text
http://localhost:5173
```

The SQLite database is created automatically at `data/bookstore.sqlite` on first load.

The older PHP page files still exist for reference, but the deployment-ready frontend is the React app.

## Recommended Deployment

Use:

```text
Render Docker web service + Supabase Postgres
```

See `DEPLOY_RENDER_SUPABASE.md`.

## InfinityFree Deployment

InfinityFree is still possible for the older PHP-page deployment. For that, use MySQL instead of SQLite:

1. Create a MySQL database in the InfinityFree control panel.
2. Copy `config.example.php` to `config.php`.
3. Put your InfinityFree MySQL credentials in `config.php`.
4. Upload the project files, including `config.php`, to `htdocs`.

See `DEPLOY_INFINITYFREE.md` for the full guide.

## Demo Admin

```text
Email: admin@bookhaven.test
Password: admin123
```

Change this password before using the project outside a demo environment.
