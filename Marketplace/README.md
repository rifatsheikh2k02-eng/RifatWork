# CampusCart: Student Buy & Sell Marketplace

A complete marketplace for university students to buy and sell books, electronics, study materials and everyday essentials.
Built for a **Web Technologies** course with **core PHP 8 (MVC style), MySQL/MariaDB, HTML5, CSS3, vanilla JavaScript, AJAX (Fetch API) and XML**. No frameworks.

---

## 1. Features at a glance

| Role | What they can do |
|------|------------------|
| **Admin** | Dashboard with live statistics and a 7-day sales chart. Manage buyers and sellers (suspend, activate, delete). Add, edit and delete categories. Approve, reject or remove product listings. Manage every order. View and remove reviews. Platform activity log. Sales, product, seller and inventory reports with CSV export and print. XML import and export of categories. |
| **Seller** | Register and log in. Dashboard with live stats, sales chart and low-stock list. Create, edit and delete own products with up to 4 photos. Set price, description, category, condition (New, Like New, Good, Used) and stock. Show or hide a listing (AJAX switch). View orders received and update their status (AJAX). See customer details for their orders. Read product reviews. |
| **Buyer** | Register and log in. Browse, search and filter products (AJAX). Product details with gallery, ratings and reviews. Database-backed cart (AJAX add, update and remove). Checkout with Cash on Delivery or campus meetup. Order history with a tracking timeline. Cancel pending orders. Rate and review delivered products once per purchase. Wishlist. Profile and password management. |

Other features: in-app notifications (AJAX polling), live search suggestions, toasts, responsive layout, demo accounts.

---

## 2. Folder structure

```
Marketplace/
├── Controller/        AuthController, AdminController, BuyerController, SellerController,
│                      ProductController, CategoryController, CartController, OrderController,
│                      ReviewController, NotificationController
├── Design/            style.css, dashboard.css, product.css, responsive.css
├── JS/                validation.js, ajax.js, cart.js, search.js, product.js
├── Model/             db.php (PDO connection), BaseModel, UserModel, ProductModel, CategoryModel,
│                      CartModel, OrderModel, ReviewModel, WishlistModel, NotificationModel, ActivityModel
├── View/
│   ├── auth/          login, register, profile, notifications
│   ├── admin/         dashboard, users, products, categories, orders, reviews, activity, reports
│   ├── buyer/         dashboard, wishlist, reviews
│   ├── seller/        dashboard, products, product_form, orders, customers, reviews
│   ├── products/      index (listing), show (details), category, categories (XML directory)
│   ├── cart/          index (cart), checkout
│   ├── orders/        index (history), show (details + tracking), success
│   ├── layouts/       main, dashboard, head, flash, user_menu, product_card, pagination, sales_chart
│   ├── errors/        403, 404, 500
│   └── home.php
├── core/              Validator.php (server-side validation), Uploader.php (secure image uploads)
├── uploads/products/  uploaded product photos (+ seed/ demo images)
├── ajax/              JSON endpoints: search, categories, cart, wishlist, order_status,
│                      notifications, stats, product_availability, product_approval
├── config/            config.php (settings), bootstrap.php (session + autoload), helpers.php
├── database/          marketplace_database.sql
├── index.php          front controller / router
├── categories.xml     category data (kept in sync with the database)
└── README.md
```

### How a request flows (MVC)

1. The browser opens `index.php?page=products`.
2. `index.php` looks up `products` in its route table and calls `ProductController->index()`.
3. The controller asks the **Model** (`ProductModel->search()`) for data. Models are the only classes that run SQL, always with prepared statements.
4. The controller passes the data to a **View** (`View/products/index.php`), which is rendered inside a layout (`View/layouts/main.php`).
5. AJAX calls go to `ajax/*.php`. Each file loads the same bootstrap and calls a controller method that returns **JSON**.

---

## 3. Installation on Windows with XAMPP (step by step)

### Step 1: Install XAMPP
1. Download XAMPP for Windows with **PHP 8.0 or newer** from <https://www.apachefriends.org>.
2. Run the installer. Keep the defaults and make sure **Apache**, **MySQL** and **phpMyAdmin** are ticked.
3. Install to `C:\xampp` (the default).

### Step 2: Start the servers
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache** and next to **MySQL**. Both should turn green.
   - If Apache does not start, another program (often Skype or IIS) is using port 80. Close it, or change Apache's port in *Config > httpd.conf*.

### Step 3: Copy the project
1. Unzip `Marketplace.zip`.
2. Copy the **`Marketplace`** folder into `C:\xampp\htdocs\`, so you have `C:\xampp\htdocs\Marketplace\index.php`.

### Step 4: Create the database
1. Open <http://localhost/phpmyadmin> in your browser.
2. Click the **Import** tab at the top.
3. Click **Choose File** and select `C:\xampp\htdocs\Marketplace\database\marketplace_database.sql`.
4. Click **Import** (or **Go**) at the bottom.
5. You should see a green success message and a new database called **`student_marketplace`** in the left sidebar with 13 tables.

> The SQL file starts with `DROP DATABASE IF EXISTS student_marketplace`, so importing again resets everything to the demo data.

### Step 5: Check the settings (usually nothing to change)
Open `config/config.php`:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'student_marketplace');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: empty password
define('CURRENCY', '৳');        // change to $, Rs, € ...
define('APP_TIMEZONE', 'Asia/Dhaka');
```

If you set a MySQL root password in XAMPP, put it in `DB_PASS`. If MySQL runs on another port (for example 3307), change `DB_PORT`.

### Step 6: Open the website
Go to **<http://localhost/Marketplace/>**.

### Demo accounts

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@marketplace.test | Admin@123 |
| Seller | seller@marketplace.test | Seller@123 |
| Seller | nadia@marketplace.test | Seller@123 |
| Buyer | buyer@marketplace.test | Buyer@123 |
| Buyer | tanvir@marketplace.test | Buyer@123 |

On the login page you can click **Admin**, **Seller** or **Buyer** under *Demo accounts* to fill the form.

### Troubleshooting

| Problem | Fix |
|---------|-----|
| "Database connection failed" | MySQL is not started in XAMPP, or the SQL file was not imported, or `DB_PASS`/`DB_PORT` is wrong. |
| Images do not upload | Make sure `uploads/products` exists and is writable. Each photo must be JPG, PNG, WEBP or GIF and at most 2 MB. If larger uploads fail, raise `upload_max_filesize` and `post_max_size` in `C:\xampp\php\php.ini` and restart Apache. |
| Page looks unstyled | Open the site through `http://localhost/Marketplace/`, not by double-clicking the PHP file. |
| "Your form expired" | The security (CSRF) token is older than your session. Reload the page and submit again. |

---

## 4. Database design

### Tables

| Table | Purpose | Key constraints |
|-------|---------|-----------------|
| `users` | All accounts with a `role` of admin, seller or buyer | PK `id`, UNIQUE `email`, index on `role`, `status` |
| `categories` | Product categories | PK, UNIQUE `name`, UNIQUE `slug` |
| `products` | Listings | FK `seller_id` → users (CASCADE), FK `category_id` → categories (RESTRICT), CHECK `price >= 0`, indexes on seller, category, approval, price, date |
| `product_images` | 1 to 4 photos per product (first = cover) | FK `product_id` → products (CASCADE) |
| `carts` | One cart per user | UNIQUE `user_id`, FK → users |
| `cart_items` | Products inside a cart (no price stored) | UNIQUE (`cart_id`, `product_id`), CHECK `quantity >= 1` |
| `orders` | One order per seller per checkout | UNIQUE `order_number`, FK `buyer_id` and `seller_id` → users (RESTRICT) |
| `order_items` | Snapshot of name, price and quantity at purchase time | FK `order_id` (CASCADE), FK `product_id` (SET NULL, so history survives product deletion) |
| `order_status_history` | Timeline used for order tracking | FK `order_id`, FK `changed_by` |
| `reviews` | Rating 1 to 5 and comment | UNIQUE `order_item_id` (one review per purchase), CHECK rating 1 to 5 |
| `wishlists` | Saved products | UNIQUE (`user_id`, `product_id`) |
| `notifications` | In-app notifications | FK `user_id`, index (`user_id`, `is_read`) |
| `activity_logs` | Platform activity for the admin | FK `user_id` (SET NULL) |

### Relationships

- A **user** (seller) has many **products**. A **category** has many **products**.
- A **product** has many **product_images**, **reviews**, **wishlist** entries and **cart_items**.
- A **user** has one **cart**. A **cart** has many **cart_items**.
- A **user** (buyer) places many **orders**. A **user** (seller) receives many **orders**.
- An **order** has many **order_items** and many **order_status_history** rows.
- An **order_item** can have at most one **review** (this prevents duplicate reviews of the same purchase).
- A **user** has many **notifications** and **activity_logs**.

### ER diagram

```mermaid
erDiagram
    USERS ||--o{ PRODUCTS : "sells"
    CATEGORIES ||--o{ PRODUCTS : "groups"
    PRODUCTS ||--o{ PRODUCT_IMAGES : "has"
    USERS ||--|| CARTS : "owns"
    CARTS ||--o{ CART_ITEMS : "contains"
    PRODUCTS ||--o{ CART_ITEMS : "added as"
    USERS ||--o{ ORDERS : "buys (buyer_id)"
    USERS ||--o{ ORDERS : "receives (seller_id)"
    ORDERS ||--o{ ORDER_ITEMS : "contains"
    PRODUCTS |o--o{ ORDER_ITEMS : "snapshot of"
    ORDERS ||--o{ ORDER_STATUS_HISTORY : "tracked by"
    ORDER_ITEMS ||--o| REVIEWS : "reviewed once"
    PRODUCTS ||--o{ REVIEWS : "receives"
    USERS ||--o{ REVIEWS : "writes"
    USERS ||--o{ WISHLISTS : "saves"
    PRODUCTS ||--o{ WISHLISTS : "saved in"
    USERS ||--o{ NOTIFICATIONS : "gets"
    USERS ||--o{ ACTIVITY_LOGS : "performs"

    USERS {
        int id PK
        varchar email UK
        varchar password_hash
        enum role
        enum status
    }
    CATEGORIES {
        int id PK
        varchar name UK
        varchar slug UK
        enum status
    }
    PRODUCTS {
        int id PK
        int seller_id FK
        int category_id FK
        varchar name
        decimal price
        enum item_condition
        int stock
        bool is_available
        enum approval_status
    }
    PRODUCT_IMAGES {
        int id PK
        int product_id FK
        varchar image_path
    }
    CARTS {
        int id PK
        int user_id FK "unique"
    }
    CART_ITEMS {
        int id PK
        int cart_id FK
        int product_id FK
        int quantity
    }
    ORDERS {
        int id PK
        varchar order_number UK
        int buyer_id FK
        int seller_id FK
        decimal total_amount
        enum status
    }
    ORDER_ITEMS {
        int id PK
        int order_id FK
        int product_id FK
        decimal unit_price
        int quantity
    }
    ORDER_STATUS_HISTORY {
        int id PK
        int order_id FK
        enum status
        int changed_by FK
    }
    REVIEWS {
        int id PK
        int product_id FK
        int buyer_id FK
        int order_item_id FK "unique"
        tinyint rating
    }
    WISHLISTS {
        int id PK
        int user_id FK
        int product_id FK
    }
    NOTIFICATIONS {
        int id PK
        int user_id FK
        varchar message
        bool is_read
    }
    ACTIVITY_LOGS {
        int id PK
        int user_id FK
        varchar action
    }
```

(GitHub and VS Code render this diagram. You can also paste it into <https://mermaid.live> to export a PNG for your report.)

Plain-text version:

```
 categories 1───* products *───1 users(seller)
                     │ 1
     ┌───────────────┼───────────────┬──────────────┐
     * product_images  * cart_items    * wishlists     * reviews ──1 order_items
                         │ *              │ *                          │ *
                         1 carts 1──1 users(any)                       1 orders *──1 users(buyer)
                                                                       │ 1      *──1 users(seller)
                                                                       * order_status_history
 users 1───* notifications        users 1───* activity_logs
```

---

## 5. AJAX endpoints (all return JSON)

| Endpoint | Method | Used for |
|----------|--------|----------|
| `ajax/search.php` | GET | Live product search, filtering, sorting and pagination; `mode=suggest` for autocomplete |
| `ajax/categories.php` | GET | Categories parsed from `categories.xml` by PHP |
| `ajax/cart.php` | GET / POST | Cart summary; add, update or remove items |
| `ajax/wishlist.php` | POST | Add or remove a wishlist item |
| `ajax/order_status.php` | POST | Seller, admin or buyer changes an order status |
| `ajax/notifications.php` | GET / POST | Load notifications; mark as read |
| `ajax/stats.php` | GET | Live dashboard statistics for the current role |
| `ajax/product_availability.php` | POST | Seller shows or hides a listing |
| `ajax/product_approval.php` | POST | Admin approves or rejects a listing |

All POST requests send the CSRF token in an `X-CSRF-Token` header. Errors return `{"success": false, "message": "..."}` with a proper HTTP status (401, 403, 404, 422, 500). The JavaScript shows a loading state, then a toast for success or error.

---

## 6. XML feature (categories.xml)

`categories.xml` holds every category with its id, status, name, slug, description, icon and approved product count:

```xml
<marketplace name="CampusCart" generated="2026-12-18T10:00:00+06:00">
  <categories count="10">
    <category id="1" status="active">
      <name>Academic Books</name>
      <slug>academic-books</slug>
      <description>Textbooks and reference books for general university courses.</description>
      <icon>📚</icon>
      <productCount>1</productCount>
    </category>
  </categories>
</marketplace>
```

How it is used (all of these work):

1. **PHP writes XML**: whenever the admin adds, edits or deletes a category, `CategoryModel::exportToXml()` regenerates the file with **DOMDocument**. The admin can also click *Export DB → XML*.
2. **PHP reads XML**: the **All categories** page (`index.php?page=categories`) is built by `CategoryModel::parseXml()` using **SimpleXML**.
3. **PHP imports XML**: *Import XML → DB* on the admin Categories page reads the file and inserts or updates categories in MySQL inside a transaction.
4. **JavaScript reads XML directly**: the category bar under the header on every public page is built in `JS/product.js` by fetching `categories.xml` and parsing it with **DOMParser**.
5. **AJAX + XML**: the admin Categories page loads a live preview from `ajax/categories.php`, where PHP parses the XML and returns JSON.

---

## 7. Security measures

| Threat | Protection |
|--------|-----------|
| SQL injection | PDO prepared statements everywhere, `ATTR_EMULATE_PREPARES = false`. |
| Passwords | `password_hash()` (bcrypt) and `password_verify()`, automatic rehash. Plain-text passwords are never stored. |
| XSS | All output goes through `e()` (`htmlspecialchars`). JavaScript escapes every value with `App.escape()` before inserting HTML. |
| CSRF | A random per-session token in every form (`csrf_field()`) and AJAX header, checked with `hash_equals()`. |
| Sessions | HttpOnly and SameSite cookies, strict mode, `session_regenerate_id()` on login and password change, 1-hour inactivity timeout, 5-attempt login throttle. |
| Authorization | `require_role()` on every page and `ajax_guard()` on every endpoint. Admin accounts cannot be self-registered. |
| Ownership | Sellers can only edit, delete or toggle their own products (`findForSeller`), only see and update their own orders. Buyers only see their own orders and can only review items they bought and received. |
| Trusting the browser | Prices, totals, stock and roles are never taken from the request. Cart lines store only product and quantity. Checkout re-reads prices and locks stock rows (`SELECT ... FOR UPDATE`) inside a **transaction**, then decrements stock with a `stock >= qty` guard. |
| File uploads | Size limit (2 MB), real MIME detection with `finfo`, `getimagesize()` check, random file names, whitelist of jpg/png/webp/gif, `uploads/.htaccess` blocks script execution. |
| Direct file access | `.htaccess` denies web access to `config/`, `Model/`, `Controller/`, `View/`, `core/` and `database/`. |
| Order rules | Status changes follow a server-side state machine (`OrderModel::allowedNext`). Cancelling restocks items. |

---

## 8. Testing guide

Use these steps to demonstrate every feature. Import the SQL file again first if you want fresh data.

**Guest**
1. Open the home page. The category bar under the header is loaded from `categories.xml` by JavaScript.
2. Type `cal` in the top search box. Suggestions appear without reloading (AJAX).
3. Click **Browse**. Change the category, min/max price, condition checkboxes and sort order. Results update instantly, and the URL updates so you can share it.
4. Open **Categories** to see the XML-based directory, and type in its filter box.
5. Click **Add** on a product. You are told to log in (the cart needs a buyer account).

**Registration and login**
1. Click **Sign up**. Submit an empty form: errors show beside each field (JavaScript). Errors from the server also appear if JavaScript is off.
2. Register as a buyer. You land on the buyer dashboard. Log out and log in again.
3. Try a wrong password five times. The sixth attempt is blocked for five minutes.

**Buyer** (`buyer@marketplace.test`)
1. Add a few products from different sellers to the cart. The cart badge updates.
2. In the cart, use + and − to change quantities. Totals update by AJAX. Try going above the stock: you get a warning.
3. Remove an item. Proceed to checkout, fill the delivery form and choose a payment method. Place the order: one order per seller is created with a unique number like `SBM-20261218-3F9262`.
4. Open **My orders** and click **Track** to see the tracking timeline. Cancel a *Pending* order.
5. Open order `SBM-20261201-A1B2C3` (already *Delivered*). Click **Write a review** on the calculator, pick stars and submit. Trying to review it again is blocked.
6. Click the heart on products, then open **Wishlist**.
7. Click the bell icon to see notifications.
8. Edit your profile and change your password.

**Seller** (`seller@marketplace.test`)
1. Open **Add product**, fill the form and upload 1 to 4 photos. The listing shows as *Pending*.
2. On **My products**, flip the *Available* switch (AJAX). Edit or delete a product.
3. Open **Orders received** and use the *Move to…* dropdown to go Pending → Confirmed → Processing → Shipped → Delivered (AJAX). The buyer gets a notification each time.
4. Open **Customers** and **Reviews**.
5. Try `index.php?page=seller-product-edit&id=3` (a product of another seller). Access is refused.

**Admin** (`admin@marketplace.test`)
1. Dashboard statistics refresh automatically every minute.
2. **Products**: approve or reject the pending product (AJAX). Approved products appear in search immediately. Remove a product with the trash icon.
3. **Categories**: add, edit and delete a category, then click **View XML**: the file was regenerated. Try deleting a category that still has products: it is refused. Use **Import XML → DB**.
4. **Users**: suspend a buyer, then try logging in as that buyer (refused). Activate them again.
5. **Orders**: change any order's status. **Reviews**: remove a review.
6. **Reports**: choose a date range, download CSV files, print the page.
7. **Activity**: see logins, orders, approvals and other actions.

**Security checks**
- While logged in as a buyer, open `index.php?page=admin`. You get *Access denied*.
- Log out and open `index.php?page=orders`. You are redirected to login.
- Rename a `.txt` file to `.png` and try to upload it as a product photo. It is rejected.

An automated end-to-end run of these flows (166 checks covering every role, AJAX endpoint, permission and validation rule) passed against PHP 8.3 and MariaDB 10.11 before delivery.

---

## 9. Technologies

PHP 8 (no framework), PDO + MySQL/MariaDB (InnoDB, foreign keys, transactions), HTML5, CSS3 (custom properties, grid, flexbox, no CSS framework), vanilla JavaScript (ES2017, Fetch API, DOMParser), JSON and XML (DOMDocument, SimpleXML).

This is an academic project: no real payment gateway is used. Checkout supports *Cash on Delivery* and *Pay at Campus Meetup*.
