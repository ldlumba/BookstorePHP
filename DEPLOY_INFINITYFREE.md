# Deploy Book Haven on InfinityFree

This project is ready for InfinityFree using PHP and MySQL. Locally it can still run with SQLite if `config.php` is missing.

## 1. Create the InfinityFree Site

1. Sign in to InfinityFree.
2. Create a hosting account.
3. Open the account control panel.
4. Go to **MySQL Databases**.
5. Create a database, for example `bookhaven`.
6. Copy the MySQL details:
   - MySQL Host Name
   - MySQL Database Name
   - MySQL Username
   - MySQL Password

## 2. Create `config.php`

On your computer, copy:

```text
config.example.php
```

Rename the copy to:

```text
config.php
```

Edit `config.php` with the credentials from InfinityFree:

```php
<?php
declare(strict_types=1);

return [
    'database' => [
        'driver' => 'mysql',
        'host' => 'sqlXXX.infinityfree.com',
        'database' => 'if0_XXXXXXXX_bookhaven',
        'username' => 'if0_XXXXXXXX',
        'password' => 'your_mysql_password',
        'charset' => 'utf8mb4',
    ],
];
```

Keep `config.php` private. It is ignored by git because it contains your database password.

## 3. Upload Files

Using InfinityFree File Manager or FTP, upload the project files into:

```text
htdocs
```

Upload these files/folders:

```text
admin.php
book.php
cart.php
checkout.php
config.php
earnings.html
history.php
includes/
index.php
login.php
logout.php
print_receipt.php
receipt.php
register.php
shop.html
shop.php
styles.css
theme.js
```

Do not upload the local `data/` SQLite database folder. InfinityFree will use MySQL.

## 4. First Visit

Open your InfinityFree website URL. The app will automatically create the MySQL tables and seed:

- the book catalog
- the demo admin account

Demo admin:

```text
admin@bookhaven.test
admin123
```

Change the admin password after deployment by registering a new admin manually in the database or editing the seeded admin row in phpMyAdmin.

## 5. Verify Persistence

1. Register a customer.
2. Add books to cart.
3. Finish a transaction.
4. Log in as admin.
5. Check total earnings.
6. Refresh/reopen the site.

The records should stay because they are stored in InfinityFree MySQL.

## Troubleshooting

If you see a database connection error:

- Check that `config.php` was uploaded to `htdocs`.
- Check that the host, database name, username, and password match InfinityFree exactly.
- Make sure the database exists in the InfinityFree control panel.
- Open phpMyAdmin from InfinityFree and confirm tables were created.

If tables were partly created and you need to reset the demo:

1. Open phpMyAdmin.
2. Drop these tables:
   - `order_items`
   - `orders`
   - `books`
   - `users`
3. Visit the site again.
