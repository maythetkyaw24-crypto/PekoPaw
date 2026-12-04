# Peko Paw – Pet Care & Pet Hotel (Laravel 12)

A cat & dog care website with a full **customer side** and an **admin panel**:

- **Shop**: food, toys, grooming and health products. Flow: cart → invoice → address → pay in full.
- **Spa**: pick your pet, then a package plus optional add-ons, then a date and time. You pay a 30% deposit online.
- **Pet Hotel**: room types, a stay calendar showing free rooms per night, one or more pets per room. You pay a 30% deposit online.
- **My account**: dashboard, order history (orders / spa / hotel), receipts and booking tokens, cancel booking, return request, profile and password, pets, addresses, notifications.
- **Admin panel**: built from the 5 admin flowcharts (products & stock, orders, bookings & token check-in, users & pets, reports).

> **v3 changes** – see section 6: two roles only (user / admin), no NRC, no slot tables (availability is computed from
> overlapping bookings), stand-alone add-on services, strong passwords with show/hide eye, working password reset,
> phone numbers max 11 digits, header notification bell, clickable back-only booking steppers and a redesigned admin sidebar.

Theme: **Luxury Orange**, taken from the home page design. Colours are orange `#E8731F`, cream and cocoa. Headings use Playfair Display and body text uses Poppins. It's plain CSS in `public/css/peko.css` (customer) and `app.css` + `admin.css` (admin), so there's no Node build.

---

## 1. Install

Requirements: PHP 8.4+ (the bundled `vendor` / `composer.lock` need it), Composer 2, MySQL 8 / MariaDB 10.6+ / TiDB.

```bash
cd pet-paradise
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Set `DB_HOST / DB_DATABASE / DB_USERNAME / DB_PASSWORD` in `.env`. Put the password in quotes if it contains `#`. Then choose **one** of these:

| Option | Command | You get |
|---|---|---|
| A. Full demo (recommended) | import `database/pet_paradise.sql` (phpMyAdmin → Import, or `mysql -u root -p < database/pet_paradise.sql`) | 26 tables + everything below: orders, bookings, tokens, payments, notifications |
| B. Clean demo | `php artisan migrate:fresh --seed` | same 26 tables; accounts, products, spa, rooms (no order/booking history) |

> Updating from the previous version: the schema changed (slot tables dropped, bookings columns changed, roles changed),
> so **re-import `database/pet_paradise.sql`** (it drops and recreates every table) or run `php artisan migrate:fresh --seed`.
> Both delete the old data.

```bash
php artisan storage:link
php artisan optimize:clear
php artisan serve             # http://localhost:8000
```

### Demo logins (password for all: `Peko@2026`)

| Role | Email | Phone login |
|---|---|---|
| **user** (customer side) | **customer@pekopaw.test** | 09111222333 |
| **admin** | admin@pekopaw.test | 09111111111 |

The SQL file adds more customers, e.g. aungmin@example.com, hninsi@example.com, zawlin@example.com, eiphyu@example.com and kyawsoe@example.com. Their password is also `Peko@2026`.

The demo customer **Saw Demo** has:
- pets Max, Luna and Coco
- Home and Office addresses
- 3 items in the cart
- orders that are completed, delivered and packed
- a spa booking that is confirmed (+ add-on)
- a spa booking that is in service today
- a hotel stay that is confirmed (Max & Coco, Garden Suite)
- a completed hotel stay
- notifications

Admins are sent to `/admin` after login. Users (customers) are sent to `/dashboard`. Only `role = admin` can open `/admin`.

### Updating an existing install

Copy the new files over the project and keep your own `.env`. Then either:
- run `php artisan migrate` (adds `booking_items` and `booking_pets`), or
- re-import `database/pet_paradise.sql` (resets to the fresh Peko Paw demo).

Finally run `php artisan optimize:clear`.

---

## 2. User side – follows the User System Flowchart

| # | Screen (wireframe) | URL / route | View |
|---|---|---|---|
| 01 | Home | `/` `home` | home |
| 02 | Login (email **or** phone) | `/login` | auth/login |
| 03 | Register → add first pet | `/register` | auth/register |
| 04 | Forgot password | `/forgot-password` | auth/forgot |
| 05 | Dashboard (upcoming bookings, recent orders, pets) | `/dashboard` | account/dashboard |
| 06 | Shop (category, pet, price, sort, search) | `/shop` | shop/index |
| 07 | Product detail (qty, add to cart / buy now, reviews) | `/shop/{product}` | shop/show |
| 08 | Cart | `/cart` | cart/index |
| 09 | Checkout 1: Invoice | `/checkout/invoice` | checkout/invoice |
| 10 | Checkout 2: Address (saved or new) | `/checkout/address` | checkout/address |
| 11 | Checkout 3: Payment method (KBZPay / AYA Pay / Visa) | `/checkout/payment` | checkout/payment |
| 12 | Payment gateway (success / failed → retry / cancel) | `/pay/{payment}` | payments/gateway |
| 13 | Order receipt + status timeline + return request | `/orders/{order}` | orders/receipt |
| 14 | Spa 1: Choose pet | `/spa` | spa/pet |
| 15 | Spa 2: Package + add-ons (live summary) | `/spa/services` | spa/services |
| 16 | Spa 3: Date & time (calendar, free times) | `/spa/date-time` | spa/datetime |
| 17 | Pet Hotel: Room types | `/hotel` | hotel/index |
| 18 | Hotel stay: calendar (free rooms per night), pets | `/hotel/{roomType}/stay` | hotel/stay |
| 19 | Booking: 30% deposit | `/bookings/{booking}/deposit` | bookings/deposit |
| 20 | Booking receipt + token (`PP-XXXXXX`) | `/bookings/{booking}` | bookings/show |
| 21 | Cancel booking (free ≥48h before, otherwise deposit kept) | `/bookings/{booking}/cancel` | bookings/cancel |
| 22 | Order history: Orders / Spa / Hotel tabs + status filter | `/order-history` | account/history |
| 23 | Profile + change password | `/profile` | account/profile |
| 24–25 | Add / edit pet | `/profile/pets/create`, `/profile/pets/{pet}/edit` | account/pet-form |
| 26–27 | Add / edit address | `/profile/addresses/create`, `/profile/addresses/{address}/edit` | account/address-form |
| 28 | Notifications | `/notifications` | account/notifications |

### Flows

- **Shop:**
  1. Shop → product → Add to cart (or Buy now) → Invoice → Address → Payment method → gateway.
  2. Success: order `confirmed`, paid in full, receipt shown. Failed: a new pending payment is created and you can retry. Cancel: back to the order, where you can pay later from history.
  3. Admin then moves the order to packed → shipped → delivered → completed. After delivery you can request a return. There are no discounts and no order cancellation. Delivery is a flat 3,000 Ks.
- **Spa:**
  1. Choose pet → package + add-ons → date & time → 30% deposit → gateway.
  2. The booking waits as `pending` ("waiting for confirmation"). Admin confirms it and the token goes live.
  3. At the shop, the admin checks the token → check-in → service finished → the remaining 70% is paid → `completed`.
- **Hotel:**
  1. Room type → pick check-in and check-out on the calendar. Each night shows free rooms. Pick up to the room's pet limit.
  2. 30% deposit, then the same steps as spa (confirm → token → check-in with room assigned → finish → 70% → completed).
- **Cancel:** you can cancel a pending or confirmed booking. If you cancel ≥48h before the start, the deposit is refunded. Later than that, the deposit is kept.

Payments are a **mock gateway**: no real money moves. Only the last 4 digits of the account are saved, as `ACC-1234`.

---

## 3. Admin panel – follows the 5 flowcharts

| Flowchart | Page |
|---|---|
| Product & Inventory | Products & stock: add / edit / delete with confirm, low-stock alert |
| Order Management | Paid orders → packed → shipped (tracking) → delivered → completed / return → refund |
| Booking Management | Confirm (token) or cancel → token check-in → assign room → service finished → collect 70% or send reminder |
| User & Pet Management | Search users, activate / deactivate, pets view-only with booking history |
| View Reports | Sales / Order / Booking / Inventory / Payment, daily / monthly / yearly, export PDF / Excel (CSV) |

Admin URL: <http://localhost:8000/admin>

---

## 4. Main folders (user side)

```
app/Http/Controllers/
  AuthController, ShopController, CartController, CheckoutController,
  PaymentController (mock gateway), SpaController (3-step wizard), HotelController,
  Account/ Dashboard, History, Order, Booking, Profile, Pet, Address, Notification
app/Services/  CheckoutService (cart → order), BookingService (spa / hotel booking, availability, cancel)
app/Models/    Booking (+ BookingItem, booking_pets), Order, Payment …
config/shop.php   brand, address, phone, delivery fee, payment methods, free-cancel hours
public/css/peko.css, public/js/peko.js   customer theme + interactions
resources/views/  home, auth/, shop/, cart/, checkout/, payments/, orders/, spa/, hotel/, bookings/, account/
database/pet_paradise.sql   full schema + Peko Paw demo data (26 tables)
```

## 5. Settings

- Delivery fee: `SHOP_DELIVERY_FEE` in `.env` (default 3000)
- Shop name, address, phone, opening hours: `config/shop.php`
- Payment methods (KBZPay, WavePay, bank …) and their QR codes: **Admin → Sales → Payment methods** (table `payment_methods`)
- Shop timezone: `APP_TIMEZONE` (default `Asia/Yangon`) · same-day spa notice: `SPA_LEAD_MINUTES` (default 60)
- Deposit rate: `Booking::DEPOSIT_RATE` (0.30)
- Free cancellation window: `free_cancel_hours` in `config/shop.php` (48)
- Colours: `:root` variables at the top of `public/css/peko.css`


---

## 6. v3 – what changed

### Database (26 tables)

| Change | Details |
|---|---|
| `users` | `role` is `ENUM('user','admin')` (no staff). `nrc` column removed. `phone` is `VARCHAR(11)`, unique (login by phone). |
| `spa_slots`, `hotel_slots` | **Dropped.** |
| `spa_packages` / `services` | Two separate lists. The fake "Add-on services" package is gone and `services.spa_package_id` (+ FK) is dropped – add-ons stand alone. |
| `bookings` | `spa_slot_id`, `hotel_slot_id`, `staff_id` dropped. Spa: `spa_date`, `spa_start_time`, `spa_end_time`. Hotel: `room_type_id` (FK), `room_id` (set at check-in), `hotel_checkin_date`, `hotel_checkout_date`. `handled_by` = admin who checked the pet in. |
| Null hygiene | A spa booking stores every hotel column as NULL and a hotel booking every spa column as NULL – enforced by the `Booking` model on every save **and** by the `bookings_interval_check` CHECK constraint (MySQL 8.0.16+; on TiDB it is enforced when `tidb_enable_check_constraint` is ON). |
| Phones | `addresses.phone`, `orders.delivery_phone` are `VARCHAR(11)`. |

### Availability rules (`app/Services/BookingService.php`)

- **Spa**: `spa_end_time = start + package minutes + all chosen add-on minutes`. The appointment must start at/after `SPA_OPEN`
  and end by `SPA_CLOSE`. A start time is free when, at every moment of the new interval, fewer than `SPA_STATIONS` active
  spa bookings are running. Overlap: `booking_type = 'spa' AND spa_date = $date AND booking_status != 'cancelled'
  AND spa_start_time < $newEnd AND spa_end_time > $newStart`.
- **Hotel**: free rooms of a room type = rooms not under maintenance − active bookings of that type whose stay overlaps
  (`hotel_checkin_date < $newCheckout AND hotel_checkout_date > $newCheckin`), checked night by night.
- Bookings are created inside a DB transaction plus an atomic cache lock per spa day / room type, so two people cannot take the last place at the same time.
- An unpaid pending booking holds its time / room for 30 minutes (`shop.unpaid_hold_minutes`), then it is released automatically.
- Admin: **Bookings → Spa schedule** (stations in use every 30 min, free start times) and **Hotel availability** (free rooms per night for 14 nights).

### Accounts & forms

- Eye icon to show/hide every password field (login, register, reset, profile).
- Strong passwords everywhere (register, reset, change password): 8–72 characters with upper & lower case letters, a number and a symbol.
  Checked live in the browser (checklist) and again on the server (`App\Support\Rules::password()`).
- Password reset (Laravel password broker): *Forgot password?* → email → link (valid 60 min) → new password.
  With `MAIL_MAILER=log` the email is written to `storage/logs/laravel.log`; set SMTP in `.env` to send real emails.
- Phone fields accept digits only, 9–11 digits (`maxlength="11"`, server rule `App\Support\Rules::phone()`).

### Interface

- Notification bell in the header (next to Cart and the profile menu) with the latest 5 notices and *Mark all read*.
- Steppers in Shop checkout, Spa and Hotel: completed steps are links (go back and change); later steps are locked, and every
  step's controller still checks that the earlier steps are done. From the deposit page an unpaid booking can be changed –
  the new booking replaces it.
- Admin panel: grouped sidebar (Overview · Sales · Bookings · Catalog · Customers) with work-waiting badges, token check-in
  in the top bar, admin notification bell, and a slide-in menu on small screens.

---

## 7. v4 – payment methods, QR codes, same-day spa times

### Upgrading an existing database (keeps your data)

```bash
php artisan migrate        # adds table payment_methods (+ 5 starter methods) and payments.payment_method_id / submitted_at
php artisan config:clear   # picks up the new config/app.php timezone
```

Or re-import `database/pet_paradise.sql` (27 tables, demo data; this **replaces** all data).
The demo QR images are in `storage/app/public/payment-qr/`. QR codes and payment screenshots are served through Laravel
routes, so `php artisan storage:link` is **not** required.

### Admin → Payment methods (`/admin/payment-methods`)

| Action | Notes |
|---|---|
| Add / edit | Name (unique), type, account name, account / phone number, customer instructions (one step per line), order in the list, QR image (PNG/JPG/WEBP, ≥ 150 px, ≤ 2 MB). |
| QR code | Upload, replace or remove. The old file is deleted from disk when replaced / removed / the method is deleted. |
| Enable / disable | Disabled methods disappear from checkout and the deposit page and are refused if posted. At least one method must stay enabled. |
| Delete | Blocked while a payment with that method is waiting. Past payments keep the method name (`payments.payment_method`), the link (`payment_method_id`) becomes NULL. |

Types:
- **Scan QR / transfer** (`manual`) – KBZPay, WavePay, AYA Pay, Bank Transfer. Customer sees the QR + amount + account, pays in their app,
  then enters the **transaction ID** (+ optional screenshot). The payment stays *pending* until an admin approves it.
- **Online card gateway** (`online`) – Visa (mock gateway, paid instantly, as before).

### Customer payment flow (checkout and 30% spa / hotel deposit)

1. Choose a method – the selected method opens and shows its **QR code**, the exact amount, account name / number and steps.
2. *Continue with …* → payment page with the large QR, "Write #PP000123 in the payment note", and the transaction form.
3. *I have paid …* → order / booking shows **"Payment being verified"** (the booking keeps its time – it is not released after 30 min).
4. Admin → **Payments → To verify** (bell + sidebar badge): screenshot, transaction ID, customer.
   **Money received – approve** → paid (order → confirmed; booking gets a history note, admin then confirms it and the token is issued).
   **Reject** (+ reason) → customer is notified with the reason and can pay again.
   Customers are notified in both cases (header bell).
5. Spa balance at the counter can be collected as Cash or any enabled method.

### Same-day spa: passed times are switched off

- **Root cause:** Laravel 12's default `config/app.php` uses a fixed `'timezone' => 'UTC'` and does not read `APP_TIMEZONE`,
  so "now" was 6½ hours behind Yangon and morning times that had already passed were still offered.
  The project now ships `config/app.php` with `'timezone' => env('APP_TIMEZONE', 'Asia/Yangon')`.
- The time picker shows every start time of the day: **Passed** (today, start time before now + `SPA_LEAD_MINUTES`) and
  **Fully booked** are visible but greyed-out and cannot be selected. A note shows "Booking for today – it is now 10:56 AM".
- The page keeps checking the shop clock every 30 seconds and switches off times as they pass while it is open
  (using the server's time, not the phone's).
- The server checks again when the booking is created ("This time has passed or is too soon").
- If no time is left today, the calendar shows today as "No times left".

## 8. v2.2 – guest shopping, cart, live updates, delivery handover, faster pages

**Update an existing database:** keep your `.env`, then run:

```bash
php artisan migrate
php artisan optimize:clear
```

`migrate` adds the delivery columns and the `realtime_events` table and keeps your data. To start fresh instead, re-import `database/pet_paradise.sql`.

### 1. Guests can shop without an account
- Everyone can browse without signing in:
  - Home
  - Shop and product pages
  - Spa packages – new public page **/spa-care**
  - Pet hotel rooms
  - Cart
- A guest's cart is kept in the session.
- You need an account to:
  - Check out
  - Book a spa visit or a hotel stay
  - Pay
  - See order history
- A guest who starts one of those goes to **Sign in**. The page explains why, offers **Create account** and says the cart is saved.
- After signing in or registering:
  - The guest cart is merged into the account's cart.
  - The customer lands back where they were: checkout, the spa package they picked, or the room they picked.

### 2. Cart
- **Product cards:**
  - A **− quantity +** selector, limited to the stock.
  - The line subtotal ("3 × = 45,000 Ks").
  - An **Add to cart** button.
- **Adding to the cart:**
  - Adding keeps you on the page.
  - The header cart badge updates and a small message confirms the add.
  - Adding never goes to checkout. Only the separate **Buy now** button on a product page goes to checkout.
- **Cart page:**
  - Opened from the cart icon.
  - Shows every product, its quantity, the price each, the line total, the delivery fee and the total.
  - Changing a quantity or removing a product updates the totals at once, without reloading the page.
- **Checkout** starts only from the **Check out** button.

### 3. Live updates without refreshing
- **Customer:**
  - The notification bell updates by itself, and a notice pops up when the admin confirms, hands over or delivers an order.
  - Booking changes appear on their own too.
  - Order pages, Order history, booking pages and the cart update in place.
- **Admin:**
  - New orders, payments to verify, new bookings, cancellations, return requests and "order received" pop up immediately.
  - Orders, Payments, Bookings, the dashboard, the sidebar counters and the bell update in place.
- **How it works:**
  - Every change to an order, booking or payment is written to `realtime_events` (`app/Observers/RealtimeObserver.php`).
  - The browser (`public/js/realtime.js`) asks `/realtime/poll` every 4 s.
  - Only **one tab per browser** asks; the other tabs receive the same events from it.
  - Background tabs ask 4× less often.
  - When nothing is new, the answer comes from the cache with no database query.
  - Each event has an id, so it is handled once and its message pops up once.
  - Errors back off automatically, up to 60 s.
  - Each customer only receives their own events; admin events need the admin role.
- **Settings:**
  - `REALTIME_DRIVER=sse` streams events through one Server-Sent Events connection instead of polling. Use it only on Apache / Nginx + PHP-FPM. Plain `php artisan serve` handles one request at a time, so keep `poll` there.
  - `REALTIME_POLL_SECONDS` sets the polling interval.

### 4. Forgot password from Profile
- **Profile → Change password → "Email me a reset link"** sends a one-time link to the account's own e-mail.
- The link:
  - Expires after 60 minutes.
  - Is deleted after use.
  - Can be requested again after 1 minute at the earliest.
- Opening the link while signed in changes the password and keeps you signed in.
- With `MAIL_MAILER=log` the e-mail is written to `storage/logs/laravel.log`. For real Gmail delivery, see the SMTP lines in `.env.example`: port **587**, and a Google App password.

### 5. Admin → Payments: bigger screenshots and a viewer
- Each screenshot shows as a large preview (190 × 250 px; full width on phones).
- Clicking a screenshot opens a viewer on the same page with:
  - Fit to the window, with the aspect ratio kept
  - Zoom: buttons, mouse wheel, or the + and − keys
  - 1:1 size and rotate
  - Drag to move the image
  - "Open original"
  - **Approve / Reject** buttons
- The viewer is full screen on phones. Esc closes it.
- Screenshots are sent with `Cache-Control: private`, so only the customer and admins can load them.

### 6. Admin → Orders: delivery workflow

**Pending → Confirmed → Processing → Ready for delivery → Handed over to delivery → Delivered → Completed**
(plus Cancelled, Return requested and Returned)

| Step | What happens |
|---|---|
| Payment verified (or card paid) | The order becomes **Confirmed** automatically. |
| Start processing / Mark ready for delivery | One click each, or select several orders and use the **bulk** buttons. |
| **Hand over to delivery** | One form: provider, tracking number, date and time, note. The status, all fields and the history row are saved together, and the customer is notified. The order is **not** marked delivered. |
| Delivered | The admin clicks **Mark as delivered**, or the customer taps **I received my order** on their order page. |
| Completed | **Complete order**, or automatically `ORDER_AUTO_COMPLETE_DAYS` (default 7) after delivery if no return was asked for. This also closes the return window. It runs when an admin opens Orders, and hourly through `php artisan schedule:work` if you use it. |
| Cancel | Allowed until the order is handed over. Stock goes back, a paid order is marked for refund, and the customer is notified. |

- The **Needs action** tab shows return requests first, then orders to process.
- The delivery details are shown on both the admin and the customer order pages.

**Old data:** `packed` is now shown as Ready for delivery and `shipped` as Handed over. `migrate` converts the existing rows.

### 7. Faster pages
| Change | Result |
|---|---|
| Admin dashboard | 40 → about 12 queries per page; the 7-day revenue chart is one query. |
| Admin sidebar and bell counters | Cached 30 s, and refreshed the moment something changes. |
| Home page catalogue blocks | Cached 10 min, and refreshed when an admin edits them. |
| Header | One light cart query. |
| Thin progress bar at the top | Shows as soon as a link or form is used. |
| Hover prefetch | Internal pages start loading when you point at a link. |
| Action buttons | Show a spinner and cannot be clicked twice. |
| Cart | Updates on screen immediately, without waiting for the server. |
| `DB_PERSISTENT=true` (optional) | Keeps the TiDB connection open between requests instead of a new TLS handshake to Singapore on every page. |
| Fewer automatic re-renders | Live updates replace only the parts of a page that changed. A part you are typing in is left alone. |

**Also fixed:** order and booking history times were saved by the database clock (UTC on TiDB Cloud), so they showed 6½ hours early. They now use the app time zone, Asia/Yangon.

**For a production-like speed-up on your PC:** run `php artisan optimize` after changing `.env` or the code. Undo it with `php artisan optimize:clear`.

## 9. v2.3 – cleaner admin orders, order automation, new sign-in pages, pet age & size

**Update an existing database:** keep your `.env`, then run:

```bash
php artisan migrate
php artisan optimize:clear
```

`migrate` adds `pets.size`, `orders.receipt_reminded_at` and the `app_settings` table and keeps your data. Existing pets get a size from their old weight. To start fresh instead, re-import `database/pet_paradise.sql`.

### 1. Admin
- The **View site** button is removed from the admin top bar.
- **v2.3.1 – admin accounts only see the admin panel.**
  - Signing in as admin always opens **Admin → Dashboard**.
  - Any customer page opened while signed in as admin goes straight back to the admin dashboard: home, shop, cart, profile, bookings, /login and so on.
  - This is done by `app/Http/Middleware/AdminStaysInAdmin.php`, registered in `bootstrap/app.php`.
  - To look at the shop, use a customer account or another browser.

### 2. Admin → Orders (redesigned)
- **Step cards with icons** at the top, in order, each with a count. Click one to filter:
  - Needs you
  - Awaiting payment
  - To process
  - Packing
  - Ready to ship
  - With courier
  - Delivered
  - Return request
- Completed, Returned, Cancelled and All orders sit in a smaller row underneath.
- **Each order is one row**, showing:
  - A colour bar and status icon.
  - The order number, number of items and age.
  - A status pill with an icon, plus a red "1d / 2d" tag when an order has waited more than a day.
  - The customer and phone, the courier, the total and the payment status.
  - **One button for the next step**: Start packing, Hand over, Mark delivered, Complete or Review return.
- **Hand over** opens a small window:
  - Courier quick-pick chips, with the last courier used filled in.
  - Tracking number, time and note.
  - You stay on the list after submitting.
- **Bulk actions** for ticked orders:
  - Start packing
  - Mark ready
  - Hand over… (one courier for all of them)
  - Mark delivered
- **Order page:**
  - Stepper with icons.
  - An "Automatic" box that says what the system will do next and when.
  - The main action comes first; "Mark ready" is optional.
  - A back link to all orders.

### 3. Order automation (Orders → ⚡ Automation)

| Rule | Default | What it saves |
|---|---|---|
| Start packing when payment is verified | **On** | No "Start packing" click – approving a QR/transfer payment or a card payment moves the order to Packing |
| Hand over straight from Packing | **On** | Skips the "Mark ready" step (still available) |
| Remind the customer to confirm receipt | **2 days** after handover | Customers tap "I received my order" themselves, so you rarely mark delivered |
| Mark delivered automatically | **Off** (0) | Opt-in: N days after handover if the customer did not confirm. It must be later than the reminder. |
| Complete automatically | **7 days** after delivery | Closes the return window. 0 = complete by hand. |

- **What the admin still does:** verify payments, hand the parcel to the courier, and decide on return requests.
- Every automatic change is written to the order history as **System**.
- The time rules run:
  - Every hour through `php artisan schedule:work` (command `orders:automate`).
  - Whenever an admin opens Orders, so they also work without a cron job.

### 4. Sign in / Create account (redesigned)
- One centred card:
  - A welcome panel: illustration, Shop / Spa / Hotel.
  - The form, with a **Sign in | Create account** switch.
  - Icons inside the fields and a **Back to shop** link.
- Create account shows the steps "1 Your account → 2 Your pet".
- On phones, the welcome panel becomes a small banner above the form.
- **Fixed a v2.2 bug:** the "you will come straight back here" note printed a raw `@endif` and broke the page layout.

### 5. Pet info: age and size
- **Age** is entered as **years + months**, with − / + buttons. Months go 0–11; 12 months rolls over to a year. It can be left empty.
  - Stored as an approximate date of birth, so the age keeps counting.
  - Edit forms show it back as years + months.
- **Size**: pick **Small** (under 10 kg), **Medium** (10–25 kg) or **Large** (over 25 kg). There is no weight to type.
- Profile, spa booking, admin user and pet pages and the booking page show it as, for example, "2 yrs 3 mos · Medium".

### Tested
- Automated checks, all passing:
  - Earlier features: 181 + 90 checks.
  - Browser test: 30 checks.
  - **v2.3**: 68 new checks for the orders UI, automation, sign-in pages and pet age / size.
