# E-Commerce Platform â€” Curated Collectibles E-Commerce (PHP + MySQL)

A full-stack **Collectibles & Vintage Goods E-Commerce** web application built with **Core PHP 8+**, **MySQL (PDO)**, **HTML5**, **CSS3 (Light & Dark Mode)**, and **Vanilla JavaScript**, implementing the clean storefront, cart, promo code, Stripe/COD checkout, and admin architecture of `ecommerce-app-main`.

---

## Features

- **Storefront (`index.php`, `products.php`, `product.php`):** Hero banner, category grid, popular collectibles, category/search/price filtering, and single-product detail with related items.
- **Slide-out Cart Drawer & Cart Page (`cart.php`, `api/cart.php`):** Guest session cart that automatically merges into the user's database cart on login.
- **Checkout (`checkout.php`, `order-success.php`, `order-cancel.php`):** Saved & new shipping addresses, **Promo Codes** (`api/promo.php`), **Card Payment (Stripe Checkout)**, and **Cash on Delivery (COD)**.
- **User Account (`auth/login.php`, `auth/register.php`, `orders.php`, `profile.php`):** Secure `password_hash()`/`password_verify()` auth, order history, and profile/address management.
- **Admin Dashboard (`admin/`):**
  - `admin/dashboard.php`: Revenue, orders, products, and customer stats.
  - `admin/products.php`: Add/edit/delete products with image upload.
  - `admin/categories.php`: Manage categories.
  - `admin/orders.php`: Update order and payment statuses.
  - `admin/promo-codes.php`: Create/toggle/delete promo codes and configure Stripe API keys.
  - `admin/users.php`: Manage user roles.
- **Dark / Light Mode:** Instant theme toggle persisted in `localStorage`.

---

## Setup & Running (Navicat / XAMPP)

1. **Database (Navicat or phpMyAdmin):**
   - Execute `database/vaultmarket.sql` on your MySQL server (creates the `vaultmarket` database, 7 core tables, and sample collectibles).
   - Or, if using XAMPP, start **Apache** & **MySQL** and visit `http://localhost/LM/setup.php?run=1`.
   - Update `config/database.php` if your MySQL username/password differs from `root` / `""`.

2. **Run Web Server:**
   - **XAMPP / Laragon / WAMP:** Place `LM` in `htdocs/` (or `www/`) and open `http://localhost/LM/`.
   - **Built-in PHP Server:** Run `php -S localhost:8000` inside `D:\Keval lj\LM` and open `http://localhost:8000/`.

3. **Demo Accounts (password: `password`):**
   - **Admin:** `admin@vaultmarket.com`
   - **User:** `user@vaultmarket.com`
   - **Sample Promo Codes:** `VAULT10` (10% off), `WELCOME250` (â‚¹250 off)
