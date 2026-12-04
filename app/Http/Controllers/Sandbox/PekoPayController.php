<?php

namespace App\Http\Controllers\Sandbox;

use App\Http\Controllers\Controller;
use App\Services\Payments\Sandbox\PekoPaySandboxServer;
use Illuminate\Http\Request;

/**
 * PekoPay Sandbox – the gateway's HOSTED CHECKOUT PAGE (with a real gateway this page is on their website).
 * The customer picks Card / KBZPay / WavePay / AYA Pay, "pays" with test data, and is sent back to Peko Paw.
 * After paying, the page posts the signed webhook to Peko Paw's callback URL, then returns the customer.
 */
class PekoPayController extends Controller
{
    const CHANNELS = ['card' => 'Card', 'kbzpay' => 'KBZPay', 'wavepay' => 'WavePay', 'ayapay' => 'AYA Pay'];

    public function __construct(private PekoPaySandboxServer $server) {}

    public function show(string $reference)
    {
        $checkout = $this->server->find($reference);
        abort_unless($checkout, 404, 'This PekoPay checkout does not exist.');

        if ($checkout['status'] !== 'pending') {
            return $this->finished($checkout);
        }

        return view('sandbox.pekopay.checkout', ['checkout' => $checkout, 'channels' => self::CHANNELS]);
    }

    public function pay(Request $request, string $reference)
    {
        $checkout = $this->server->find($reference);
        abort_unless($checkout, 404);
        if ($checkout['status'] !== 'pending') {
            return $this->finished($checkout);
        }

        $channel = $request->validate(['channel' => ['required', 'in:'.implode(',', array_keys(self::CHANNELS))]])['channel'];

        if ($channel === 'card') {
            $data = $request->validate([
                'card_number' => ['required', 'string', 'max:30'],
                'card_expiry' => ['required', 'string', 'max:7'],
                'card_cvv' => ['required', 'string', 'max:4'],
                'card_name' => ['nullable', 'string', 'max:60'],
            ], ['card_number.required' => 'Enter the card number.', 'card_expiry.required' => 'Enter the expiry date.', 'card_cvv.required' => 'Enter the CVV.']);
            [$status, $message] = $this->server->chargeCard($data['card_number'], $data['card_expiry'], $data['card_cvv']);
        } else {
            $data = $request->validate([
                'wallet_phone' => ['required', 'string', 'max:20'],
                'wallet_otp' => ['required', 'string', 'max:6'],
            ], ['wallet_phone.required' => 'Enter your wallet phone number.', 'wallet_otp.required' => 'Enter the OTP.']);
            [$status, $message] = $this->server->chargeWallet($data['wallet_phone'], $data['wallet_otp']);
        }

        if ($status === null) {
            // Wrong input – stay on the page (no card details are ever stored).
            return back()->withInput($request->except('card_number', 'card_cvv', 'wallet_otp'))->with('pp_error', $message);
        }

        return $this->finished($this->server->finish($reference, $status, $channel, $message === 'Approved' ? null : $message));
    }

    public function cancel(string $reference)
    {
        $checkout = $this->server->find($reference);
        abort_unless($checkout, 404);

        return $this->finished($this->server->finish($reference, 'cancelled', null, 'Cancelled by customer'));
    }

    /** Result page: sends the signed webhook to the merchant, then returns the customer to the merchant's site. */
    private function finished(array $checkout)
    {
        return view('sandbox.pekopay.result', [
            'checkout' => $checkout,
            'webhook' => $this->server->notification($checkout),
            'channels' => self::CHANNELS,
        ]);
    }
}
