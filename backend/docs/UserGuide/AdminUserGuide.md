# Admin User Guide

Admins own the catalog, decide which orders go into production, run procurement alongside staff, and produce the reports the shop files.

**Read this first:** the [User Guides hub](README.md) lays out the whole order journey and who touches it. Your decision — approve or reject — is the gate every order passes through, and it's the moment materials are consumed.

| | |
| :--- | :--- |
| You sign in at | `/login`, and land on `/admin/dashboard` |
| Your pages | Dashboard, Orders, Products, Categories, Suppliers, Raw Materials, Textures, Equipment, Inventory, Purchase Orders, Sales, Reports, Users |
| The other guides | [Customer Guide](CustomerUserGuide.md) · [Staff Guide](StaffUserGuide.md) |

---

## 1. Signing in

Sign in at `/login` with **Continue with Google**, using the Google account whose email is on your admin account. There is no password. On a fresh server the first admin account comes from `php artisan users:create --role=admin` (or `./fablab.sh create-user`); after that, admins give roles on the Users page ([§15](#15-user-management)). Nobody can change an account's email on the Users page: if the admin's email has to change, whoever runs the server does it with `./fablab.sh set-admin-email`. The demo data's accounts (`@fablab.test`) can't be signed into.

---

## 2. Where you fit in the workflow

```
Customer submits      YOU                     Customer                    Staff                Customer
  status: pending  →  set the final price  →  checks out or declines  →  processing        →  collects
  product stock down  materials reserved      PAXS: slip emailed         ready_for_pickup     completed
                      customer told           PR: awaits the PR number
```

You are also half of procurement: purchase orders are shared ground with staff, and the two of you see the same inventory watchlist and the same sales numbers.

---

## 3. Dashboard

`/admin/dashboard` is the commercial view of the shop.

| Panel | What it shows |
| :--- | :--- |
| **Revenue** | All-time revenue from **completed** orders, today's from the orders completed today (whenever they were placed), and month-on-month growth by the month orders were placed |
| **Orders** | Orders awaiting review, and month-on-month order growth |
| **Low stock** | A single count across products, raw materials, and textures below threshold |
| **Catalog counters** | Total products, customers, suppliers, and open purchase orders (`draft`, `sent`, `confirmed`, or `partially_delivered`) |
| **New customers** | Sign-ups this month |
| **Stock trend** | The five most-ordered products over the last 30 days, with stock levels worked back from what their orders took on the day each was placed (cancelled orders left out) |
| **Top products** | Best sellers by quantity |

Revenue counts `completed` orders only — an approved order that hasn't been handed over yet is not yet revenue.

---

## 4. Reviewing orders

`/admin/orders` lists every order in the system, newest first, 10 per page. Search by order number, receipt number, customer name, or office; filter by status or by date (today / this week / this month).

Under each customer's email the list shows how the order is paid — a **PAXS** or **Procurement** tag — and who it is for: **Personal**, or the office the customer named at checkout. Until the customer checks out, it says *Chosen at checkout*. The Review and View windows repeat both, and add how the customer asked to be updated: **Email**, **SMS**, **Email + SMS**, or **In-app only**. A customer who says no email arrived may simply not have ticked it.

**Export** downloads the orders the filters are showing — every page of them, not just the one on screen — as a **PDF**, a **Word** document, or a **CSV** for Excel, named `orders-YYYY-MM-DD`. Each row carries the order number, date, customer, who it is for, PAXS or Procurement, the items, the receipt or PR number, the status, and the total; the heading repeats the filters, and the summary gives the count and the value of the orders not cancelled.

**Only `pending` orders carry a Review button.** Customers submit their cart for approval, so a pending order is waiting for you to set its final price; an order placed before prices came first had its payment chosen already, and Review approves it as it always did. Everything else opens read-only, showing the customer, the lines, any customization with its preview, the total, the receipt number recorded at payment, and the cancellation reason if there is one.

### Setting the final price (approving)

Open **Review** and check the lines and any customization — clicking a tailored line's thumbnail opens the design in the same 3D inspector the read-only view uses, so you can turn it round before judging its materials. Correct a unit price under **Price Confirmation** if the job will cost more or less than the estimate. Then press **Set Final Price** (on an older order, **Approve Order**), and in one step the system:

1. Sets the order to `price_set` (**Ready for Checkout**) and gives the customer **7 days** (`FABLAB_CHECKOUT_DAYS`) to check out or decline. An older order goes straight to `approved`.
2. **Reserves raw materials** — for every line, the product's bill of materials × the quantity ordered, plus whatever the design's customization options draw.
3. **Reserves the design's ink and transfer paper.** Nobody types either figure. The review opens with **No ink** switched on, above the materials: the ink bottles stay out of the materials, and approving deducts no ink from raw materials, not even ink in the product's own bill of materials. For an order that does use ink, turn **No ink** off. The ink comes back **By size**, the FabLab's way: each ink is taken to cover its set share of the print area (Customization Pricing → [Sublimation ink](#sublimation-ink)), so the ink follows the product and the ordered size, whatever the design. Switch to **Measured from the artwork** to charge what the print really uses; the figures reload, and the order records which you chose. If you turn No ink on and off again, the ink comes back the way you had chosen. For the measured figures: when the customer saved the design, the studio exported the flat print and the system measured how much of the product's printable area each of the four inks covers, and boxed the artwork on each panel. Approval multiplies the coverage by the printable area and by each ink's rate, and draws the fraction of a transfer sheet the cut piece takes, margin included (see [§8](#8-raw-materials)). The **Materials Required** panel on the review modal shows the working under each line, the print size of every panel, and the panels themselves cropped from the print. Each ink bottle carries its channel's colour swatch, and **Show where the magenta prints** (or cyan, yellow, black) repaints the enlarged print with only that ink, heavier where more goes down, so you can see exactly what a bottle is being charged for; the chips above the print switch between inks and full colour. You can still correct a figure if the artwork in front of you says otherwise. A print too big for the sheet is flagged there, because the printers cannot do it in one piece. A design saved before prints were kept is estimated from its recipe instead, and the panel says so.
4. **Deducts texture stock** — one unit per ordered unit, for designs that use a texture.
5. **Tells the customer the final price**, and the date to check out by: in the bell, plus by email and SMS as they ticked when they submitted. (An older order is emailed its transaction slip instead.)

Product stock was already held when the customer submitted, so this does not touch it again.

The customer then checks out on My Orders, choosing how to pay and who the order is for. At **PAXS** the order becomes `approved` and their transaction slip is emailed, if they ticked Email. On a **Purchase Request** it waits at `awaiting_pr` for the PR number ([below](#purchase-request-orders)). Or they **decline**, which cancels the order and returns its product stock and reserved materials. You get a bell when they check out or decline, and when they cancel an order still pending or awaiting its PR number. A price left unanswered past the deadline is cancelled the same way overnight, and only the customer is told.

Review runs once. An order that has already been reviewed can't be reviewed again — otherwise a second approval would reserve its materials twice.

### Rejecting

Choose **Reject** and write a **reason** — it's required, and the customer reads it on their order. The order becomes `cancelled` and product stock is returned. Materials were never consumed at this point, so there's nothing else to give back.

### If materials are short

Approval is **refused** when the order would take any material or texture below zero. The message names what's short and by how much, for example *"Fabric (needs 6 m, 5 in stock)"*. Restock it — usually via a [purchase order](#12-purchase-orders) — and approve again.

### What to check before approving

- The quantities look sane for the customer and the product.
- Any customization is something the shop can actually produce.
- The finished-goods stock covers it; the materials check is automatic.

### Recording the payment

Checking out at PAXS gives the customer their transaction slip; they take it to **PAXS**, pay, and walk away with an **official receipt**. Nothing moves until you record that.

An approved PAXS order shows **Awaiting payment** under its status and a **Record Payment** button. Open it, type the number on the official receipt, and save. In one step the system:

1. Stores the receipt number on the order and moves it to `paid`.
2. Notifies the customer that the payment was received, with the receipt number, telling them it is what they show to collect the order. It is emailed or texted too, as they chose at checkout.
3. Unlocks the **Process** button for staff — see [Staff Guide §4](StaffUserGuide.md#4-processing-orders). Until this point staff see *Awaiting payment* instead.

A receipt number can only be on one order; the system refuses one that is already recorded elsewhere and names the order it belongs to. If a number was typed wrongly, the pencil beside it in the **Receipt No** column opens the same dialog to correct it. The customer is not notified again for a correction.

Purchase Request orders never come through here — they are paid through procurement, and the Notice of Award is what starts their production ([Purchase Request orders](#purchase-request-orders)).

### Cancelling after approval

Orders that are `price_set` (Ready for Checkout), `approved`, `paid`, `processing`, or `ready_for_pickup` carry a **Cancel** button in the orders list. It asks for a reason, then returns everything the order took — product stock, raw materials, and textures — and notifies the customer.

A `completed` order can't be cancelled: it's already in the customer's hands.

### Purchase Request orders

A customer who checks out on a **Purchase Request** leaves the order at **Awaiting PR** until they enter the number CSPC procurement issued — that number is the only proof the request was approved, and FabLab can't start without it. Its price was set and its materials reserved before checkout, so the number approves it straight away, and you get a bell. (An older order, placed on a PR before prices came first, goes to review when its number lands.)

While it waits, the row shows the PR deadline and a **Close** button. Closing asks for a reason and returns the product stock, and the materials reserved for it. You don't have to: the deadline does the same thing on its own.

Once one is approved, **you** move it through the middle rather than staff, because each document is an approval in effect:

| Upload | On an order that is | Moves it to | Meaning |
| :--- | :--- | :--- | :--- |
| **Notice of Award** | `approved` | `processing` | Production starts |
| **Purchase Order** | `processing` | `for_delivery` | Released for delivery |

The **Upload** button in the orders list always offers whichever document is next; the PO can't jump ahead of the NOA. Files accept PDF or image up to 5 MB, and are stored privately — only admins can open them.

Staff take it from `for_delivery` with the usual **Complete**. A PR order is *delivered*, not collected, so it never passes through `ready_for_pickup`.

**Hand-off:** once a PAXS order is checked out and paid, it goes to staff, who take it through `processing` → `ready_for_pickup` → `completed` ([Staff Guide §4](StaffUserGuide.md#4-processing-orders)). The customer watches the same statuses ([Customer Guide §9](CustomerUserGuide.md#9-tracking-your-orders)).

---

## 5. Categories

`/admin/categories` — create, edit, and delete the categories products are filed under. A category has a name and an optional description.

> **A category with products in it can't be deleted.** The database cascade would take those products *and* the order lines referencing them, so the delete is refused while any product — including soft-deleted ones — is still filed under it. Move them to another category first.

---

## 6. Suppliers

`/admin/suppliers` — name, contact person, email (unique), phone, address.

Suppliers are what tie procurement together: products link to them with an agreed cost, raw materials and textures each name one, and every purchase order belongs to one.

> **A supplier still carrying purchase orders or raw materials can't be deleted** — the cascade would take that history with it. The refusal message says what's blocking. Reassign those first, delete second. (Textures are safe either way: they survive with their supplier field cleared.)

The same protection covers raw materials and textures: neither can be deleted while it appears on a purchase order line, since that would rewrite the purchase history.

---

## 7. Products

`/admin/products` — full control. Search by name, SKU, or brand; filter by category or stock status; page size 10 to 100.

### Creating a product

Required: **name**, **SKU** (unique), **category**, **price**, **stock**, **unit**.
Optional: brand, description, low-stock threshold, the **units on display / sponsored / damaged / consumed** buckets, **department** (Digital Customization Center, Book Production, or Woodworks), **status**, an image (max 2 MB), and the **customizable** flag.

Status decides shop visibility: only **active** or **functional** products with a price above zero appear to customers. *Maintenance* and *broken* keep an item in the catalog but out of the shop.

> **The customizable flag needs a 3D model to go with it.** The studio can only render a **t-shirt**, a **mug**, an **umbrella**, or a **bag**, and it picks which one by looking for that word in the product name. Tick the flag on anything else — an ID lace, a plaque — and the customer opens it as a plain t-shirt carrying that product's name.

Saving takes you straight to supplier assignment, because a product with no supplier can never be pre-filled into a purchase order.

### Suppliers for a product

For each supplier you attach: **cost**, **minimum order quantity**, **lead time in days**, and optionally the **default** flag. Only one supplier can be the default, and the default is what procurement uses — the [inventory watchlist](#11-inventory-watchlist) groups by it and pre-filled POs price against it.

### Textures for a product

Tick the textures a customer may apply to this product in the design studio. If you tick none, the studio offers **every** texture, which is rarely what you want for a physical product.

### Stock by size and colour

A garment is not one figure. Tick **Comes in sizes (S–5XL)** on a product that does — a shirt or a polo, not a mug — and assign it the colours it is stocked in under the palette icon. The product then carries a grid: one cell per size and colour, each with its own stock, and the product's **Stock** field becomes the read-only total of the cells.

- **On a new product.** Tick the switch in **Add New Product** and the Current Stock field becomes one figure per size, S to 5XL; saving creates the cells with those figures. Colours are assigned afterwards.
- **Editing the grid.** Open **Edit** and scroll to **Stock by size and colour**. Type a figure per cell; the total updates as you type. A cell that is new — you have just ticked sizes, or assigned a colour — is greyed until you save, because saving is what creates it. The stock the product had moves into its first cell for you to spread out.
- **Unassigning a colour** or switching sizes off never loses stock: the cells that disappear pour into a cell that remains, of the same colour where there is one.
- **Alerts** fire per cell as well as for the total, and name the cell: *Low stock: White Cotton T-Shirt — Navy Blue · 5XL*.
- **Where the stock moves.** The shop asks the customer for a size and colour before a sized or coloured product goes in the cart; a design from the studio carries its own. Checkout takes from that cell, cancellation gives back to it, and a purchase order line for such a product names the cell a delivery restocks.
- The product list shows the total with a **by size / colour** breakdown under it, low and empty cells highlighted.

### Bill of materials

Edit the product and add raw materials with a **quantity required** per unit. That recipe is what gets deducted when you approve an order. A product with no BOM consumes no materials on approval.

### Printable area

For a customizable product, fill in the **printable area** in square centimetres — the size of the panels a design can be printed on, at size Medium (a shirt with a 30 × 40 cm chest and back is 2400). A design's ink is measured as a fraction of this, and the print size of each panel is worked out from it, so a product with no printable area cannot have its ink or paper measured and its designs fall back to whatever the customization options draw. Garment sizes scale the area by the factor beside each size on **Customization Pricing**. Those factors are 1 out of the box, because a cut transfer is the same size on a Small and a 5XL; raise them only if the shop scales the print with the garment.

### Deleting

Deleting from the product page is a **soft delete**: the row stays, so order history and reports still resolve. Prefer this to any route that hard-deletes.

---

## 8. Raw materials

`/admin/raw-materials` — create, edit, delete. Fields: name, **supplier** (required), cost per unit, stock quantity, low-stock threshold, unit, description, image, the four unit buckets, and department.

Stock falls automatically when you approve orders for products that list the material in their BOM, and rises when a delivery of it is received on a purchase order. Staff can correct the figures ([Staff Guide §8](StaffUserGuide.md#8-raw-materials)).

Raw materials raise a low-stock alert the moment they cross their threshold, the same as products and textures.

### Sublimation ink

The printer's four inks are set up once on **Customization Pricing**, under **Sublimation ink**: which bottle each channel (cyan, magenta, yellow, black) draws from, how many millilitres a square centimetre of solid colour costs, and the **coverage by size**: the share of the print area each ink is taken to cover on a typical print (it starts at cyan 30%, magenta 30%, yellow 25%, black 15%). To calibrate a rate, print a solid square of one colour at a known size, weigh the bottle before and after, and divide. From then on the review works out each designed order's ink: none while **No ink** is on, as it is when the review opens, and once the reviewer turns it off, by size unless they switch to measured from the artwork (see [§4](#4-reviewing-orders)). Nobody types a figure per order.

### Transfer paper

Under **Transfer paper** on the same screen: which raw material the sheets are stocked as, the sheet size (A4, 21 × 29.7 cm, is the largest the printers take) and the margin the cutter leaves around the artwork. Every print is cut from a sheet of this size and pressed onto the product, so an order draws the fraction of a sheet each panel's piece takes — a 4 × 2 inch sticker is about a tenth of an A4 — rather than a fixed count per garment size. Several small prints on one order add up to less than a sheet, which is what the stock figure reflects; correct it under Raw Materials if the cutting wasted more.

---

## 9. Textures

`/admin/textures` — create, edit, delete. A texture is both a finish in the design studio and a stock item.

Fields: name, description, image, supplier, cost per unit, stock quantity, low-stock threshold, unit, the unit buckets, department, and **price modifier** — the surcharge shown on the swatch when a customer selects it, and charged on top of the element fees when they order.

A price modifier applies from the moment you set it, but only to designs added to a cart afterwards. Orders already placed keep the price they were charged.

---

## 10. Equipment

`/admin/equipment` — the fixed-asset register for shop machinery. Nothing here is for sale and nothing carries stock.

Fields: name, brand, property number, date acquired, **cost** (required), **status** (Serviceable, Non-Serviceable, Functional, or Returned to supplier for repair), and notes.

This register is the source for the equipment report in [§14](#14-reports), so keep property numbers and statuses accurate.

---

## 11. Inventory watchlist

`/admin/inventory` shows only what has fallen to or below its low-stock threshold — products, raw materials, and textures together. Filter by search, item type, or stock status (low versus out).

The **Stock Monitoring** link in the sidebar carries a red count of what is on this list — the same number as the Stock Alerts card on the dashboard — and it updates on its own every 30 seconds, as stock moves.

Items are grouped by **default supplier**, and each group offers a straight jump into a pre-filled purchase order ([§12](#12-purchase-orders)).

**Assign default supplier** — the admin-only action here. Anything sitting in the "no supplier" group can't be reordered automatically; assign one and it joins that supplier's group. For a product you must also give the agreed **cost**; for raw materials and textures the supplier is simply set.

Staff see this same watchlist without the assign action ([Staff Guide §6](StaffUserGuide.md#6-inventory-watchlist)).

---

## 12. Purchase orders

`/admin/purchase` — identical in every respect to the staff procurement screens, so the full walkthrough lives in [Staff Guide §10](StaffUserGuide.md#10-purchase-orders). The essentials:

- Every PO is created as a **draft**, numbered `PO-20260804-A1B2`, against one supplier, with lines of products, raw materials, or textures.
- Starting from a supplier group on the watchlist pre-fills the lines from the shortfall, raised to the minimum order quantity.
- `draft` → `sent` → `confirmed`, then **Receive Delivery** as goods arrive: `partially_delivered` until every line is in, then `delivered`. **Close Order** finishes a partially delivered PO whose rest isn't coming. `cancelled` is offered until something arrives.
- **Receiving is what adds stock**, a delivery at a time, with a note, and the unit price paid becomes the item's current cost ([Staff Guide §10](StaffUserGuide.md#receiving-a-delivery)).
- Every status change notifies all staff and admins; POs past their expected delivery date raise an overdue alert.

The overdue alert is a daily 07:00 check and needs Laravel's scheduler running on the server — locally it comes up with `composer dev`, in production it needs the cron entry in [README §12](../../README.md#12-production-deployment-notes). Without it, overdue POs pass silently.

---

## 13. Sales

`/admin/sales` reports **completed** orders. Pick a range — 7 days, 30 days, 90 days, 12 months, all time, or a custom from/to — and you get revenue, order count, average order value, items sold, all-time revenue, a revenue and order chart (daily, switching to monthly beyond about ten weeks), top-selling products, recent sales, and a status breakdown.

**Exporting.** The buttons beside the range picker preview the report, download it as **PDF**, or download it as **DOCX**. Exports carry whatever range is on screen, so the document always matches the figures you were looking at: summary, best sellers, and the period-by-period breakdown.

Staff see the same page, without the export buttons ([Staff Guide §5](StaffUserGuide.md#5-sales)).

---

## 14. Reports

`/admin/reports` — admin-only, and the reason the unit buckets and departments exist. Two reports, each available as an on-screen **PDF preview**, a **PDF download**, and a **DOCX download**.

### Materials report

`/admin/reports/materials` covers products, raw materials, and textures in one document, split into sections by department (Digital Customization Center, Book Production, Woodworks, then Uncategorized). Columns: type, name, unit, on display, sponsored, damaged, consumed, and available.

Filters: item group (all, products, raw materials, or textures), a **last-updated** date range, a name search, and a single department for a per-section export.

Downloads are named `inventory-materials[-department]-YYYY-MM-DD.pdf` / `.docx`.

### Equipment report

`/admin/reports/equipment` lists name, brand, property number, date acquired, cost, and status.

Filters: status, a **date-acquired** range, and a search across name, brand, and property number. Downloads are named `inventory-equipment-YYYY-MM-DD.pdf` / `.docx`.

Both reports render from the same layout in all three formats, so the PDF you file and the DOCX you edit match what you previewed.

---

## 15. User management

`/admin/users` lists every account — admin, staff, and customer — newest first. Search by name, email, or contact number, filter by **role** or **status**, and page through with a selectable page size.

The **Role** column shows each account's role: Administrator, Staff or Customer.

**Add User** makes a staff or admin account before its owner first signs in: their name, the email of their Google account, and the role. There is no password. The row says *Not signed in yet* until their first Google sign-in, which lands them straight in their own pages. Customers are never added here: signing in makes their account.

Customers can sign in only with a CSPC school account (`@my.cspc.edu.ph`) or a Gmail account (`@gmail.com`). Staff and admins can use any Google account, so add a staff member whose account is on another domain with **Add User**: they can't sign in as a customer first. Moving such an account to Customer with **Role** locks it out.

**Role** on a row moves that account to Customer, Staff or Administrator. Use it for someone who signed in before they were given a role, since every new account starts as a customer. It takes effect on their next page, and their orders and history stay with the account. Your own row has no Role button, so the shop can't lose its last admin by accident.

**Disable** locks an account out: sign-in is refused, while all their orders and history stay intact. **Enable** restores access. You cannot disable your own account.

Prefer disabling to deleting: it revokes access without touching order history.

---

## 16. Notifications

The bell refreshes every 30 seconds and holds the ten most recent items; **View all** pages through the rest, 20 at a time. A new notification also pops up as a toast in the bottom-right corner of whatever page you are on, for about eight seconds; click it to open the page it refers to. If several arrive at once you get the three newest and one "N more" toast, and a toast is never shown twice. Stock alerts stand out: amber for low stock, red for out of stock. Admins receive everything staff do:

| Notification | Raised when |
| :--- | :--- |
| **New order placed** | A customer checks out — your cue to review it |
| **New custom design** | A customer saves a brand-new design |
| **New customer registered** | Somebody signs up |
| **Low stock** / **Out of stock** | Any product, raw material, or texture crosses its threshold or hits zero |
| **Purchase order status changed** | Anyone moves a PO |
| **Purchase order overdue** | A sent, confirmed or partially delivered PO passes its expected delivery date |

Click a notification to open the page it refers to; it is marked read on the way. A new order opens All Orders filtered to that order, and a new customer opens Users filtered to them.

Alerts fire on the crossing, not on every movement below the line. The [inventory watchlist](#11-inventory-watchlist) is the standing view of everything currently short.

---

## 17. Profile and settings

**Avatar → Profile**: full name, contact number, address and photo. Your email is shown but can't be changed: it is the Google account you sign in with. There is no password.

**Avatar → Settings**: the **Enable notifications** switch — a personal preference for your own account, not a system-wide setting. Turning it off silences your order and stock alerts, so leave it on.

---

## 18. Routine checklists

**Daily**

1. Clear the review queue — pending orders block staff entirely.
2. Skim the watchlist for anything newly out of stock.
3. Chase overdue purchase orders.

**Weekly**

1. Check that every regularly-reordered item has a default supplier, so POs can be pre-filled.
2. Review the low-stock thresholds on fast movers — a threshold that's too low means you find out too late.
3. Reconcile completed orders against sales.

**Monthly**

1. Export the materials and equipment reports and file the PDFs.
2. Audit physical stock and have staff correct the figures.
3. Review user accounts and disable anyone who has left.

**Habits worth keeping**

- Set a low-stock threshold on every stock item — the watchlist and every alert key off it.
- Give every product a default supplier with an agreed cost and minimum order quantity.
- Soft-delete products rather than deleting the category around them.
- Disable users; don't delete them.
