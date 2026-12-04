<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * What every online payment gateway must do. PekoPaySandboxGateway is the free demo one;
 * a real one (Dinger, KBZPay, 2C2P …) only needs another class with these three methods.
 */
interface PaymentGateway
{
    /** Ask the gateway for a checkout for this payment and return the URL to send the customer to. */
    public function createCheckout(Payment $payment): string;

    /**
     * Read a webhook (server-to-server notification) from the gateway.
     * Must throw InvalidSignatureException when the request was not signed by the gateway.
     */
    public function parseWebhook(Request $request): GatewayResult;

    /** Ask the gateway for the current status of a checkout (used when the customer comes back). */
    public function queryStatus(Payment $payment): ?GatewayResult;

    /** The customer left the gateway's page without paying: close the checkout so it can no longer be paid. */
    public function cancelCheckout(Payment $payment): void;
}
