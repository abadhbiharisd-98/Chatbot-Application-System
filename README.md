# ChatBot Application System (Render + Aiven Cloud MySQL)

PHP 8.2 + Apache (Docker) deployment of the **Simple ChatBot Application System**, upgraded for **Render** reverse-proxy hosting and **Aiven Cloud MySQL** (SSL-required, custom 5-digit ports).

---

## Quick Links & Credentials

| Item | Value |
| --- | --- |
| **Live App URL (Render)** | `https://chatbot-application-system.onrender.com/` *(update if custom service name used)* |
| **Public ChatBot Portal** | `/index.php` |
| **Admin Login Page** | `/admin/login.php` |
| **1-Click DB Installer** | `/db_setup.php` |
| **Health Check Endpoint** | `/health.php` |
| **Admin Username** | `admin` |
| **Admin Password** | `admin123` |

> **Security Note:** Change the default admin password immediately after logging into the Admin Dashboard (`/admin/index.php?page=user`).

---

## Required Environment Variables (Render / Aiven MySQL)

Set these environment variables in your Render Web Service (**Environment** tab) or via `render.yaml`:

| Variable | Example / Default | Description |
| --- | --- | --- |
| `DB_SERVER` | `your-mysql-host.aivencloud.com` | Aiven MySQL service host |
| `DB_PORT` | `26284` | Aiven MySQL custom 5-digit port |
| `DB_USERNAME` | `avnadmin` | Aiven MySQL username |
| `DB_PASSWORD` | `your-aiven-password` | Aiven MySQL password |
| `DB_NAME` | `defaultdb` *(or `chatbot_db`)* | Target database name on Aiven |
| `DB_SSL` | `true` | Enables `MYSQLI_CLIENT_SSL` (`require_secure_transport=ON`) |
| `BASE_URL` | `https://your-service.onrender.com/` | Public HTTPS URL (auto-detected behind Render proxy if omitted) |

---

## Step-by-Step Deployment Guide

### 1. Create Aiven Cloud MySQL Service
1. Log in to [Aiven Console](https://console.aiven.io/) and create a **MySQL** service.
2. Copy the **Host**, **Port** (5-digit port), **User** (`avnadmin`), **Password**, and **Database name** (`defaultdb` or create `chatbot_db`).

### 2. Deploy on Render (Docker / Blueprint)
1. Push this repository to GitHub (`main` branch).
2. In [Render Dashboard](https://dashboard.render.com/), click **New +** -> **Blueprint** (or **Web Service** -> **Docker**) and connect `https://github.com/abadhbiharisd-98/Chatbot-Application-System`.
3. Render automatically detects `render.yaml` and `Dockerfile` (`php:8.2-apache` with `mysqli`, `pdo_mysql`, `gd`, `zip`, `mod_rewrite`, `mod_headers`).
4. Enter the Aiven MySQL environment variables (`DB_SERVER`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME`, `DB_SSL=true`, `BASE_URL`).
5. Trigger deploy and wait for `/health.php` to report healthy.

### 3. Import Database via 1-Click Installer
1. Open `https://<your-render-url>/db_setup.php` in your browser.
2. Confirm **Connection Health Check** shows **Connected** with an active **SSL Cipher**.
3. Click **1-Click Import chatbot_db.sql**.
   - Handles `SET FOREIGN_KEY_CHECKS=0` and Aiven's `sql_require_primary_key=ON` automatically.
4. Verify all 6 tables (`frequent_asks`, `questions`, `responses`, `system_info`, `unanswered`, `users`) and the `admin` user show **Ready**.
5. Click **Go to Admin Login** and sign in with `admin` / `admin123`.

---

## Key Cloud & PHP 8.2 Upgrades Included
- **PHP 8.2 Compatibility:** Constructor-initialized `DBConnection` properties, `mysqli_report(MYSQLI_REPORT_OFF)` with exception handling, and `mysqli_result` / null checks across all queries so empty databases never cause fatal errors.
- **Aiven SSL Support:** Uses `mysqli_init()`, `ssl_set()`, and `MYSQLI_CLIENT_SSL` over custom 5-digit ports.
- **Render Reverse Proxy & `$PORT` Support:** Dynamic Apache port binding in `start.sh`, `UseCanonicalName Off`, `UseCanonicalPhysicalPort Off`, `ServerName localhost`, `AllowOverride All`, direct file routing (`admin/login.php`, `admin/index.php`), and port-stripping `.htaccess` rules.
- **Safe Backups:** All modified original files are preserved alongside `.original` backups.
