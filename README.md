# 🔗 URL Shortener

A full-stack URL shortening web application built with **core PHP (no framework)** and **MySQL**. It turns long URLs into short, shareable links, redirects visitors through clean URLs like `/abc123`, and tracks clicks on a live-updating dashboard.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?logo=javascript&logoColor=black)
![Apache](https://img.shields.io/badge/Apache-D22128?logo=apache&logoColor=white)

---

## 📸 Screenshots

<!-- Add your screenshots to a /screenshots folder and update the paths below -->

| Home | Dashboard |
|------|-----------|
| ![Home](screenshots/home.png) | ![Dashboard](screenshots/dashboard.png) |

---

## ✨ Features

- **Short links**: converts any long URL into a 6-character short code (e.g. `/abc123`)
- **Custom aliases**: create memorable links like `/my-link`, with checks for reserved words and aliases that are already taken
- **No duplicates**: shortening a URL that already exists returns the existing short link
- **Click tracking**: records the click count and last-visited timestamp for every link
- **Live dashboard**: click counts refresh automatically through a JSON endpoint and the Fetch API, without reloading the page
- **Clean URLs**: Apache `.htaccess` rewriting, plus a custom router for PHP's built-in server
- **One-click copy**: copy a short link to the clipboard instantly
- **Responsive UI**: mobile-friendly layout in plain HTML, CSS and JavaScript

---

## 🔒 Security

| Threat | Protection |
|--------|------------|
| SQL Injection | All queries use **PDO prepared statements** |
| Cross-Site Request Forgery (CSRF) | **CSRF tokens** on every form submission |
| Cross-Site Scripting (XSS) | All output is **escaped** before rendering |
| Malicious URLs | Only `http://` and `https://` URLs are accepted |
| Duplicate form submissions | **Post/Redirect/Get** pattern, so refreshing doesn't resubmit |

---

## 🛠️ Tech Stack

- **Backend:** PHP 8 (core PHP, PDO)
- **Database:** MySQL
- **Frontend:** HTML5, CSS3, JavaScript (Fetch API)
- **Server:** Apache (`mod_rewrite`) or PHP's built-in server

---

## ⚙️ How It Works

1. The user submits a long URL (and optionally a custom alias).
2. The app validates the URL and checks whether it has already been shortened.
3. If not, it generates a **6-character base62 code** using a cryptographically secure random generator (`random_int`).
4. A **unique index** on the short code column guarantees no collisions. If a code is already taken, the app retries automatically.
5. When someone visits `/abc123`, the router looks up the code, increments the click count, records the timestamp, and redirects to the original URL.

---

## 🗄️ Database Schema

<!-- Update this to match your actual table -->

```sql
CREATE TABLE urls (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    original_url TEXT NOT NULL,
    short_code   VARCHAR(50) NOT NULL UNIQUE,
    clicks       INT NOT NULL DEFAULT 0,
    last_clicked DATETIME NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

## 🚀 Getting Started

### Prerequisites

- PHP 8.0 or higher with the `pdo_mysql` extension
- MySQL 5.7+ or MariaDB
- Apache with `mod_rewrite` enabled (optional, since PHP's built-in server also works)

### Installation

1. **Clone the repository**

   ```bash
   git clone https://github.com/Suman9709/<repo-name>.git
   cd <repo-name>
   ```

2. **Create the database**

   ```bash
   mysql -u root -p -e "CREATE DATABASE url_shortener;"
   mysql -u root -p url_shortener < schema.sql
   ```

3. **Configure database credentials**

   Update the database settings in your config file:

   ```php
   $host = 'localhost';
   $db   = 'url_shortener';
   $user = 'root';
   $pass = 'your_password';
   ```

4. **Run the app**

   **Option A: PHP built-in server**

   ```bash
   php -S localhost:8000 router.php
   ```

   **Option B: Apache (XAMPP / WAMP / LAMP)**

   Place the project in your web root (e.g. `htdocs/`) and make sure `mod_rewrite` is enabled. The included `.htaccess` handles clean URLs.

5. Open **http://localhost:8000** in your browser.

---

## 📁 Project Structure

<!-- Update this to match your actual files -->

```
├── index.php          # Home page: shorten form
├── dashboard.php      # Link list with live click counts
├── redirect.php       # Looks up short code and redirects
├── api/
│   └── stats.php      # JSON endpoint for live click counts
├── config.php         # Database connection (PDO)
├── router.php         # Router for PHP's built-in server
├── .htaccess          # Apache URL rewriting
├── schema.sql         # Database schema
└── assets/
    ├── style.css
    └── script.js
```

---

## 🔮 Future Improvements

- User accounts so each user can manage their own links
- Link expiry dates
- QR code generation for short links
- Detailed analytics (referrer, device, location)

---

## 👤 Author

**Suman Kumar**

- GitHub: [@Suman9709](https://github.com/Suman9709)
- LinkedIn: [suman9709](https://www.linkedin.com/in/suman9709/)
- Portfolio: [portfolio-suman9709-20.vercel.app](https://portfolio-suman9709-20.vercel.app/)

---

⭐ If you found this project useful, consider giving it a star!
