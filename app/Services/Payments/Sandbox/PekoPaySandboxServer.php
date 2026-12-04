<?php

namespace App\Services\Payments\Sandbox;

use App\Services\Payments\InvalidSignatureException;
use App\Services\Payments\Signature;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * PekoPay Sandbox – the "gateway company's server", simulated inside this app so the demo is free and works offline.
 *
 * With a real gateway this part runs on THEIR servers and we talk to it over HTTPS:
 *   createCheckout() = POST https://api.gateway.com/checkouts   (signed request → checkout URL)
 *   query()          = GET  https://api.gateway.com/checkouts/{ref}
 *   notification()   = the webhook body they POST to our callback URL
 * Here those calls are plain PHP method calls (an HTTP call to ourselves would block `php artisan serve`,
 * which handles one request at a time). Everything else – signatures, amounts, expiry – works like the real thing.
 *
 * Checkouts are kept in the cache (the gateway's "database"), not in our tables.
 */
class PekoPaySandboxServer
{
    const STATUSES = ['pending', 'paid', 'failed', 'cancelled'];

    /** Test data shown on the sandbox page. */
    const TEST_CARD_OK = '4242424242424242';
    const TEST_CARD_DECLINED = '4000000000000002';
    const TEST_OTP_OK = '123456';
    const TEST_OTP_NO_BALANCE = '000000';

    public function createCheckout(array $request): array
    {
        $this->assertSigned($request);
        foreach (['merchant_id', 'merchant_order_id', 'amount', 'currency', 'callback_url', 'return_url', 'timestamp'] as $field) {
            if (! isset($request[$field]) || $request[$field] === '') {
                throw new \InvalidArgumentException("PekoPay: missing field {$field}.");
            }
        }
        if (! is_numeric($request['amount']) || (float) $request['amount'] <= 0) {
            throw new \InvalidArgumentException('PekoPay: amount must be more than 0.');
        }

        $reference = 'PKP'.now()->format('ymd').strtoupper(Str::random(8));
        $minutes = (int) config('payments.pekopay.checkout_minutes', 15);
        $checkout = [
            'reference' => $reference,
            'merchant_id' => $request['merchant_id'],
            'merchant_name' => config('shop.brand', 'Merchant'),
            'merchant_order_id' => (string) $request['merchant_order_id'],
            'amount' => number_format((float) $request['amount'], 2, '.', ''),
            'currency' => $request['currency'],
            'description' => $request['description'] ?? '',
            'callback_url' => $request['callback_url'],
            'return_url' => $request['return_url'],
            'status' => 'pending',
            'channel' => null,
            'message' => null,
            'created_at' => now()->timestamp,
            'expires_at' => now()->addMinutes($minutes)->timestamp,
        ];
        $this->save($checkout);

        return ['reference' => $reference, 'checkout_url' => route('sandbox.pekopay.show', $reference), 'expires_at' => $checkout['expires_at']];
    }

    public function find(string $reference): ?array
    {
        $checkout = Cache::get($this->key($reference));
        if ($checkout && $checkout['status'] === 'pending' && now()->timestamp > $checkout['expires_at']) {
            $checkout['status'] = 'cancelled';
            $checkout['message'] = 'Checkout expired';
            $this->save($checkout);
        }

        return $checkout;
    }

    /** The customer finished on the hosted page: paid, declined or cancelled. Only a pending checkout can change. */
    public function finish(string $reference, string $status, ?string $channel, ?string $message): ?array
    {
        $checkout = $this->find($reference);
        if (! $checkout || $checkout['status'] !== 'pending' || ! in_array($status, self::STATUSES, true)) {
            return $checkout;
        }
        $checkout['status'] = $status;
        $checkout['channel'] = $channel;
        $checkout['message'] = $message;
        $checkout['finished_at'] = now()->timestamp;
        $this->save($checkout);

        return $checkout;
    }

    /** Status reply / webhook body, signed with the merchant secret. */
    public function notification(array $checkout): array
    {
        $body = [
            'event' => 'payment.updated',
            'merchant_id' => $checkout['merchant_id'],
            'merchant_order_id' => $checkout['merchant_order_id'],
            'reference' => $checkout['reference'],
            'amount' => $checkout['amount'],
            'currency' => $checkout['currency'],
            'status' => $checkout['status'],
            'channel' => $checkout['channel'] ?? '',
            'message' => $checkout['message'] ?? '',
            'timestamp' => now()->timestamp,
        ];
        $body['signature'] = Signature::sign($body, $this->secret());

        return $body;
    }

    public function query(string $reference): ?array
    {
        $checkout = $this->find($reference);

        return $checkout ? $this->notification($checkout) : null;
    }

    // ---------------------------------------------------------------- test rules used by the hosted page

    /** Card number check (Luhn) and the two sandbox test cards. Returns [status|null, message]. */
    public function chargeCard(string $number, string $expiry, string $cvv): array
    {
        $number = preg_replace('/\D/', '', $number);
        if (! $this->luhn($number)) return [null, 'This card number is not valid.'];
        if (! preg_match('/^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/', trim($expiry), $m)) return [null, 'Enter the expiry date as MM/YY.'];
        if (now()->startOfMonth()->gt(\Carbon\Carbon::createFromDate(2000 + (int) $m[2], (int) $m[1], 1))) return [null, 'This card has expired.'];
        if (! preg_match('/^\d{3}$/', $cvv)) return [null, 'The CVV is the 3 digits on the back of the card.'];

        return match ($number) {
            self::TEST_CARD_OK => ['paid', 'Approved'],
            self::TEST_CARD_DECLINED => ['failed', 'Card declined by the bank'],
            default => [null, 'Sandbox: use test card 4242 4242 4242 4242 (approved) or 4000 0000 0000 0002 (declined).'],
        };
    }

    /** Wallet (KBZPay / WavePay / AYA Pay) with an OTP. Returns [status|null, message]. */
    public function chargeWallet(string $phone, string $otp): array
    {
        $phone = preg_replace('/[\s\-]/', '', $phone);
        if (! preg_match('/^(09|\+?959)\d{7,9}$/', $phone)) return [null, 'Enter a Myanmar phone number, e.g. 09 7xx xxx xxx.'];

        return match (trim($otp)) {
            self::TEST_OTP_OK => ['paid', 'Approved'],
            self::TEST_OTP_NO_BALANCE => ['failed', 'Not enough balance in the wallet'],
            default => [null, 'Wrong OTP. Sandbox: use 123456 (approved) or 000000 (not enough balance).'],
        };
    }

    // ----------------------------------------------------------------

    private function assertSigned(array $request): void
    {
        if (($request['merchant_id'] ?? null) !== config('payments.pekopay.merchant_id') || ! Signature::verify($request, $this->secret())) {
            throw new InvalidSignatureException('PekoPay: request signature is not valid.');
        }
    }

    private function luhn(string $digits): bool
    {
        if (! preg_match('/^\d{12,19}$/', $digits)) return false;
        $sum = 0;
        foreach (array_reverse(str_split($digits)) as $i => $d) {
            $d = (int) $d;
            if ($i % 2) { $d *= 2; if ($d > 9) $d -= 9; }
            $sum += $d;
        }

        return $sum % 10 === 0;
    }

    private function save(array $checkout): void
    {
        Cache::put($this->key($checkout['reference']), $checkout, now()->addDay());
    }

    private function key(string $reference): string
    {
        return 'pekopay:checkout:'.$reference;
    }

    private function secret(): string
    {
        return (string) config('payments.pekopay.secret');
    }
}
