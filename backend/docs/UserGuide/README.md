# FABLAB User Guides

This folder holds the three role guides for the FABLAB Inventory Monitoring System. Start here: this page explains how the roles fit together, then sends you to your guide.

| Guide | Who it's for | Signs in at |
| :--- | :--- | :--- |
| [Customer Guide](CustomerUserGuide.md) | Anyone buying or customizing a product | `/customer/shop` |
| [Staff Guide](StaffUserGuide.md) | The people who fulfil orders and run procurement | `/staff/dashboard` |
| [Admin Guide](AdminUserGuide.md) | The people who own the catalog, approve orders, and report | `/admin/dashboard` |

There is a fourth document that cuts across all three: the **[System Process Guide](SystemProcess.md)** walks every process in the order you actually have to do them — categories before products, suppliers before raw materials, checkout before review before production — and ends with a chapter-by-chapter script for recording a demo or training video.

The three guides describe one shared system, so they cross-reference each other constantly. When a section ends with a **Hand-off** note, it tells you which role picks the work up next and links to the exact section they'll be reading.

Related documents: the [README](../../README.md) (installing and running the app) and the [Testing Guide](../TestingGuide.md) (running the JMeter load test and the OWASP ZAP security scan).

---

## 1. What the system does

FABLAB is a small production shop. The system covers four jobs:

1. **Selling** — a catalog of products, some of which a customer can customize in a 3D studio before buying.
2. **Order fulfilment** — every order passes through an admin review, then a staff production queue, until the customer collects it.
3. **Inventory** — stock is tracked for three kinds of item (products, raw materials, textures) plus a fixed-asset register for equipment.
4. **Procurement and reporting** — purchase orders restock what runs low, and admins export inventory and equipment reports as PDF or DOCX.

---

## 2. The three roles

| | Customer | Staff | Admin |
| :--- | :--- | :--- | :--- |
| Browse and buy | Yes | — | — |
| Customize designs | Yes | — | — |
| Approve or reject an order | — | — | **Yes** |
| Move an order through production | — | **Yes** | — |
| Edit catalog items | — | Edit only | Create, edit, delete |
| Add purchase orders | — | Yes | Yes |
| Reports and user management | — | — | **Yes** |

The full breakdown is in [Who can do what](#10-who-can-do-what).

---

## 3. Accounts, sign-in, and verification

**Everyone signs in with Google, and only with Google.** There is no sign-up form and no password. Customers must use a CSPC school account (`@my.cspc.edu.ph`) or a Gmail account (`@gmail.com`), the list in the server's `GOOGLE_ALLOWED_DOMAINS`; any other Google account is turned away. Staff and admins can use any Google account. The first time someone continues with Google, a **customer** account is made from their Google name, email and photo, already verified because Google has confirmed the email. They are then asked for a mobile number (they can skip it), which is confirmed with a 6-digit code by SMS. Every later sign-in finds the account by that Google email, so the email can't be changed on the Profile. The sign-in page says what the FabLab collects and links to the Privacy Policy (`/privacy-policy`).

A browser that opens the site for the first time is shown the Privacy Policy before the home page, and its **Accept and continue** button opens the home page. Starting a Google sign-in needs it accepted too. The browser is asked again after a year, or when the policy's date changes.

Staff and admin accounts get their role from an admin on the Users page: **Add User** with the email of the person's Google account before their first sign-in, or **Role** on an account that has already signed in ([Admin Guide §15](AdminUserGuide.md#15-user-management)). On a fresh server the first admin comes from `php artisan users:create`.

After sign-in, the system routes each role to its own landing page: customers to the shop, staff to `/staff/dashboard`, admins to `/admin/dashboard`. Someone who opened a page before signing in, such as **Customize** or **Order** on the home page's catalog, is taken back to that page instead, after the phone step on a first sign-in.

An account whose status is `disabled` cannot sign in at all. Only an admin can disable or re-enable an account — see [Admin Guide §15](AdminUserGuide.md#15-user-management).

Details per role: [Customer §1](CustomerUserGuide.md#1-creating-your-account) · [Staff §1](StaffUserGuide.md#1-signing-in) · [Admin §1](AdminUserGuide.md#1-signing-in).

---

## 4. Lifecycle of an order

This is the single most important flow in the system, and all three roles touch it.

```mermaid
flowchart TD
    A["Customer submits for approval<br/>status: pending<br/>stock held"] --> B{"Admin reviews"}
    B -- "Set final price" --> P["status: price_set (Ready for Checkout)<br/>materials reserved<br/>customer told"]
    B -- "Reject + reason" --> X["status: cancelled<br/>product stock returned"]
    P -- "Check out at PAXS" --> C["status: approved<br/>slip emailed"]
    P -- "Decline, or 7 days pass" --> X
    C --> C2["Admin: records payment<br/>status: paid"]
    C2 --> D["Staff: processing"]
    D --> E["Staff: ready_for_pickup"]
    E --> F["Staff: completed"]
    A -. "customer may cancel<br/>while still pending" .-> X
```

Step by step, with who does what:

| # | Step | Role | Where | Result |
| :-- | :--- | :--- | :--- | :--- |
| 1 | Submit for approval | Customer | [Customer §8](CustomerUserGuide.md#8-submitting-an-order-and-checking-out) | Order created as `pending` at the estimate; **product stock is held immediately**; staff and admins are notified |
| 2 | Set the final price | Admin | [Admin §4](AdminUserGuide.md#4-reviewing-orders) | `price_set` (raw materials and textures reserved; the customer is told the price by the bell, email or SMS, with 7 days to check out) or `cancelled` with a reason (stock returned) |
| 2b | Check out | Customer | [Customer §8](CustomerUserGuide.md#checking-out) | PAXS: `approved`, transaction slip emailed if the customer ticked Email. A Purchase Request: `awaiting_pr` until its number. Or **Decline**: `cancelled`, everything returned (so too after 7 days unanswered) |
| 3 | Record the payment | Admin | [Admin §4](AdminUserGuide.md#recording-the-payment) | `paid` — the PAXS receipt number is on the order and the customer is told it is the number to bring |
| 3b | Prepare it | Staff | [Staff §4](StaffUserGuide.md#4-processing-orders) | `processing` — offered only once the payment is recorded |
| 4 | Set it aside | Staff | [Staff §4](StaffUserGuide.md#4-processing-orders) | `ready_for_pickup`; the customer is notified to collect |
| 5 | Hand it over | Staff | [Staff §4](StaffUserGuide.md#4-processing-orders) | `completed`; the order now counts towards Sales |

The customer sees every one of these transitions on their orders page and, if their notifications are on, as a notification — see [Customer §9](CustomerUserGuide.md#9-tracking-your-orders).

---

## 5. Lifecycle of a restock

Procurement is shared: staff and admins have identical purchase-order powers.

| # | Step | Role | Where |
| :-- | :--- | :--- | :--- |
| 1 | Something drops to or below its low-stock threshold | — | Products also raise a Low stock notification automatically |
| 2 | Check the inventory watchlist, grouped by default supplier | Staff or Admin | [Staff §6](StaffUserGuide.md#6-inventory-watchlist) · [Admin §11](AdminUserGuide.md#11-inventory-watchlist) |
| 3 | Add a PO for that supplier — lines are pre-filled from the shortfall | Staff or Admin | [Staff §10](StaffUserGuide.md#10-purchase-orders) · [Admin §12](AdminUserGuide.md#12-purchase-orders) |
| 4 | Send it to the supplier, then mark it `confirmed` when they agree | Staff or Admin | same |
| 5 | **Receive Delivery** as the goods arrive — **this is what puts stock back in**, at the price paid. A short delivery leaves the PO partially delivered until the rest comes, or it is closed | Staff or Admin | same |

If an item has no default supplier, it can't be pre-filled into a PO. Admins can set one straight from the watchlist — [Admin §11](AdminUserGuide.md#11-inventory-watchlist).

---

## 6. Order status reference

| Status | Set by | What it means | Stock effect |
| :--- | :--- | :--- | :--- |
| `pending` | The system, when the customer submits | Waiting for an admin to set the final price | Product stock already held |
| `price_set` | Admin review | **Ready for Checkout**: the final price is set; the customer checks out or declines within 7 days | Raw materials and textures reserved; the customer is told the price |
| `awaiting_pr` | The customer, checking out on a Purchase Request | Waiting for the PR number | None |
| `approved` | The customer checking out at PAXS, a PR number, or (for older orders) admin review | Accepted; waiting for the customer to pay at PAXS, or for a PR order's Notice of Award | Slip emailed to the customer (PAXS) |
| `paid` | Admin records the receipt | Paid; queued for staff to start | None — the customer is emailed the receipt number to bring |
| `processing` | Staff | Being made; only reachable once the admin has recorded the payment | None |
| `ready_for_pickup` | Staff | Waiting for the customer to collect | None |
| `completed` | Staff | Handed over; counts as a sale | None |
| `cancelled` | Customer (while `pending` or `awaiting_pr`, or declining at `price_set`), Admin (rejecting at review, or cancelling any time before hand-over), or the deadline (an unanswered price or a missing PR number) | Order is dead | Everything it took is returned: product stock, and materials and textures if its price had been set |

Three limits worth knowing:

- Staff cannot set the price or approve — those happen only in the admin review screen and at the customer's checkout.
- **Staff advance one step at a time.** `approved` → `processing` → `ready_for_pickup` → `completed`, no skipping and no going back.
- **A completed order cannot be cancelled.** Up to hand-over an admin can cancel and the stock comes back; once it's `completed`, it's closed.

---

## 7. Purchase order status reference

| Status | What it means | Stock effect |
| :--- | :--- | :--- |
| `draft` | Created but not yet sent. Every new PO starts here | None |
| `sent` | Transmitted to the supplier (by email or phone, outside the system) | None |
| `confirmed` | The supplier has acknowledged it | None |
| `partially_delivered` | Some of it arrived; the rest is still to come | What each delivery brought is added as it is received |
| `delivered` | Everything arrived, or the rest was given up on (**Close Order**) | The same, delivery by delivery |
| `cancelled` | Abandoned, before anything arrived | None |

PO numbers look like `PO-20260804-A1B2`. Any status change notifies all staff and admins. The unit price paid on a delivery becomes the item's current cost ([Staff §10](StaffUserGuide.md#receiving-a-delivery)).

---

## 8. How stock moves

Three item types carry stock, and each has a low-stock threshold:

| Item type | Stock field | Where it's edited |
| :--- | :--- | :--- |
| Product | `stock`, plus on-display / sponsored / damaged / consumed buckets | Admin (all fields), Staff (main stock only) |
| Raw material | `stock_quantity` | Admin and Staff |
| Texture | `stock_quantity` | Admin and Staff |

Every automatic movement in the system:

| Event | Effect |
| :--- | :--- |
| Customer checks out | Product stock **down** |
| Customer cancels a pending order | Product stock **up** |
| Admin approves an order | Raw materials **down** (by the product's bill of materials × quantity) and the design's texture **down**. Approval is **refused** if that would take anything below zero |
| Admin rejects an order at review | Product stock **up** (materials were never consumed) |
| Admin cancels an approved, processing, or ready order | Product stock **up**, materials and textures **up** |
| A delivery received on a PO | What arrived — product, material, or texture — **up** |

Manual edits to any stock figure are always allowed for staff and admins; use them to correct counts after a physical audit.

Low-stock and out-of-stock notifications fire for **products, raw materials, and textures** alike, but only at the moment stock crosses the line — not on every movement while it's already below.

---

## 9. Notification reference

The bell in the top bar polls every 30 seconds, and again whenever you come back to the tab, and shows the ten most recent items; the full page at `/notifications` pages through them 20 at a time. Anything that arrived since you last looked also pops up as a toast on whatever page you are on, for every role — red for out of stock, amber for low stock. Every role has a personal on/off switch in Settings — turning it off stops all in-app notifications for that account.

| Event | Goes to | Links to |
| :--- | :--- | :--- |
| New order submitted | Staff + Admins | Their orders list, filtered to that order |
| Customer checked out, declined, entered a PR number, or cancelled | Staff + Admins | Their orders list, filtered to that order |
| Final price set (with the date to check out by) | The customer who owns it | That order's details on their orders page |
| New custom design saved | Staff + Admins | Their dashboard |
| New customer registered | Staff + Admins | The Users list filtered to that customer (admins); the dashboard (staff) |
| Order status changed | The customer who owns it | That order's details on their orders page |
| Low stock / Out of stock | Staff + Admins | The inventory watchlist |
| Purchase order status changed | Staff + Admins | That PO |
| Purchase order overdue | Staff + Admins | That PO |

Clicking a notification marks it read and opens its page on whichever address you are signed in on.

The overdue check runs daily at 07:00 and flags POs still `sent`, `confirmed` or `partially_delivered` past their expected delivery date, once each. It needs Laravel's scheduler running on the server — see [README §8](../../README.md#8-run-the-app).

---

## 10. Who can do what

| Area | Customer | Staff | Admin |
| :--- | :--- | :--- | :--- |
| Shop, cart, submitting for approval, checkout | Full | — | — |
| Customization studio, My Designs | Full | — | — |
| Own orders (view, check out or decline at the final price, cancel while pending or awaiting its PR number, receipt) | Full | — | — |
| All orders — list and filter | — | Yes | Yes |
| Order review (set the final price / approve / reject) | — | — | **Yes** |
| Order production statuses | — | **Yes** | — |
| Products | — | Edit | Create, edit, delete, plus suppliers, textures, bill of materials |
| Raw materials, Textures | — | Edit | Create, edit, delete |
| Categories, Suppliers, Equipment | — | — | Create, edit, delete |
| Inventory watchlist | — | View | View, plus assign default supplier |
| Purchase orders | — | Full | Full |
| Sales | — | Yes | Yes |
| Reports (PDF / DOCX) | — | — | **Yes** |
| User accounts | — | — | **Yes** |
| Own profile and notification setting | Yes | Yes | Yes |

Each role is confined to its own area: a customer who lands on an admin or staff page is sent back to the shop, and staff are turned away from everything under `/admin`. The one crossing is deliberate — **admins may also use the staff screens**, because order fulfilment lives only there, so a shop with no staff on duty can still finish an order.

---

## 11. Pricing rules

A product's price is its base price. Customizing it adds fixed fees:

| Add-on | Fee |
| :--- | :--- |
| Each text element | ₱50 |
| Each shape | ₱30 |
| Each logo | ₱150 |
| LED lighting | ₱500 |

Textures can carry their own surcharge (`price_modifier`), which the studio shows on each swatch and which is added on top of the element fees.

The price is worked out from the saved design, so the studio's live quote, the cart, My Designs, and the order line all agree. The order total is the sum of each line's price × quantity, fixed at the moment of checkout — later catalog price changes never rewrite an existing order.

---

## 12. Glossary

| Term | Meaning |
| :--- | :--- |
| **BOM (bill of materials)** | The raw materials, and how much of each, that one unit of a product consumes. Deducted when an admin approves an order |
| **Default supplier** | The supplier used to pre-fill purchase orders for an item. Only one per item |
| **Department** | One of Digital Customization Center, Book Production, or Woodworks. Groups items in the materials report |
| **Design (recipe)** | A saved customization: base style, texture, and the text/shape/logo elements placed on it |
| **Low-stock threshold** | The level at or below which an item appears on the inventory watchlist |
| **Receipt number** | The number on the PAXS official receipt, recorded by an admin once the customer has paid; it lets staff start production and is what the customer shows to collect the order |
| **Transaction slip** | The PDF receipt, carrying a barcode of the order number, emailed on approval (when the customer ticked Email at checkout) and always downloadable by the customer |
