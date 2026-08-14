# Mendoza_System1 — Product Inventory Management System

IT302 Final Performance Task — **System 1**
Owner: **Mendoza**

## Project description

A PHP 8.2 CRUD web application for managing a product inventory, backed by the
`inventory_db` MySQL database. Categories are **not** stored or queried here —
they are retrieved live from the **Category Microservice (System 2)** over HTTP.

Runs at: **http://localhost**

## Features

- Dashboard summary cards (total, active, categories used, inventory value, low stock)
- List all products in a responsive table
- **Add Product opens in a modal** on the list page (native `<dialog>`, no library)
- View, edit and delete products (delete asks for confirmation)
- Search by product name
- Filter by category (list from the API) and by status
- Server-side **and** client-side validation
- Success / error flash messages, status badges, empty-data state
- Category dropdown loaded from System 2 with loading + error states

## Database fields (`inventory_db.products`)

| Field | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT | Primary key |
| `product_name` | VARCHAR(150) | Required, indexed |
| `description` | TEXT | Optional |
| `category_id` | INT UNSIGNED | Comes from System 2, indexed |
| `category_name` | VARCHAR(100) | Snapshot of the name returned by the API |
| `quantity` | INT | >= 0 |
| `unit_price` | DECIMAL(12,2) | >= 0 |
| `status` | ENUM('active','inactive') | Indexed |
| `created_at` | TIMESTAMP | Auto |
| `updated_at` | TIMESTAMP | Auto on update |

Charset `utf8mb4`. No foreign key to categories — that data lives in another
service and another database on purpose.

## API integration (the important part)

There are **two** integration paths, both HTTP, both to System 2:

**1. Browser → API (the dropdown), `public/assets/categories.js`**

```js
var API_URL = 'http://' + window.location.hostname + ':81/api/categories.php';
```

The hostname is taken from the current page, so opening the app from another
computer (`http://192.168.1.10`) still hits the right API
(`http://192.168.1.10:81`). Behaviour:

1. Show `Loading categories...`, disable the select **and** the submit button.
2. `fetch()` the API and build one `<option>` per category — **nothing is hardcoded**.
3. On the Edit page, `<select data-selected="3">` makes the JS pre-select the
   product's existing category.
4. If the API is unreachable or returns `success: false`, show a clear red error
   and **keep the submit button disabled**. There is no hardcoded fallback list.

**2. PHP → API (server-side), `src/ApiClient.php`**

A cURL client calls `http://nginx-api/api/categories.php` using the Docker
**service name**. It is used to
- build the category filter on the product list, and
- look up `category_name` when saving a product, so the stored name always comes
  from System 2 and never from a database join.

System 1 never opens a connection to `category_service_db`.

## Directory structure

```
Mendoza_System1/
├── public/                 <- nginx document root
│   ├── assets/
│   │   ├── style.css
│   │   └── categories.js   <- API dropdown loader
│   ├── index.php           <- dashboard, list, search/filter,
│   │                          Add Product modal + its POST handler
│   ├── edit.php
│   ├── view.php
│   └── delete.php
├── src/
│   ├── Database.php           <- reusable PDO wrapper (inventory_db only)
│   ├── ApiClient.php          <- reusable HTTP client for System 2
│   ├── ProductRepository.php  <- all SQL + validation
│   └── layout.php             <- header/footer/escape helpers
├── .gitignore
└── README.md
```

## Requirements

Runs only through the Docker stack in `Mendoza_DockerCodebase`. Environment
variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `API_BASE_URL`
are injected by docker compose — no credentials live in this repository.

## Repository setup

```bash
git init
git add .
git commit -m "System 1: Product Inventory CRUD"
git branch -M main
git remote add origin https://github.com/<your-username>/Mendoza_System1.git
git push -u origin main
```

Must sit beside `Mendoza_System2` and `Mendoza_DockerCodebase` (mounted as
`../Mendoza_System1`).

## Screenshots

_Add screenshots here:_
- `screenshots/dashboard.png`
- `screenshots/create-product-dropdown.png`
- `screenshots/edit-product-preselected.png`
- `screenshots/api-error-state.png`
