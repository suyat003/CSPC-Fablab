# FabLab code guide

A map of the code for whoever maintains FabLab next, CSPC's ICTU first. It
says where each part of the system lives and how the parts fit together, so a
change can start in the right file.

Other documents cover the rest:

| To learn | Read |
| :--- | :--- |
| How the business works: orders, payment, Purchase Requests | [UserGuide/SystemProcess.md](UserGuide/SystemProcess.md) |
| How each role uses the screens | [UserGuide/](UserGuide/README.md) |
| Running it on the CSPC server (Docker) | [DockerDeployment.md](DockerDeployment.md) |
| Every setting | `backend/.env.example` (development) and `backend/docker/.env.example` (server) |
| How ink is measured and charged | [InkConsumption.md](InkConsumption.md) |
| SMS through UniSMS | [UniSms.md](UniSms.md) |
| Running the tests | [TestingGuide.md](TestingGuide.md) |
| Every route, to call from Postman | [FabLab.postman_collection.json](FabLab.postman_collection.json): import it in Postman; its overview explains signing in |

Every class in `app/` starts with a comment saying what it is for. When this
guide names a class, its own header has the details.

---

## 1. The stack

- **Laravel 12** on **PHP 8.2**, with **MySQL 8.0** on the server. The tests
  use SQLite in memory.
- **Blade** templates with **Bootstrap 5**, Bootstrap Icons, ApexCharts (the
  dashboard charts) and **Three.js r128** (the 3D studio), all loaded from CDNs.
  There is no front-end build step: `@vite` is used only if
  `public/build/manifest.json` exists, and nothing needs it.
- **Google sign-in** through Laravel Socialite. There are no passwords.
- **Sanctum** guards the signed-in pages (`auth:sanctum`), in its cookie mode.
- **dompdf** (PDFs), **PhpWord** (Word reports), **picqer barcode generator**
  (the slip's barcode), **Flysystem S3** (uploads in a bucket, if switched on).
- **Docker** on the CSPC server: three containers, `fablab-app` (Apache and
  PHP), `fablab-scheduler` (the timed jobs) and `fablab-db` (MySQL).

## 2. Folder layout

Everything is under `backend/`. The repository root holds only the
one-page README for ICTU.

```
backend/
├── app/
│   ├── Console/Commands/   artisan commands: the timed jobs and admin tools (§5.11)
│   ├── Enums/              fixed lists: departments, material units, stock-move reasons
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/      one controller per admin page
│   │   │   ├── Staff/      one per staff page (staff can do less than admins)
│   │   │   ├── Customer/   shop, cart, 3D studio, My Orders, profile, settings
│   │   │   ├── Auth/       Google sign-in, Complete Profile, the code check
│   │   │   ├── Concerns/   code that admin and staff controllers share (traits)
│   │   │   └── Webhooks/   UniSMS delivery receipts
│   │   └── Middleware/     role check, verified-account check, no-store pages
│   ├── Mail/               the transaction slip e-mail
│   ├── Models/             one per table, plus Concerns/ (shared model traits)
│   ├── Notifications/      every bell / e-mail / SMS message, plus the SMS channel
│   ├── Observers/          StockLevelObserver: low- and out-of-stock alerts
│   ├── Providers/          AppServiceProvider: app-wide setup
│   ├── Services/           the business rules: stock, orders, ink, reports
│   └── Support/            small helpers: image links, avatars, Notifier, PDFs
├── bootstrap/app.php       routing, the timed jobs' schedule, middleware aliases
├── config/                 Laravel's settings files, plus fablab.php and sms.php
├── database/
│   ├── migrations/         every change to the tables, in date order
│   └── seeders/            the demo data (./fablab.sh install --demo)
├── docker/                 Dockerfile, compose.yaml, fablab.sh, the server's .env
├── docs/                   this guide and the others listed above
├── public/
│   ├── js/customizer/      the 3D studio's JavaScript (§5.4)
│   ├── gbl/                the 3D models (.glb), 131 MB, built into the image
│   └── img/                logos and icons
├── resources/views/        Blade templates (§2.1)
├── routes/
│   ├── web.php             every page, grouped by role
│   ├── api.php             the UniSMS webhook
│   └── console.php         Laravel's sample command only; the schedule is in bootstrap/app.php
├── storage/app/            uploads, when kept on this server (§5.13)
└── tests/Feature/          the automated tests (§7)
```

### 2.1 Templates

| Folder | What |
| :--- | :--- |
| `resources/views/layout/` | One page frame per role: `admin`, `staff`, `customer`, plus `app` for public pages |
| `resources/views/admin/`, `staff/`, `customer/` | One folder per page, matching the controllers |
| `resources/views/landing/` | The public home page and its parts |
| `resources/views/auth/` | Sign-in, Complete Profile, the code page |
| `resources/views/legal/` | The Privacy Policy |
| `resources/views/emails/` | E-mail bodies |
| `resources/views/partials/` | Pieces several roles share: the bell, order details, the materials panel, the dark theme |
| `resources/views/shared/` | Small shared widgets: the Google sign-in card, badges, the unit picker |

## 3. How a request travels

Take an admin setting the final price of an order, the step that makes it
"Ready for Checkout":

1. **Route.** `routes/web.php` maps `POST /admin/orders/{id}/review` (the Set
   Final Price form) to `Admin\OrderController::review()`, route name
   `admin.orders.review`. The route sits inside the admin group:
   `auth:sanctum` (signed in), `role:admin` (`Middleware\EnsureUserHasRole`)
   and `verified.account` (`Middleware\EnsureAccountVerified`).
2. **Controller.** `review()` checks the form: a price for each line, and how
   to count the ink (none while the No ink switch is on, as it starts; by
   size or measured from the artwork once it is off).
3. **Service.** It asks `Services\OrderStockService` what would run short
   (`shortages()`), then reserves the materials (`reserve()`). Every stock
   change an order causes goes through that one service.
4. **Model.** The order (`Models\Order`) is saved with status `price_set`.
5. **Notification.** `Support\Notifier::customer()` sends
   `Notifications\OrderPriced`: always the bell, plus e-mail and SMS if the
   customer asked for them (`Notifications\Concerns\FollowsUpdateChoice`).
6. **View.** The admin is sent back to the order list
   (`resources/views/admin/order/order.blade.php`) with a message.

Most features follow the same path: **route → controller → service → model,
then a notification and a view**. Controllers stay thin; the rules live in
`app/Services`.

## 4. Roles and access

Every account has a `role` on the `users` table: `customer`, `staff` or
`admin`. `routes/web.php` has one group per role:

| Group | Middleware | Pages |
| :--- | :--- | :--- |
| Admin | `role:admin`, `verified.account` | `/admin/...` |
| Staff | `role:staff,admin`, `verified.account` | `/staff/...` (admins may open them too) |
| Customer | `role:customer`, `verified.account` | `/customer/...` |
| Everyone signed in | `auth:sanctum` | `/notifications/...`, sign-out |
| Public | none | `/`, `/login`, `/privacy-policy`, `/files/...`, `/up` |

`privacy.accepted` (`Middleware\EnsurePrivacyPolicyAccepted`) guards `/` and
`/login/google`: a browser that hasn't accepted the Privacy Policy is shown it
first (§5.1).

`verified.account` keeps out an account that has verified neither its e-mail
nor its phone. Google sign-in verifies the e-mail, so this mostly matters for
accounts made before sign-in became Google-only.

`Middleware\NoStoreWhenSignedIn` tells the browser not to keep signed-in pages,
so pressing Back after signing out shows nothing.

## 5. Modules

Each part below says what it is for, how it works, and where it lives.

### 5.1 Landing page and public catalogue

The home page at `/` is open to everyone. It shows the products for sale
(Available or Out of stock, never counts), contact details from `.env`, and a
sign-in button.

A first visit shows the Privacy Policy instead, with an Accept and continue
button. Accepting opens the page the visitor wanted, and that browser isn't
asked again for a year. Starting a Google sign-in asks the same way.

- `LandingController::index()` → `resources/views/landing/index.blade.php`
- The Privacy Policy gate: `Middleware\EnsurePrivacyPolicyAccepted` (alias
  `privacy.accepted`) sends the visitor to `/privacy-policy`, and
  `PrivacyPolicyController::accept()` sets the `fablab-privacy-accepted`
  cookie. `Support\PrivacyPolicy::UPDATED` is the policy's date. The cookie
  holds it, so moving it when the policy changes asks every browser again.
  Someone signed in counts as having accepted. Tests that open `/` accept
  first (`Tests\Concerns\AcceptsPrivacyPolicy`).
- `Product::forSale()`: the one filter for what the shop sells, shared with
  the customer's shop page.
- Contact settings: `FABLAB_CONTACT_*`, `FABLAB_OFFICE_HOURS`,
  `FABLAB_FACEBOOK_URL` (`config/fablab.php`). Each is hidden while blank.

### 5.2 Sign-in and accounts

Google is the only way in.

1. `/login` (`Auth\AuthController::showLoginForm()`) shows the Google button.
2. `redirectToGoogle()` sends the browser to Google; `handleGoogleCallback()`
   finds or makes the account by its Google e-mail.
3. A new customer may only use an address from `GOOGLE_ALLOWED_DOMAINS`
   (`Support\AllowedEmailDomains`; staff and admins are exempt).
4. On the first sign-in, Complete Profile asks for a phone number
   (`showCompleteProfile()` / `storeCompleteProfile()`), and `/verify-code`
   (`Auth\OtpController`) checks the 6-digit code sent by
   `Support\PhoneVerification`.
5. `/continue` (`continueToIntended()`) returns the user to the page they
   wanted, such as a product they clicked on the landing page.

Staff and admin accounts are made on **Admin → Users**
(`Admin\UserController`: Add User by Google e-mail, the Role button, switching
an account off), or from the server's terminal: `php artisan users:create`
and `php artisan users:set-admin-email` (`./fablab.sh create-user`,
`./fablab.sh set-admin-email`).

Each role's profile pop-up saves through its own `ProfileController` (name,
phone, address, photo).

### 5.3 Shop and cart

- **Shop:** `Customer\ShopController::index()` →
  `resources/views/customer/shop/shop.blade.php`: the catalogue, Quick View,
  and the way into the 3D studio for a customizable product.
- **Cart:** `Customer\CartController`. The cart is kept per user in the
  `cart_items` table (`Models\CartItem`), so it survives signing out and
  changing devices. `add()` checks the size and colour against the stock grid
  (`Services\ProductStockService`: `available()`, `missingChoice()`).
- **Submit for Approval:** `CartController::submit()` turns the cart into an
  order with status `pending`, takes the products off the shelf
  (`ProductStockService::take()`), and notifies staff and admins
  (`NewOrderPlaced`) and the customer (`OrderPlaced`).

A product's stock is a grid of sizes and colours (`Models\ProductVariant`).
The admin and staff product screens save that grid through the
`Concerns\SyncsProductVariants` trait.

### 5.4 The 3D studio (customizer)

Where a customer designs a product in 3D: finishes, text, shapes and logos.

- **Page:** `Customer\CustomizeController::index()` →
  `resources/views/customer/prod-customize/customize-product.blade.php`.
  **My Designs:** `myDesigns()`.
- **Saving:** `save()`, through the `Concerns\SavesCustomDesign` trait. A
  design (`Models\CustomDesign`) keeps:
  - `recipe`: the design as JSON, so the studio can open it again;
  - a snapshot picture;
  - `print_image`: the flat print the studio exports, kept as a file
    (`designs/prints/<id>.png`);
  - `print_zones`: where each panel (front, back, sleeves) sits in that print;
  - `ink_coverage`: how much of each ink the print takes, measured by
    `Services\InkEstimator` when the design is saved.
- **JavaScript,** in `public/js/customizer/`:

  | File | What |
  | :--- | :--- |
  | `state.js` | The studio's shared state: the design's elements and the current choices |
  | `core.js` | Three.js setup: scene, camera, lights, the render loop |
  | `models/*.js` | One loader per product shape (t-shirt, polo, shorts, bag, mug, umbrella): loads its `.glb` from `public/gbl/` and maps its panels |
  | `rendering.js` | Puts the finish (texture image or plain colour) and the customer's elements on the model, through a canvas |
  | `logic.js` | The live price quote, from the admin's Customization Pricing rates |
  | `persistence.js` | Turns the design into the saved recipe and back |
  | `handlers.js` | The buttons and panels, and starting everything up |

- **Finishes** come from the admin: image textures (`Models\Texture`,
  **Admin → Textures**) and plain colours (`Models\Color`, **Admin →
  Colors**), assigned per product (**Admin → Products**).
- **Prices** for design elements are on **Admin → Customization Pricing**
  (`Admin\CustomizationPricingController`, `Models\CustomizationRate`, with each
  option's materials in `Models\CustomizationRateMaterial`).

The studio reads image pixels back from a canvas, which a browser allows only
for images from the same site. That is why image links are root-relative or on
FabLab's own address (`Support\ImageUrl`), never a bucket's (§5.13).

### 5.5 Orders: price, checkout, production

The order's statuses are listed in `Order::STATUSES`. The usual path:

| Step | Who | Code | Status after |
| :--- | :--- | :--- | :--- |
| Submit for Approval | Customer | `Customer\CartController::submit()` | `pending` |
| Set Final Price | Admin | `Admin\OrderController::review()` | `price_set` ("Ready for Checkout") |
| Check Out | Customer | `Customer\OrderController::checkout()` | `approved` (pay at PAXS) or `awaiting_pr` (Purchase Request, §5.6) |
| Decline | Customer | `Customer\OrderController::decline()` → `Services\PricedOrderService::release()` | `cancelled` |
| Record Payment | Admin | `Admin\OrderController::recordPayment()` | unchanged; the receipt number is saved |
| Production | Staff | `Staff\OrderController::updateStatus()` | `processing`, then `ready_for_pickup` or `for_delivery`, then `completed` |
| Cancel | Customer or admin | `Customer\OrderController::cancel()`, `Admin\OrderController::cancel()` | `cancelled` |

- Moving to `processing` uses up the reserved materials
  (`OrderStockService::startProduction()`). Cancelling gives back the products
  (`returnProducts()`) and the materials (`restore()`).
- A customer who never checks out or declines is released by a nightly job
  after `FABLAB_CHECKOUT_DAYS` (§5.11).
- **Order lists** for admin and staff share their filters
  (`Services\OrderList`) and their Export button (`Concerns\ExportsOrders`,
  `Services\Reports\OrdersExport`: PDF, Word or CSV of exactly what is shown).
- **The materials panel** on an order ("what will this take off the shelf")
  is `Concerns\ShowsOrderMaterials` with
  `resources/views/partials/order-materials-panel.blade.php`. It crops each
  panel out of the design's print.
- **The transaction slip** is a PDF (`Support\TransactionSlip`), e-mailed by
  `Mail\OrderReceipt` and downloadable from My Orders (`receipt()`).
- Customers are told about each change (`OrderStatusChanged`, `OrderPriced`,
  `PaymentRecorded`); staff and admins hear what customers did
  (`CustomerOrderUpdate`, `NewOrderPlaced`).

### 5.6 Purchase Request (PR) orders

Offices pay through CSPC procurement instead of at PAXS. Payment method `pr`
(`Order::METHOD_PR`).

1. At checkout the customer picks Purchase Request; the order waits as
   `awaiting_pr` and the customer is told where to file it
   (`FABLAB_PROCUREMENT_EMAIL`).
2. The customer enters the PR number on My Orders
   (`Customer\OrderController::submitPrNumber()`) within
   `FABLAB_PR_DEADLINE_DAYS`. Orders that never get one are cancelled each
   night (`orders:close-expired-prs`, `Services\PurchaseRequestService`).
3. The admin uploads the Notice of Award, which starts production, and later
   the Purchase Order, which marks it for delivery
   (`Admin\OrderController::uploadDocument()`). Admins open them with
   `document()`. They are kept on the private `documents` disk (§5.13).
4. `closePurchaseRequest()` ends a PR order by hand.

PR orders are delivered; PAXS orders are picked up.
`php artisan orders:reseed-pr-demo` puts back the demo PR orders, one per
stage.

### 5.7 Stock and ink

The FabLab keeps stock of three kinds of things. Their stock moves through
services, so each change is checked and, for raw materials, logged.

| Stock | Model | Moved by |
| :--- | :--- | :--- |
| Products (finished goods, by size and colour) | `Product`, `ProductVariant` | `Services\ProductStockService` |
| Raw materials (fabric, ink, transfer sheets…) | `RawMaterial` | `Services\RawMaterialStockService`, the only way allowed. It writes a ledger row for each move (`RawMaterialMovement`, with a reason from `Enums\StockMovementReason`). |
| Textures | `Texture` | `OrderStockService` (orders) and `PurchaseOrderReceiving` (deliveries) |

- **Orders** reserve materials at Set Final Price and use them up at
  production: `Services\OrderStockService`, the only place an order touches
  stock.
- **Ink:** `Services\InkEstimator` works out each ink's share of a design,
  measured from the print or set by size, from the four inks in
  `Models\InkChannel` (rates and by-size amounts on Customization Pricing).
  The review's No ink switch, on until the reviewer turns it off, leaves an
  order's ink out (`orders.ink_basis` `none`, which is also what
  `Order::inkBasis()` gives an order not yet reviewed): `OrderStockService`
  then drops every bottle a channel is linked to, `InkChannel::bottles()`.
  The print medium is `Models\TransferSheet`. See
  [InkConsumption.md](InkConsumption.md).
- **Usage by hand:** the Record Usage form and Usage Log tab on Raw Materials
  (`Concerns\RecordsMaterialUsage`).
- **Alerts:** `Observers\StockLevelObserver` (registered in
  `AppServiceProvider`) raises `LowStockAlert` or `OutOfStockAlert` when an
  item crosses its line. `Support\StockAlerts` writes the banner on admin and
  staff pages; `Services\StockWatch` counts the sidebar badge.
- **Low-stock lines** are re-tuned from last month's use on the 1st of each
  month (`stock:retune-thresholds`, `RetuneLowStockThresholds`).
- **Stock Monitoring / Inventory logs** (`Admin\InventoryController`,
  `Staff\InventoryController`): everything at or below its line, grouped by
  supplier, with a button to start a purchase order.

### 5.8 Purchase orders and suppliers

Buying stock and taking it in, the same for admins and staff.

- `Admin\PurchaseOrderController` and `Staff\PurchaseOrderController`: list,
  create, show, change status, Receive Delivery, Close.
- `Services\PurchaseOrderReceiving` takes in one delivery at a time: how much
  of each line came, at what price, with a note. A PO is
  `partially_delivered` until every line is in. The price paid becomes the
  item's current cost (never its selling price). Raw materials come in as
  Received rows in the Usage Log, and moving the PO back writes a Reversal.
  The controllers share `Concerns\ReceivesPurchaseDeliveries`, which also
  limits status changes: a cancelled PO stays cancelled, and only a PO
  waiting for a delivery can be marked delivered.
- Models: `PurchaseOrder`, `PurchaseOrderItem`, `PurchaseOrderDelivery`,
  `PurchaseOrderDeliveryItem`, `Supplier` (**Admin → Suppliers**).
- A daily job warns about overdue POs (`notifications:check-overdue-pos`,
  `CheckOverduePurchaseOrders`).

### 5.9 Notifications: bell, e-mail, SMS

- **Every notification goes through `Support\Notifier`:**
  `Notifier::staffAndAdmins()` for the team, `Notifier::customer()` for one
  customer. The messages are the classes in `app/Notifications/`.
- **What a customer gets** (`Notifications\Concerns\FollowsUpdateChoice`):
  the bell, unless they turned it off in Settings, plus e-mail and SMS if they
  ticked them at checkout.
- **The bell** (`NotificationController`) asks the server every 30 seconds
  (`/notifications/poll`); there are no websockets.
- **E-mail** is sent while the page loads (nothing is queued). The slip is
  `Mail\OrderReceipt`; the bodies are in `resources/views/emails/`.
- **SMS:** `Notifications\Channels\SmsChannel` → `Services\SmsService`, on the
  driver `SMS_DRIVER` picks (`config/sms.php`: `unisms`, `philsms`,
  `macrodroid`, or `log` for testing). UniSMS reports delivery to
  `POST /api/webhooks/unisms` (`Webhooks\UniSmsWebhookController`).
- **Checks from the terminal:** `php artisan smtp:test <email>`,
  `test:send-receipt <email>`, `test:resend-otp-email <email>`,
  `sms:test <phone>`.

### 5.10 Reports and exports

| Report | Controller | Built by |
| :--- | :--- | :--- |
| Dashboard figures and charts | `Admin\DashboardController`, `Staff\DashboardController` | the controllers (worked out on each visit) |
| Daily Sales (screen, PDF, Word) | `Admin\SalesController`, `Staff\SalesController` | `Services\SalesReport`, `Reports\SalesDocxGenerator` |
| Inventory of Materials (PDF, Word) | `Admin\ReportController` | `Reports\MaterialsDocxGenerator` |
| Machinery & Equipment (PDF, Word) | `Admin\ReportController` | `Reports\EquipmentDocxGenerator` |
| Order lists (PDF, Word, CSV) | `Concerns\ExportsOrders` | `Reports\OrdersExport`, `Reports\OrdersDocxGenerator` |

- Every Word report shares the CSPC letterhead
  (`Reports\Concerns\BuildsLetterhead`). The PDF and Word versions of a report
  read the same figures, so they agree with the screen.
- **Importing** an old Inventory of Materials report:
  `Admin\MaterialsImportController` with `Reports\Import\MaterialsDocxParser`
  (reads the .docx) → `MaterialsImportPlanner` (a plan the admin checks) →
  `MaterialsImportApplier` (writes it).
- The equipment register itself is `Admin\EquipmentController` and
  `Models\Equipment`.

### 5.11 Scheduled jobs

Listed in `bootstrap/app.php` (`withSchedule`). On Docker, `fablab-scheduler`
runs them; on shared hosting, a cron line runs `php artisan schedule:run`.
**Times are UTC**, 8 hours behind Manila.

| UTC | Command | Class | What |
| :--- | :--- | :--- | :--- |
| 00:15 daily | `orders:close-expired-prs` | `CloseExpiredPurchaseRequests` | Cancels PR orders whose PR number never came, and gives back their stock |
| 00:20 daily | `orders:close-unclaimed-prices` | `CloseUnclaimedPrices` | Cancels priced orders never checked out or declined in time |
| 07:00 daily | `notifications:check-overdue-pos` | `CheckOverduePurchaseOrders` | Warns about purchase orders past their delivery date |
| 01:30 on the 1st | `stock:retune-thresholds` | `RetuneLowStockThresholds` | Resets each item's low-stock line from last month's use |

### 5.12 Settings

| Setting | Where it is changed | Where it lives |
| :--- | :--- | :--- |
| Server settings (mail, SMS, Google, deadlines, contact details) | `docker/.env`, then `./fablab.sh restart` | `config/*.php`, FabLab's own in `config/fablab.php` and `config/sms.php` |
| Customization prices, ink rates, by-size ink | Admin → Customization Pricing | `customization_rates`, `ink_channels` tables |
| In-app notifications on or off, per account | Each role's Settings page | the `users` table |
| Categories, colours, textures, suppliers, equipment | Their admin pages | their tables |

Read settings with `config('fablab.checkout_days')` and the like, never with
`env()` outside `config/`. The server caches the config when it starts, and
from then on Laravel stops reading `.env`, so such an `env()` call can come
back empty.

### 5.13 Uploaded files (this server or S3)

Product, raw material and texture images, profile photos and design prints go
to the `uploads` disk; the NOA and PO documents to the private `documents`
disk. `UPLOADS_STORAGE` in `.env` decides where those disks are
(`config/filesystems.php`):

- `local` (the default): `storage/app/public` and `storage/app/private`. The
  web server hands out images from `/storage/...` through the `public/storage`
  link.
- `s3`: the bucket's `public/` and `private/` folders. The bucket stays private;
  `UploadedFileController` passes images through at `/files/...`.

Code never builds an image link by hand: a column holds the file's path, and
`Support\ImageUrl` turns it into the right link (`/storage/...` or
`/files/...`). Models with an image use `Models\Concerns\HasStoredImage`.
`php artisan uploads:copy-to-s3` copies the local files into a bucket. The
steps for switching are in [DockerDeployment.md §12.5](DockerDeployment.md#125-uploads-on-this-server-or-in-an-s3-bucket).

### 5.14 Dark mode

The sun/moon switch (`partials/theme-toggle`) sets `data-bs-theme="dark"` on
the page and remembers it in the browser. `partials/dark-theme.blade.php`
holds the shared dark colours. A page's own `<style>` gives each colour a
`[data-bs-theme="dark"]` twin at the end of the block. **A new view needs its
own dark twins**, in the same palette (the partial's header explains).

## 6. The database

- **Migrations** (`database/migrations/`, 54 of them) build every table. On
  the server they run by themselves when `fablab-app` starts
  (`FABLAB_AUTO_MIGRATE`).
- **Never edit a migration that has run anywhere.** Add a new one.
- An order's `status` is a MySQL `ENUM`. A new status needs a migration that
  changes the ENUM, and the value added to `Order::STATUSES`.
- **Seeders** (`database/seeders/`) fill the demo data: products, materials,
  suppliers, orders at every stage, and the `@fablab.test` demo accounts.
  `./fablab.sh install --demo` uses them.
- Most tables are keyed by their own name (`product_id`, `order_id`), not
  `id`; `users` is the exception. A model's `$primaryKey` says which.

## 7. Tests

```
cd backend
php artisan test
```

About 790 tests in `tests/Feature/`, run against SQLite in memory with the
settings in `phpunit.xml` (no real e-mail, no real SMS). The whole run takes
a minute or two. Each file tests one feature, named after it, such
as `PurchaseRequestOrderTest` or `UploadsStorageTest`. Run one with
`php artisan test --filter=UploadsStorageTest`. See
[TestingGuide.md](TestingGuide.md).

## 8. Changing things safely

- **Run the tests** before and after a change.
- **Stock moves only through the stock services** (§5.7). Never change a
  `stock` or `stock_quantity` column directly: the ledger, the alerts and the
  reservations would drift.
- **Notifications go through `Notifier`** (§5.9), so each person's settings
  are respected.
- **Admin and staff share code** through `app/Http/Controllers/Concerns/`.
  A fix there fixes both roles.
- **Images:** store through `HasStoredImage` or the `uploads` disk, link
  through `ImageUrl`. A new image folder must also go into
  `UploadedFileController::FOLDERS`, or it won't be served from a bucket.
- **Settings:** add the `env()` call to a `config/` file, document the setting
  in both `.env.example` files, and read it with `config()`.
- **New pages** need a route in the right role group (§4), a view in that
  role's folder, and dark-mode twins (§5.14).
- **On the server,** `./fablab.sh update` rebuilds the app from new code and
  runs new migrations; take `./fablab.sh backup` first (DockerDeployment.md).
