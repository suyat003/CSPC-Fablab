# Staff User Guide

Staff run the shop day to day: producing the orders admins have approved, keeping stock figures honest, and buying in what runs low.

**Read this first:** the [User Guides hub](README.md) shows the whole order journey. Your part starts *after* an admin approves an order and ends when the customer walks out with it.

| | |
| :--- | :--- |
| You sign in at | `/login`, and land on `/staff/dashboard` |
| Your pages | Dashboard, Orders, Sales, Products, Raw Materials, Textures, Inventory, Purchase Orders |
| The other guides | [Customer Guide](CustomerUserGuide.md) · [Admin Guide](AdminUserGuide.md) |

---

## 1. Signing in

Sign in at `/login` with **Continue with Google**, using the Google account whose email the shop gave the staff role. There is no password. If you signed in before you were given the role, you landed in the shop as a customer: ask an admin to change your role on the Users page, and your next page is the Staff Dashboard.

You land on the Staff Dashboard. If sign-in is refused with an "account has been disabled" message, an admin has to re-enable you ([Admin Guide §15](AdminUserGuide.md#15-user-management)).

---

## 2. Where you fit in the workflow

```
Customer submits     Admin sets the price     Customer             YOU                  Customer
  status: pending  →   materials reserved   →   checks out    →    processing       →   collects
  stock held           customer told            and pays           ready_for_pickup     completed
```

Two things to take from this:

- **You never price or approve orders.** A pending order shows *Awaiting admin* in your list, and one whose price is set shows *Awaiting checkout* until the customer checks out — see [Admin Guide §4](AdminUserGuide.md#4-reviewing-orders).
- **Materials are already reserved before you start.** Setting the price set aside the bill of materials, the design's texture, and the design's transfer paper and ink. The ink is left out if the admin kept **No ink** on, as the review starts: the order then takes no ink at all, and the panel says so. Otherwise it is by size, or measured from the flat print the customer's design produced if the admin chose that, never typed by anyone. The **Materials To Be Consumed** panel on the status modal shows the working under each line, including the print size of every panel so you know what to cut. Your job is to make what was approved and to correct stock figures if the real consumption differed.

---

## 3. Dashboard

`/staff/dashboard` is built around what needs doing today.

| Panel | What it shows |
| :--- | :--- |
| **Pipeline counters** | Pending, processing, ready for pickup, and completed-today counts |
| **Stock alerts** | How many products, raw materials, and textures sit at or below their threshold |
| **Incoming deliveries** | Purchase orders currently `sent`, `confirmed` or `partially_delivered` |
| **Order status breakdown** | Live chart of pending / approved / paid / processing / ready-for-pickup |
| **Daily orders** | Order volume over the last 7 days |
| **Order queue** | The six oldest orders still pending, approved, paid or processing — work down from the top |
| **Critical stock** | The five products closest to (or furthest below) their threshold |

---

## 4. Processing orders

`/staff/orders` lists every order in the system, newest first, 10 per page.

### Finding an order

- **Search** matches the order number, the receipt number, the customer's name, or the office.
- Under each customer's email, a **PAXS** or **Procurement** tag says how the order is paid, next to who it is for: **Personal**, or the office named at checkout. **View** repeats both, and shows how the customer asked to be updated: Email, SMS, both, or in-app only.
- **Filter** by status, or by date (today / this week / this month).
- Status tabs across the top carry live counts.
- **Export** downloads the orders the filters show — every page, not just the one on screen — as PDF, Word, or a CSV for Excel.

### Moving an order forward

Each row offers exactly one forward step, so the pipeline can't be skipped:

| Current status | Button | Becomes |
| :--- | :--- | :--- |
| `pending` | *(none — "Awaiting admin")* | — |
| `price_set` | *(none — "Awaiting checkout")* | — |
| `approved` | — (*Awaiting payment*) | — |
| `paid` | **Process** | `processing` |
| `processing` | **Ready** | `ready_for_pickup` |
| `ready_for_pickup` | **Complete** | `completed` |
| `completed` / `cancelled` | *(none)* | — |

**Moving to Processing requires the order to be paid.** The customer pays at PAXS against their transaction slip, and an admin records the number on the official receipt — see [Admin Guide §4](AdminUserGuide.md#recording-the-payment). Until then the order shows **Awaiting payment** and the Process button is not offered. Recording the receipt moves it to **Paid**, which has its own card on the list, and the confirmation dialog repeats the number so you can check it against the customer's receipt before cutting into stock. The number is searchable, which is how you reconcile at end of day.

**View** opens the full order: customer details, every line, any customization (with its design preview), the total, and the receipt number.

Each change notifies the customer automatically, provided they haven't switched notifications off.

The pipeline is enforced, not just suggested: an order can only take its next step, so nothing skips a stage or moves backwards.

> Cancelling isn't part of the staff screens. If an order has to be stopped, ask an admin — they can reject it at review, or cancel it any time before hand-over, and the stock and materials come back automatically ([Admin Guide §4](AdminUserGuide.md#4-reviewing-orders)).

### Purchase Request orders

Some orders are bought through CSPC procurement instead of PAXS. These run on paperwork, and an admin drives the middle of them — so where you'd normally see a button, you'll see what the order is waiting on:

| Shows | Meaning |
| :--- | :--- |
| **Awaiting PR number** | The customer hasn't returned their PR number yet. Nothing to do. |
| **Awaiting NOA** | An admin needs to upload the Notice of Award to start production. |
| **Awaiting PO** | An admin needs to upload the Purchase Order to release delivery. |

Your one step is at the end: an order at **For Delivery** carries the usual **Complete** button. `for_delivery` is the PR path's version of `ready_for_pickup` — these orders are delivered rather than collected, so they never show as ready for pickup.

**Hand-off:** the customer sees each of these statuses on their orders page and is told when to collect — [Customer Guide §9](CustomerUserGuide.md#9-tracking-your-orders).

---

## 5. Sales

`/staff/sales` reports on **completed** orders only — nothing counts until you've handed it over.

Choose a range (7 days, 30 days, 90 days, 12 months, all time, or a custom from/to) and the page shows revenue, order count, average order value, items sold, all-time revenue, a revenue/orders chart (daily, or monthly for ranges over ~10 weeks), top-selling products, recent sales, and a status breakdown.

It's the same page and the same numbers admins see in [Admin Guide §13](AdminUserGuide.md#13-sales) — they can also export it to PDF or Word from there.

---

## 6. Inventory watchlist

`/staff/inventory` is **not** a full stock list — it shows only what has fallen to or below its low-stock threshold, across all three item types:

- Products (`stock` vs threshold)
- Raw materials (`stock_quantity` vs threshold)
- Textures (`stock_quantity` vs threshold)

Filter by search term, item type, or stock status (low versus completely out). Items are grouped by their **default supplier**, which is what makes the next step quick: pick a supplier group and raise a purchase order for everything in it at once.

Items with no default supplier are grouped separately and can't be pre-filled into a PO. Only an admin can attach one ([Admin Guide §11](AdminUserGuide.md#11-inventory-watchlist)).

The **Inventory logs** link in the sidebar carries a red count of what is on this list, updated on its own every 30 seconds as stock moves.

---

## 7. Products

`/staff/products` — you can **view and edit**, but not create or delete.

A garment is stocked per size and colour. Its **Stock** field is the read-only total of a grid you will find under **Stock by size and colour** in the edit modal: one figure per size and colour, which you can correct cell by cell the same way you correct a single figure. The list shows the total with a **by size / colour** breakdown beneath it, low and empty cells highlighted, and low-stock alerts name the cell — *Navy Blue · 5XL* — not just the product. A purchase order line for such a product asks which cell the delivery is for.

Search by name, SKU, or brand; filter by category or stock status (in stock, low stock, out of stock); page size 10 to 100.

Editing lets you change: name, SKU, category, price, stock, unit, brand, low-stock threshold, description, status, the customizable flag, and the image (max 2 MB).

Not available to you — an admin's job:

- The **units on display / sponsored / damaged / consumed** buckets and the **department**.
- **Suppliers**, **textures**, and the **bill of materials** attached to a product.
- Creating and deleting products.

Use the plain **stock** field to correct counts after a physical audit. Dropping a product's stock to or below its threshold raises a Low stock notification for every staff member and admin; hitting zero raises an Out of stock one.

---

## 8. Raw materials

`/staff/raw-materials` — view and edit. Search matches name, description, unit, or supplier name.

Editable: name, supplier, cost per unit, stock quantity, low-stock threshold, unit, description.

Raw materials are consumed automatically when an admin approves an order that contains a product with a bill of materials — the quantity per unit times the quantity ordered. Sublimation ink and transfer paper are the exception: for a designed item both are measured from the artwork — ink as coverage × the product's printable area × the ink's rate, paper as the fraction of a sheet the cut piece takes — and **Customization Pricing** shows the rates and the sheet. If the shop floor used more or less than the figure says, correct the stock figure here.

---

## 9. Textures

`/staff/textures` — view and edit. Textures are two things at once: a finish a customer can apply in the design studio, and a stock item you buy and consume.

Editable: name, description, image, supplier, cost per unit, stock quantity, low-stock threshold, unit, and **price modifier** (the surcharge added when a customer picks this texture).

One unit of texture stock is deducted per ordered unit when an admin approves an order whose design uses it.

---

## 10. Purchase orders

`/staff/purchase` — the full procurement workflow. Staff and admins have identical powers here.

### The list

Every PO with its number, supplier, total cost, status, and expected delivery date. Search by PO number or supplier name; filter by status or date; status tabs carry counts.

### Adding one

1. Click **Add PO**.
2. Pick the **supplier**.
3. Add **lines**. Each line is one product, raw material, or texture, with a quantity and a cost per unit. The item picker is restricted to things that supplier actually provides.
4. Optionally set an **expected delivery date** — this is what the overdue alert watches.
5. Save. The PO is created as a **draft**, numbered `PO-20260804-A1B2` (date plus a random suffix), with the total cost calculated for you.

**The shortcut worth knowing:** starting from the [inventory watchlist](#6-inventory-watchlist) and choosing a supplier pre-fills the lines with everything of theirs that's short — quantity set to the shortfall, raised to the supplier's minimum order quantity where one is set, priced at the agreed cost. Check the numbers, then save.

### Moving it along

| Set to | When | Effect |
| :--- | :--- | :--- |
| `sent` | You've emailed or phoned the order through | None |
| `confirmed` | The supplier acknowledged it | None |
| `cancelled` | It's not happening. Offered until something arrives | None |

### Receiving a delivery

When goods arrive, open the PO and press **Receive Delivery** (on a sent, confirmed or partially delivered PO). For each line, enter how much **arrived now** and the **unit price** the supplier charged this time. Each line starts at what is still to come, so a complete delivery is one click; for a short one, lower the lines that came short, or set them to 0. Add a **note** worth keeping, such as "3 rolls short, the rest next week", then press **Receive Delivery**:

- What arrived is **added to stock** straight away. A product is counted in whole units; a material or texture can come in fractions (12.5 m).
- The unit price paid becomes the item's **current cost**: a raw material's or texture's cost per unit, or this supplier's cost for a product, never the price the shop sells it at. Whatever is still to come is expected at that price, and the PO total follows.
- While anything is still to come, the PO is **Partially Delivered**: receive the rest the same way when it comes. Once every line is in, it is **Delivered**.

The PO page shows a **Received** column (complete, still to come, or short) and a **Deliveries** card listing each delivery: when, who received it, what came at what price, and the note.

**If the rest isn't coming,** press **Close Order** on the partially delivered PO and say why. It becomes Delivered with what arrived, its total becomes what that cost, and nothing more is added to stock.

Receive only what is in front of you: receiving is what puts the stock in. Every status change notifies all staff and admins, so the whole team sees a delivery land.

**Overdue POs:** a daily check flags anything still `sent`, `confirmed` or `partially_delivered` past its expected delivery date and notifies the team once per PO — your cue to chase the supplier.

---

## 11. Notifications

The bell refreshes every 30 seconds and holds your ten most recent items; **View all** opens the full list, 20 per page. A new notification also pops up as a toast in the bottom-right corner of whatever page you are on, for about eight seconds; click it to open the page it refers to. If several arrive at once you get the three newest and one "N more" toast, and a toast is never shown twice. Stock alerts stand out: amber for low stock, red for out of stock. As staff you receive:

| Notification | Raised when |
| :--- | :--- |
| **New order placed** | A customer checks out |
| **New custom design** | A customer saves a brand-new design |
| **New customer registered** | Somebody signs up |
| **Low stock** / **Out of stock** | Any product, raw material, or texture crosses its threshold or hits zero |
| **Purchase order status changed** | Anyone moves a PO |
| **Purchase order overdue** | A sent, confirmed or partially delivered PO passes its expected delivery date |

Click any notification to jump to the page it refers to — a new order opens the order list filtered to that order — and it is marked read on the way. Mark all as read, or delete items individually.

Alerts fire on the crossing, not on every movement below the line, so a shortage tells you once rather than on repeat. The [inventory watchlist](#6-inventory-watchlist) is the standing view of everything currently short.

---

## 12. Profile and settings

**Avatar → Profile**: full name, contact number, address and photo. Your email is shown but can't be changed: it is the Google account you sign in with. Changes apply immediately.

**Avatar → Settings**: the **Enable notifications** switch. Turning it off silences in-app notifications for your account — including stock alerts, so leave it on unless you have a reason.

**Avatar → Logout** ends your session.

---

## 13. What only an admin can do

| Task | Where it lives |
| :--- | :--- |
| Approve or reject orders | [Admin §4](AdminUserGuide.md#4-reviewing-orders) |
| Create or delete products, raw materials, textures | [Admin §7](AdminUserGuide.md#7-products) |
| Categories, suppliers, equipment | [Admin §5](AdminUserGuide.md#5-categories), [§6](AdminUserGuide.md#6-suppliers), [§10](AdminUserGuide.md#10-equipment) |
| Attach suppliers, textures, or a bill of materials to a product | [Admin §7](AdminUserGuide.md#7-products) |
| Edit product unit buckets and department | [Admin §7](AdminUserGuide.md#7-products) |
| Assign a default supplier from the watchlist | [Admin §11](AdminUserGuide.md#11-inventory-watchlist) |
| Export materials and equipment reports | [Admin §14](AdminUserGuide.md#14-reports) |
| Enable or disable user accounts | [Admin §15](AdminUserGuide.md#15-user-management) |

If you need any of these, ask an admin.
