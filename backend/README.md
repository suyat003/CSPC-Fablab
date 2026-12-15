# FabLab - Inventory Management

A Laravel 12 application covering the shop front, order pipeline, stock movement, procurement and reporting for three roles: customer, staff and admin.

This README is the setup guide. Follow the steps in order — by the end you'll have the app running locally with seeded sample data.

> **Estimated time**: ~15 minutes on a machine that already has PHP and Composer installed.

The per-role guides live in [docs/UserGuide/](docs/UserGuide/); start with the [hub](docs/UserGuide/README.md) or the [System Process Guide](docs/UserGuide/SystemProcess.md) if you'd rather see the whole system in the order you use it. To find your way around the code, read the [Code Guide](docs/CodeGuide.md).

---

## 1. Prerequisites

Install these tools first. The versions listed are the **minimum** — newer is fine.

| Tool | Version | Notes |
| :--- | :--- | :--- |
| **PHP** | 8.2+ | Required extensions: `pdo_mysql` (or `pdo_sqlite`), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd` |
| **Composer** | 2.x | PHP dependency manager — [getcomposer.org](https://getcomposer.org/) |
| **Node.js** | 18+ | Optional — the app runs without it. Only needed to rebuild front-end assets ([§7](#7-optional-front-end-assets)) or to use `composer dev` ([§8](#8-run-the-app)) |
| **MySQL or MariaDB** | 8.0+ / 10.5+ | Optional — SQLite works out of the box for testing |

### Recommended (Windows)
- **[XAMPP](https://www.apachefriends.org/)** or **[Laragon](https://laragon.org/)** — bundles PHP + MySQL + Apache with one installer.
- **[VS Code](https://code.visualstudio.com/)** — for editing.

### Verify your install
Open a terminal and run:
```bash
php -v          # should show 8.2.x or higher
composer -V     # should show Composer 2.x
node -v         # optional — see the Node.js row above
```
If either of the first two fails, install the missing tool before continuing.

---

## 2. Project Layout

Unpack the project folder anywhere on your machine. Inside it:

```
fablab-inventory/
└── backend/        ← Laravel app (all setup commands run here)
    └── docs/       ← User guides, the Code Guide, deployment guides
```

[docs/CodeGuide.md](docs/CodeGuide.md) maps the folders inside `backend/` and says where each feature lives.

> **All commands from this point on run inside the `backend/` folder** unless stated otherwise.

```bash
cd backend
```

---

## 3. Install PHP Dependencies

```bash
composer install
```

This downloads Laravel 12, Sanctum, Socialite, DomPDF, PHPWord, and everything else listed in [composer.json](composer.json) into `vendor/`.

> If you see "*command not found: composer*", you skipped [Prerequisites](#1-prerequisites).

---

## 4. Configure Environment

### 4.1 Copy the example env file
```bash
copy .env.example .env          # Windows (cmd / PowerShell)
cp .env.example .env            # macOS / Linux
```

### 4.2 Generate the application key
```bash
php artisan key:generate
```
This writes a unique `APP_KEY` into your `.env`. The app **will not boot** without it.

### 4.3 Choose your database
Open `.env` and edit the `DB_*` lines.

**Option A — SQLite (easiest, zero config):**
```env
DB_CONNECTION=sqlite
```
Then create the empty database file:
```bash
type nul > database\database.sqlite     # Windows
touch database/database.sqlite          # macOS / Linux
```

**Option B — MySQL / MariaDB (recommended for production):**

1. Create an empty database (using phpMyAdmin, MySQL Workbench, or the CLI):
   ```sql
   CREATE DATABASE inventory_monitoring CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Update `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=inventory_monitoring
   DB_USERNAME=root
   DB_PASSWORD=
   ```

### 4.4 Configure Google Sign-In (required)
Signing in is by Google only: there is no sign-up form and no password. Until these are filled in `.env`, nobody can sign in:
```env
GOOGLE_CLIENT_ID=your-client-id-here
GOOGLE_CLIENT_SECRET=your-client-secret-here
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```
Get credentials from [Google Cloud Console → APIs & Services → Credentials](https://console.cloud.google.com/apis/credentials), and add the redirect URI there exactly as written. `localhost` and `127.0.0.1` are different sites to the browser, and the sign-in has to start on the one Google returns to. So a sign-in begun on the other (`php artisan serve` prints `127.0.0.1`) is moved to the redirect URI's host before it goes to Google, keeping the page the visitor was heading to. Before that, the first try always failed there.

Customers can sign in only with a CSPC school account (`@my.cspc.edu.ph`) or a Gmail account (`@gmail.com`). `GOOGLE_ALLOWED_DOMAINS` holds that list, comma-separated; blank lets any Google account in. Staff and admins can use any Google account.

### 4.5 (Optional) Configure SMS gateway
Phone verification codes and order texts go through `app/Services/SmsService.php`, which picks one of four drivers from `SMS_DRIVER`:

| `SMS_DRIVER` | What happens |
| :--- | :--- |
| `log` | **Default in `.env.example`.** Nothing is sent; the message is written to `storage/logs/laravel.log`, which is enough to verify a phone number locally. |
| `unisms` | Real SMS through the paid [UniSMS](https://unismsapi.com/) gateway, the one FabLab uses. Set `UNISMS_API_KEY` (and `UNISMS_SENDER`); see [docs/UniSms.md](docs/UniSms.md). |
| `macrodroid` | An Android phone on your desk texts the code from its own SIM. Free, works on `localhost`, ideal for a live demo — see [docs/MacroDroidSms.md](docs/MacroDroidSms.md). |
| `philsms` | Real SMS through the paid [PhilSMS](https://philsms.com/) gateway. Set `PHILSMS_API_TOKEN` (and `PHILSMS_SENDER`). |

Each driver's settings are already in `.env.example`, with notes.
Whichever you pick, check it before you rely on it: `php artisan sms:test 09171234567`.

### 4.6 (Optional) Configure email
By default `.env.example` ships with `MAIL_MAILER=log` — outgoing emails (e.g., order slips) are written to `storage/logs/laravel.log` instead of being sent. To enable real email, set `MAIL_MAILER=smtp` and fill in the `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` lines with credentials from your SMTP provider (Gmail SMTP, Mailtrap, SendGrid, etc.).

---

## 5. Run Migrations & Seed Data

```bash
php artisan migrate --seed
```

This will:
1. Create every table defined by the migrations in `database/migrations/`.
2. Seed sample categories, suppliers, products, raw materials, textures, equipment, orders, and purchase orders.
3. Create three demo accounts that own the sample data (see below).

### Seeded accounts, and your own admin

| Role | Email |
| :--- | :--- |
| Admin | `admin@fablab.test` |
| Staff | `staff@fablab.test` |
| Customer | `customer@fablab.test` |

Nobody can sign in as these: sign-in is by Google only, and a `.test` address can't belong to a Google account. To look around as an admin, make your own Google account one:

```bash
php artisan users:create --role=admin --email=you@gmail.com
```

Run before your first sign-in, it makes the account; run after, it offers to change your customer account's role. To try the staff or customer pages, sign in with another Google account and give it that role on **Admin → Users**.

---

## 6. Storage Symlink

The app stores uploaded files (product images, etc.) in `storage/app/public` (unless `UPLOADS_STORAGE=s3` puts them in a bucket; see `.env.example`). Link it to `public/storage` so they're served correctly:

```bash
php artisan storage:link
```

---

## 7. (Optional) Front-end Assets

**You can skip this step.** The interface is server-rendered Blade, and every front-end library it uses — Bootstrap 5, Bootstrap Icons, Google Fonts, ApexCharts, three.js, JsBarcode — is loaded from a CDN in the Blade layouts. There is no build step between you and a working app.

The only Vite-managed files are `resources/css/app.css` and `resources/js/app.js`, which are near-empty stubs. Both layouts guard the directive that loads them:

```blade
@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endif
```

So with no `public/build/` and no Vite dev server, the tag is skipped and nothing breaks. Run the build only if you start putting your own CSS or JS into those two files:

```bash
npm install
npm run build      # or: npm run dev, for a hot-reloading dev server
```

> Because the CDN libraries are fetched by the browser, the app needs an internet connection to look right — offline, the pages render unstyled.

---

## 8. Run the App

### Normal mode — one command
From `backend/`:
```bash
php artisan serve
```
That's the whole thing. Open `http://localhost:8000` and log in. Notifications are written straight to the database rather than queued, so no worker is needed for them.

Two optional extras, each in its own terminal:
```bash
php artisan schedule:work      # only for the daily overdue purchase-order check
php artisan queue:listen       # only if you later move work onto the queue
```

> Scheduled tasks are registered in `bootstrap/app.php`: the overdue
> purchase-order check (daily 07:00), the two order sweeps that close a lapsed
> Purchase Request window (00:15) and a final price nobody checked out (00:20),
> and the monthly threshold retune. Without a scheduler process (or the cron
> entry in [§12](#12-production-deployment-notes) in production) none of them
> runs: overdue POs raise no notification, and lapsed orders keep their stock.

### All three at once on Windows — no Node needed

[dev.ps1](dev.ps1) runs the server, scheduler and queue worker together in a **single** window, tagging each line with the process that produced it:

```powershell
.\dev.ps1                # serve on http://localhost:8000
.\dev.ps1 -Port 8080     # serve on a different port
```

Or double-click [dev.bat](dev.bat), a one-line shim that launches the same script — Windows opens a double-clicked `.ps1` in Notepad rather than running it, and the default execution policy blocks local scripts.

```
  [serve   ] INFO  Server running on [http://127.0.0.1:8000]
  [schedule] INFO  Running scheduled tasks.
  [queue   ] INFO  Processing jobs from the [default] queue.
```

It checks PHP is on your PATH and that `vendor/` and `.env` exist before starting anything. **Ctrl+C** stops all three. If one dies on its own, the other two are stopped too, so you never get a half-running stack.

Unlike `composer dev` below, this needs only PHP.

### Everything at once — needs Node
If you have Node installed and want the extras plus a live log tail in one window:
```bash
composer dev
```
This shells out to `npx concurrently`, so it **will not work without Node**, even though the app itself doesn't need it. It starts five processes (color-coded in your terminal):
- `php artisan serve` — web server on `http://localhost:8000`
- `php artisan queue:listen` — background queue worker (notifications, etc.)
- `php artisan schedule:work` — task scheduler (the daily overdue purchase-order check)
- `php artisan pail` — live log tail
- `npm run dev` — Vite hot-reload

Hit `Ctrl+C` to stop all five at once.

### Open in your browser
Navigate to **[http://localhost:8000](http://localhost:8000)** and log in with one of the [seeded accounts](#default-seeded-accounts).

---

## 9. Verify the Install

Run through this 60-second smoke test to confirm everything works:

1. Go to `http://localhost:8000/login` (on the host your `GOOGLE_REDIRECT_URI` names).
2. **Continue with Google** as the account you made an admin in §5. You should land on `/admin/dashboard` with KPIs.
3. Log out, then continue with a second Google account (`@my.cspc.edu.ph` or `@gmail.com`). It becomes a customer: after the phone prompt (you can skip it) you should land on `/customer/shop` and see seeded products.
4. Add a product to your cart — the cart icon count should update.
5. Open `http://localhost:8000/admin/reports/materials` (after signing back in as the admin) — the report page should render.

If all five pass, the system is set up correctly.

---

## 10. Common Issues

| Symptom | Fix |
| :--- | :--- |
| **"No application encryption key has been specified"** | You skipped `php artisan key:generate`. Run it. |
| **`SQLSTATE[HY000] [2002] No connection`** | MySQL isn't running, or `DB_*` values in `.env` don't match your local DB. Start MySQL (XAMPP/Laragon) or switch to SQLite. |
| **`could not find driver` (pdo_mysql)** | Enable `extension=pdo_mysql` in your `php.ini`, then restart your terminal. |
| **`419 Page Expired`** on login forms | `APP_KEY` was changed after sessions were created. Clear `storage/framework/sessions/*` and your browser cookies. |
| **Pages render unstyled** | The CSS comes from a CDN — check the machine's internet connection. |
| **Images return 404** | You skipped `php artisan storage:link`. |
| **Phone code never arrives** | Run `php artisan sms:test 09…` to see which driver is live and why it failed ([§4.5](#45-optional-configure-sms-gateway)). On the `log` driver the code is in `storage/logs/laravel.log`. Verifying the phone is optional anyway (**Skip for now**). |
| **"Google authentication failed."** | The site was opened on another host than `GOOGLE_REDIRECT_URI` names (`localhost` vs `127.0.0.1`), that URI isn't registered on the OAuth client, or `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` is wrong. |
| **"Only @my.cspc.edu.ph or @gmail.com Google accounts can sign in here"** | That Google account's domain isn't on `GOOGLE_ALLOWED_DOMAINS`. Use one that is, give the account a staff or admin role (Users page or `users:create`), or add its domain. |
| **`Class "GD" not found` (PDF/image export)** | Enable `extension=gd` in `php.ini`. |
| **Slow first page-load** | Run `php artisan config:cache && php artisan route:cache` in production. Skip in dev (changes won't pick up). |

### Reset & start over
If something gets into a weird state and you want to wipe everything:
```bash
php artisan migrate:fresh --seed
```
This drops every table, re-runs all migrations, and re-seeds the sample data. **Destroys all local data — do not run in production.**

---

## 11. Next Steps

Read the guides in [docs/UserGuide/](docs/UserGuide/):

- [System Process Guide](docs/UserGuide/SystemProcess.md) — every process in the order you have to do them, from an empty database to a completed order. Start here.
- [Customer Guide](docs/UserGuide/CustomerUserGuide.md)
- [Staff Guide](docs/UserGuide/StaffUserGuide.md)
- [Admin Guide](docs/UserGuide/AdminUserGuide.md)

To change the code, start with the [Code Guide](docs/CodeGuide.md): the folder layout, how a request travels through the app, and where each feature (sign-in, shop, 3D studio, orders, stock, purchase orders, notifications, reports, timed jobs, file storage) lives.

---

## 12. Production Deployment Notes

This guide targets **local development**. Deploying to Hostinger shared hosting has
its own step-by-step guide — [docs/Deployment.md](docs/Deployment.md) — which covers
the document root, hPanel settings, cron jobs and the go-live checklist in full.
The CSPC server runs FabLab on Docker instead: [docs/DockerDeployment.md](docs/DockerDeployment.md),
driven by the `docker/fablab.sh` script.

The short version, for any production host:

- Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`.
- Set `APP_URL` to your real domain (e.g., `https://inventory.example.com`).
- Serve via Apache or Nginx with a proper virtual host pointing to `backend/public/`.
- Run `php artisan config:cache`, `route:cache`, and `view:cache` for performance.
- Only if you added your own CSS/JS to `resources/`, run `npm run build` (not `dev`) to compile minified assets. A stock deployment doesn't need Node at all.
- Configure a real mail driver, real SMS gateway, real database credentials.
- Set up a queue worker as a system service (systemd / supervisor) instead of `queue:listen`.
- Run `php artisan images:offload` once, after `storage:link`, to move any images still held in the database as base64 onto the public disk. `--dry-run` lists what would move. Rows it hasn't converted keep rendering either way.
- Add the scheduler to cron so scheduled checks actually fire (the overdue purchase-order alert depends on it):
  ```
  * * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
  ```
  On Windows, register the same command as a Task Scheduler job running every minute.
- Make the real admin with `php artisan users:create --role=admin` and their Google email. `php artisan users:set-admin-email` gives the admin account another Google email later (the old one stops signing in to it). On a real install, skip `--seed`: the demo accounts can't be signed into, but their sample orders and stock would mix with real ones.
- Set proper file permissions on `storage/` and `bootstrap/cache/` (writable by the web server user).
