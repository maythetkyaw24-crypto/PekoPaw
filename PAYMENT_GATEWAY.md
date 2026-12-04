# Online payment – Stripe Checkout (default) · PekoPay Sandbox (switched off)

**Now:** `PAYMENT_DRIVER` defaults to `stripe`. The online method is called **Card (Stripe)** (migration
`2026_11_30_000002`). PekoPay Sandbox routes are off; set `PAYMENT_DRIVER=sandbox` to bring it back.
Until `STRIPE_SECRET` is filled in `.env`, choosing the card method shows "online payment service is not
available" (manual KBZPay / WavePay / AYA Pay / bank transfer keep working).

Payment methods of type **online** (e.g. *PekoPay Online*, *Visa*) now go through a gateway that works like a
real one (Dinger, KBZPay, 2C2P …), but it is free, runs inside this app and moves no real money.

## Setup

```bash
php artisan migrate        # adds payments.gateway_reference / gateway_payload and the "PekoPay Online" method
```

Optional `.env` (defaults work without them):

```
PAYMENT_DRIVER=sandbox          # sandbox = PekoPay Sandbox, mock = old one-click mock page
PEKOPAY_MERCHANT_ID=PEKOPAW-DEMO
PEKOPAY_SECRET=change-me-to-a-long-random-string
```

## Flow

1. Customer picks an online method → `PaymentController@gateway` asks the gateway for a checkout (signed request).
2. Customer is redirected to the hosted page `/sandbox/pekopay/checkout/{reference}` (Card / KBZPay / WavePay / AYA Pay).
3. After paying, the gateway POSTs a **signed webhook** to `/payments/webhook/pekopay`.
   `PaymentWebhookController` checks the HMAC-SHA256 signature, timestamp, reference and amount, then
   `PaymentService::markPaid()` marks the payment and order / booking paid (safe to receive twice).
4. Customer returns to `/pay/{payment}/return`. If the webhook has not arrived, the app asks the gateway for the
   status itself. The browser alone can never mark a payment paid.

## Test data

| Channel | Approved | Declined |
|---|---|---|
| Card | `4242 4242 4242 4242`, any future expiry, any CVV | `4000 0000 0000 0002` |
| KBZPay / WavePay / AYA Pay | any `09…` number, OTP `123456` | OTP `000000` (not enough balance) |

The result page has a **Developer view** that shows the signed webhook – useful in a presentation.

## Files

- `app/Services/Payments/PaymentGateway.php` – interface every gateway implements
- `app/Services/Payments/PekoPaySandboxGateway.php` – our side (signing, webhook check, status query)
- `app/Services/Payments/Sandbox/PekoPaySandboxServer.php` – the simulated gateway company server
- `app/Http/Controllers/Sandbox/PekoPayController.php` + `resources/views/sandbox/pekopay/` – hosted page
- `app/Http/Controllers/PaymentWebhookController.php` – webhook endpoint (CSRF-exempt in `bootstrap/app.php`)
- `app/Services/PaymentService.php` – the one place that marks payments paid / failed (also used by Admin → Payments)
- `config/payments.php`

## Stripe Checkout (real third-party API, test mode)

`.env`:

```
PAYMENT_DRIVER=stripe
STRIPE_SECRET=sk_test_...            # Dashboard → Developers → API keys (TEST mode)
STRIPE_WEBHOOK_SECRET=whsec_...      # from `stripe listen` (below) or Dashboard → Webhooks
```

Then `php artisan config:clear`. Online methods (e.g. rename "PekoPay Online" to "Card (Stripe)" in
Admin → Payment methods) now redirect to checkout.stripe.com.

- Test card: `4242 4242 4242 4242`, any future date, any CVC. Declined: `4000 0000 0000 0002`.
- Webhooks on localhost: install the Stripe CLI, `stripe login`, then
  `stripe listen --forward-to http://127.0.0.1:8000/payments/webhook/stripe` and copy the `whsec_...` it prints.
  Without webhooks it still works: the return page asks Stripe for the session status.
- Events used: `checkout.session.completed`, `checkout.session.async_payment_succeeded`,
  `checkout.session.async_payment_failed`, `checkout.session.expired`.
- MMK is a two-decimal currency at Stripe (15,000 Ks is sent as 1500000). Stripe's per-charge maximum is
  8 digits in minor units, so a single payment above about 999,999 Ks will be refused by Stripe.
- A `sk_live_` key is refused unless `APP_ENV=production`.
- Code: `app/Services/Payments/StripeGateway.php` (REST calls with Laravel's HTTP client – no extra package).

## Going live later

Write e.g. `DingerGateway implements PaymentGateway` (real HTTP calls instead of `PekoPaySandboxServer`),
add it to the `match` in `AppServiceProvider::register()`, set `PAYMENT_DRIVER=dinger` and the real keys in `.env`.
The webhook URL must be public HTTPS (use ngrok while testing locally).
