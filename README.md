9# iManager Inventory System

Simple inventory management system for a BCA semester project using HTML, CSS, JavaScript, PHP, MySQL, and XAMPP.

## Features

- Login and logout
- Staff account creation by owner
- Product CRUD for owners, searchable inventory view for staff
- Purchase and sale transactions with staff limited to sales only
- Dashboard with stock and profit summary
- Profile update
- Profit and loss report with date filter

## Setup

1. Copy the project folder to `c:\xampp\htdocs\Imanager`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin and import `database.sql`.
4. If needed, update database credentials in `config/db.php`.
5. Open `http://localhost/Imanager/` in your browser.

## Existing Database Migration

If you already imported an old schema that still has `shops` and `shop_id`, run the SQL below once in phpMyAdmin:

```sql
ALTER TABLE inventory_transactions DROP FOREIGN KEY fk_transactions_shop;
ALTER TABLE users DROP FOREIGN KEY fk_users_shop;
ALTER TABLE products DROP FOREIGN KEY fk_products_shop;

ALTER TABLE inventory_transactions DROP COLUMN shop_id;
ALTER TABLE users DROP COLUMN shop_id;
ALTER TABLE products DROP COLUMN shop_id;

ALTER TABLE products DROP INDEX unique_shop_sku;
ALTER TABLE products ADD UNIQUE KEY unique_sku (sku);

DROP TABLE shops;
```

If your MySQL auto-generated different foreign key/index names, drop those equivalent constraints first, then run the same column and table drops.

## Notes

- Owner account is managed internally (no public self-registration).
- Staff accounts can be created only by the owner.
- Staff can browse selling prices, but they cannot see cost price or owner reports.
- Passwords are stored securely using `password_hash`.
