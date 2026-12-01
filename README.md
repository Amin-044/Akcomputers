# AK Computers - simple modular PHP shop

This is a **small, easy-to-read version** of the project. It uses plain PHP split into a few focused files, like the simple backend style used in EduAnalytics — but no React and no npm.

Active files:

```text
Akcomputers/
├── index.php            # tiny router: chooses the page
├── app/
│   ├── app.php          # database, helpers, build/cart functions
│   ├── handlers.php     # all POST forms + JSON endpoints
│   └── layout.php       # header, footer, flash messages
├── pages/
│   ├── shop.php         # home, parts, product
│   ├── builds.php       # builder, saved builds, share, quote
│   ├── orders.php       # cart, checkout, payment, orders
│   ├── account.php      # login, register, profile
│   └── admin.php        # admin panel
├── database.sql         # schema + sample data in one file
├── assets/
│   ├── style.css        # ALL styles (public + admin)
│   ├── app.js           # ALL JavaScript (menu, builder, toasts)
│   └── images/          # category photos
└── README.md
```

The old multi-file version is kept in `_legacy/` only as a backup. It is **not used** by the site.

---

## Setup

1. Start WAMP/Apache and MySQL.
2. Open <http://localhost/phpmyadmin> and import **`database.sql`**.
3. Open <http://localhost/Akcomputers/index.php>.

Database settings are at the very top of `app/app.php`:

```php
$dsn = 'mysql:host=localhost;dbname=pc_shop;charset=utf8mb4';
$dbUser = 'root';
$dbPass = '';
```

---

## Login

| Role | Email | Password |
|---|---|---|
| Admin | `admin@pcshop.com` | `Admin@123` |
| Customer | `amit@example.com` | `Customer@123` |

---

## What works

- Parts catalogue with search, brand and price filters
- 8-step PC builder with live total and wattage
- Save, edit, duplicate, delete, quote and share builds
- Cart, checkout (COD or demo online payment), orders and invoices
- Admin dashboard, categories, components, orders, users and pre-built PCs
- CSV order export

Every page is a query string, for example:

```text
index.php                         home
index.php?p=products              parts
index.php?p=builder               PC builder
index.php?p=cart                  cart
index.php?p=admin&tab=dashboard   admin
```

JSON endpoints live in `app/handlers.php`:

```text
index.php?ajax=parts
index.php?ajax=check
index.php?ajax=save
index.php?ajax=cart
```

---

