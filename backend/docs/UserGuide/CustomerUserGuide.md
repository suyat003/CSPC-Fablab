# Customer User Guide

Everything a customer can do in the FABLAB Inventory Monitoring System: creating an account, browsing, designing your own version of a product, ordering, and following that order until you collect it.

**New here?** The [User Guides hub](README.md) explains how your orders travel through the shop. The short version: you submit an order, an **admin sets the final price**, you **check out** (or decline), then **staff produce it** and tell you when to collect. You'll see each step on your orders page.

| | |
| :--- | :--- |
| You sign in at | `/login`, and land on the Shop |
| Your pages | Shop, Customize, My Designs, Cart, My Orders |
| The other guides | [Staff Guide](StaffUserGuide.md) · [Admin Guide](AdminUserGuide.md) |

---

## 1. Creating your account

The first time you open the site in a browser, it shows the **Privacy Policy** (`/privacy-policy`) first. Read it, then click **Accept and continue** to go on to the home page. That browser isn't asked again for a year, unless the policy changes. Signing in with Google asks for it too, if you haven't accepted it yet.

You don't need an account to look around. The home page (`/`) shows the shop's three most-ordered products, with each one's price, sizes and colours, and whether it's available (not how many are left). A category chip shows that category's top three instead. **Show more** takes you to sign in with Google, and the Shop then lists everything. **Customize** and **Order** on a product ask you to sign in, then take you to that product: the 3D studio, or the Shop with that product open.

There is no sign-up form. Your account is made the first time you sign in with Google:

1. Click **Sign in** on the home page, then **Continue with Google** (`/login`), and pick your **CSPC school account** (`@my.cspc.edu.ph`) or a **Gmail** account (`@gmail.com`). Other Google accounts are turned away; Google shows its account list every time, so you can switch.
2. Your account is made from your Google name, email and photo. Google has already confirmed the email, so there is no code to type for it.
3. You're asked for your **contact number**, so the shop can text you about orders. Save it and type the 6-digit code texted to it (**it expires 10 minutes after it's sent**; **Resend Code** sends a new one), or tap **Skip for now** and add it later in [Profile](#13-profile-and-settings).
4. You land on the Shop, or on the product you picked on the home page before signing in.

Everyone who signs in this way is a **customer**. Staff and admin roles are given by the shop's admin.

The sign-in page says what the FabLab collects and why, and links to the Privacy Policy (`/privacy-policy`), under the Data Privacy Act of 2012.

---

## 2. Signing in

1. Go to `/login` and use **Continue with Google**, with the same Google account as before.
2. You land on the Shop, or back on the product you picked on the home page before signing in.

There is no password to remember or reset: your Google account is your sign-in. Use the same one each time, because a different Google account makes a different FabLab account.

If your account has been **disabled**, sign-in is refused with a message asking you to contact support. Only an admin can restore it ([Admin Guide §15](AdminUserGuide.md#15-user-management)).

---

## 3. Getting around

| Where | What's there |
| :--- | :--- |
| **Shop** | The catalog: search, filter, add to cart |
| **Customize** | The 3D studio for designing your own version of a product |
| **My Designs** | Designs you've saved |
| **Cart** (top bar) | What you've picked, with a live item count |
| **My Orders** | Every order you've placed, and its current status |
| **Bell** (top bar) | Notifications, newest first |
| **Avatar** (top right) | Profile, Settings, Logout |

---

## 4. Browsing the shop

The Shop lists 24 products per page. It shows the same products as the home page, plus how many of each are left.

- **Search** matches a product's name, SKU, or description.
- **Category chips** narrow the list to one category.
- Each card shows the image, name, price, stock state, and a **Customizable** badge where the product supports designing.
- Clicking a card opens a **quick view** with the full description and the add-to-cart controls.

Not every catalog item appears here. A product shows up only if the shop has marked it *active* or *functional* **and** given it a price above zero — so if something you expected is missing, it's being worked on rather than hidden from you ([Admin Guide §7](AdminUserGuide.md#7-products)).

### Adding to the cart

Choose a quantity and click **Add to Cart**. Stock is checked as you do: asking for more than exists returns *"Insufficient stock! Only N left"*, and the cart badge updates when it succeeds.

A garment is stocked per size and colour, so for one of those **Add to Cart** opens the quick view with a **Size** row and a **Colour** row. Pick both; a size or colour with nothing left in the other choice is greyed out, and the stock status shows what is left of exactly that combination. The cart line then shows the size and colour you picked. A mug has no sizes and goes straight in.

---

## 5. Customizing a product

Products marked customizable carry a **Customize Now** button on their shop card, which opens them in the 3D studio (`/customer/customize`). You can also open the studio from the sidebar and pick a product there. Inside you can:

- Pick a **size** — Small, Medium, Large, XL, 2XL, 3XL, 4XL or 5XL. It's recorded on your order and doesn't change the preview; where the shop charges extra for a size, the button shows it.
- Add **text** elements — ₱50 each.
- Add **shapes** — ₱30 each.
- Add **logos** — ₱150 each.
- Switch on **LED lighting** — ₱500.
- Apply a **texture** from the swatches. Textures the shop has assigned to that product appear; where a texture carries a surcharge, the swatch shows it.

The running total updates as you work, and the badge shows how much customization has added on top of the base price.

When you're done:

- **Save Design** keeps it in [My Designs](#6-my-designs) without ordering anything.
- **Add to Cart** saves it *and* puts it in your cart.

The first time you save a brand-new design, staff and admins are notified so they can look at what you've asked for before it reaches production.

The figure the studio shows you is the figure you pay: element fees plus any texture surcharge, on top of the base price. It carries through to your cart, your order, and your receipt unchanged.

---

## 6. My Designs

`/customer/my-designs` lists every design you've saved, newest first, each with its preview image and the product it's based on.

From here you can:

- **Preview** it in 3D.
- **Reopen** it in the studio to keep editing — saving again updates the same design rather than creating a second copy.
- **Add to Cart**.
- **Delete** it. Deleting a design does not affect orders you've already placed with it.

---

## 7. Your cart

- Each line shows the image, name, unit price, quantity, and a remove button.
- Changing the quantity re-checks stock immediately; if the new number exceeds what's available you'll be told and the line stays as it was.
- **The same product with two different designs is two separate lines** — that's deliberate, since they're different things to make.
- Your cart is saved to your account, so it's still there when you sign back in, and it follows you from your phone to a laptop.

---

## 8. Submitting an order and checking out

Ordering takes two steps. You submit your cart for approval, FabLab sets the final price, and then you check out (or decline) at that price.

### Submitting for approval

1. Tick the lines you want to order. You can submit part of your cart and leave the rest.
2. Tick **how we should update you**: **Email** (each update, the final price and your transaction slip go to your email address), **SMS** (a short text at each step, to the phone number on your account), both, or neither. The bell and My Orders show every update whatever you tick. The boxes start as you left them on your last order; a first order starts with Email ticked. With no phone number on your account, SMS is greyed out until you add one in your Profile.
3. Review the preview, then press **Submit for Approval**.
4. The system re-verifies stock for every selected line, creates the order under a number like `ORDR-20260827-0001` (the date it was placed plus that day's sequence), holds the stock for it, and clears just those lines from your cart.
5. The order is **Pending**: FabLab reviews it and sets the final price. You can still cancel it.

If anything sold out between adding and submitting, the whole submission stops with a message naming the product, and nothing is held. Nothing is charged until you check out.

### Checking out

When FabLab has set the final price, the order shows **Ready for Checkout** and you are told in the bell, and by email or text if you ticked them. The final price can differ from the estimate; the notice gives both. You have **7 days** to answer; the order says by when.

1. Open **My Orders** and press **Check Out** on the order.
2. Choose **how you're paying**: **PAXS** or a **Purchase Request** (see below).
3. Say **who the order is for**: **Personal**, or an **Office**. Type the office's name; any office you ordered for before is offered back as you type. A Purchase Request is always filed by an office, so choosing it selects Office for you.
4. Press **Check Out**.

If you don't want it at that price, press **Decline** instead: the order is cancelled, its items go back on the shelf, and nothing is charged. If you do neither by the deadline, the order is cancelled on its own and the items are released; you can submit it again.

### Paying at PAXS

Checking out at PAXS approves the order straight away. Your transaction slip is ready under **View Slip**, and emailed to you if you ticked Email. Present it at PAXS to pay, and keep the official receipt: its number is what you show to collect the order.

### Paying by Purchase Request

For departments buying through CSPC procurement. Checking out on a Purchase Request moves the order to **Awaiting PR**: FabLab isn't allowed to start before procurement has approved the request.

1. File your Purchase Request with **procurement@cspc.edu.ph**, for the final price.
2. When procurement issues your **PR number**, open the order in **My Orders** and press **Enter PR Number**.
3. The order is **Approved**, and FabLab starts on it once the Notice of Award is in.

Your items are held for **7 days** while you do this. If no PR number arrives by the deadline, the order closes on its own and the stock is released. You can also cancel it yourself while it's waiting.

Once approved, a PR order is driven by paperwork rather than by the workshop queue: FabLab uploads the **Notice of Award** to start production, then the **Purchase Order** to send it out. Your order will show **For Delivery** rather than Ready for Pickup — a PR order is delivered, not collected.

---

## 9. Tracking your orders

**My Orders** lists your orders newest first, with their lines and totals. Each one says who it is for — Personal or the office's name — and whether it is paid at **PAXS** or through **Procurement**. Until you check out, it says *Chosen at checkout* instead.

| Status | What it means for you | Who set it |
| :--- | :--- | :--- |
| **Pending** | Submitted, waiting for FabLab to set the final price. You can still cancel | The system, when you submit |
| **Ready for Checkout** | The final price is set. **Check Out** or **Decline** by the date shown | An admin |
| **Awaiting PR** | Checked out on a Purchase Request; enter the PR number when procurement issues it | You, at checkout |
| **Approved** | Accepted. Your transaction slip is under **View Slip** (and emailed to you if you ticked Email) — pay at PAXS with it. A PR order waits here for its Notice of Award | You, at checkout (PAXS), or your PR number |
| **Paid** | Your payment has been recorded. Details shows your **receipt number**, the number to bring when collecting, and production can start | An admin |
| **Processing** | Being made | Staff, or the Notice of Award |
| **Ready for Pickup** | Waiting for you at the shop — go collect it | Staff |
| **For Delivery** | A PR order on its way to your office | The Purchase Order |
| **Completed** | Handed over. Done | Staff |
| **Cancelled** | Not going ahead. The reason is shown on the order, unless you cancelled it yourself | You, an admin, staff, or the deadline |

Click **Details** on any order for the full picture: every line with its design preview, the receipt number (bring it to collect your order), the total, and the transaction slip. On an order Ready for Checkout, Details has the **Check Out** and **Decline** buttons too.

Each change also arrives as a notification, as long as notifications are on in your [Settings](#13-profile-and-settings) — and clicking it opens that order's details straight away. If you ticked **Email** or **SMS** when you submitted, each change is emailed or texted to you as well; **Details** shows which you chose under *Updates via*.

**Hand-off:** the final price is an admin's call — [Admin Guide §4](AdminUserGuide.md#4-reviewing-orders). The production statuses are driven by staff — [Staff Guide §4](StaffUserGuide.md#4-processing-orders).

---

## 10. Cancelling an order

You can cancel while the order is **Pending**, or while it is **Awaiting PR**: click **Cancel** on the order. When it is **Ready for Checkout**, **Decline** does the same. Either way, the stock goes back to the shop immediately.

The shop can also stop an order — at review, or later while it's being made. Either way they must give a reason, which then appears on your order, and you're notified.

So if you need to cancel something that's already **Approved** or further along, contact the shop and ask: they can do it right up until you collect. Once an order is **Completed** it's closed for good.

---

## 11. Your receipt

Every approved order has a **transaction slip**: a PDF carrying the order number as a barcode, your details, the lines, and the total.

- It's **emailed to you automatically** the moment you check out at PAXS, if you ticked **Email** when you submitted.
- You can also open it any time from the order itself — the **View Slip** button on the order card, in the list, and inside the details panel. It opens the PDF in a new tab; print it or save it from there.

The slip is available once the order reaches Approved, and stays available through Processing, Ready for Pickup, and Completed. Pending, Ready for Checkout and cancelled orders have no slip.

---

## 12. Notifications

The **bell** in the top bar carries an unread count and refreshes every 30 seconds. Click it for your ten most recent notifications, or **View all** for the full list (20 per page). A new notification also pops up as a toast in the bottom-right corner of whatever page you are on, for about eight seconds; click it to open the page it refers to. If several arrive at once you get the three newest and one "N more" toast, and a toast is never shown twice.

You'll be notified when FabLab sets the final price of your order (with the date to check out by), and when your order status changes. From the list you can click a notification to open the order it refers to, **mark all as read**, or delete individual items.

To stop in-app notifications, switch them off in Settings. That switch is about the bell only: order emails and texts follow what you ticked when you submitted each order, and the code that confirms your phone number is sent regardless.

---

## 13. Profile and settings

**Avatar → Profile** lets you update:

- Full name, contact number, address.
- Degree, year, and section (optional, for CSPC students).
- Gender and profile photo.

Your email is shown but can't be changed: it is the Google account you sign in with. A new contact number is texted a code; if your current number is verified, it stays on your account until the new one is confirmed.

**Avatar → Settings** holds one switch: **Enable notifications**. Off means no in-app notifications for your account.

**Avatar → Logout** ends the session. Your cart, designs, and orders are all waiting when you come back.

---

## 14. Troubleshooting

**Why does the same product appear twice in my cart?**
Because the two lines carry different designs, or one is customized and the other isn't. Each is made separately.

**My verification code never arrived.**
Use **Resend Code**, and check the number on your Profile. SMS delivery depends on the shop's gateway being configured. You don't need the code to use the shop: tap **Skip for now** and verify the number later from your Profile.

**Why is my order still Pending?**
Every order waits for a human review: an admin sets the final price. You are told when it is set, and then you check out.

**My order was cancelled — why?**
Open the order: a cancellation made by the shop always carries a reason.

**Can I change the quantity after submitting?**
No. Cancel while it's still Pending (or decline it when it is Ready for Checkout) and order again, or ask the shop.

**A product I want isn't in the shop.**
It's either out of the active catalog or has no price set yet. Ask the shop — an admin controls both.
