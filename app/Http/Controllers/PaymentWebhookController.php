<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\Payments\InvalidSignatureException;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * POST /payments/webhook/{provider} – the gateway tells us a payment finished (server-to-server).
 * No login and no CSRF token (see bootstrap/app.php): the HMAC signature proves it came from the gateway.
 * This is the ONLY place, together with the status query on the return page, that marks an online payment paid.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, PaymentGateway $gateway, PaymentService $payments)
    {
        // The URL must match the gateway in use: /payments/webhook/stripe or /payments/webhook/pekopay
        abort_unless($provider === (config('payments.driver') === 'stripe' ? 'stripe' : 'pekopay'), 404);

        try {
            $result = $gateway->parseWebhook($request);
        } catch (InvalidSignatureException $e) {
            Log::warning('Rejected payment webhook: '.$e->getMessage(), ['ip' => $request->ip()]);

            return response()->json(['ok' => false, 'error' => 'invalid signature'], 400);
        }

        // Verified, but not about one of our payments (another event type, or a test from the dashboard):
        // answer 200 so the gateway does not keep retrying it.
        $payment = $result->paymentId ? Payment::find($result->paymentId) : null;
        if (! $payment) {
            return response()->json(['ok' => true, 'outcome' => 'ignored']);
        }

        $outcome = $payments->applyGatewayResult($payment, $result);
        Log::info('Payment webhook', ['payment_id' => $payment->payment_id, 'reference' => $result->reference, 'status' => $result->status, 'outcome' => $outcome]);

        // 200 tells the gateway "received, do not send again" – also for repeats that changed nothing and for a
        // mismatch (admins are already alerted; a retry would only repeat the same wrong amount).
        return response()->json(['ok' => $outcome !== 'mismatch', 'outcome' => $outcome]);
    }
}
