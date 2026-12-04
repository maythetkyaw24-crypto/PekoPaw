<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Admin → Payment methods: add, edit, enable / disable, delete, and upload the QR code customers scan. */
class PaymentMethodController extends Controller
{
    public function index()
    {
        $secret = (string) config('payments.stripe.secret');

        return view('admin.payment-methods.index', [
            'methods' => PaymentMethod::withCount(['payments', 'payments as paid_count' => fn ($q) => $q->where('payment_status', 'paid')])
                ->orderBy('sort_order')->orderBy('name')->get(),
            // Only whether the keys are set and which mode – the keys themselves are never sent to the page.
            'gateway' => [
                'driver' => config('payments.driver'),
                'key_set' => $secret !== '' && ! str_contains($secret, 'xxx'),
                'live' => str_starts_with($secret, 'sk_live_'),
                'webhook_set' => ($w = (string) config('payments.stripe.webhook_secret')) !== '' && ! str_contains($w, 'xxx'),
                'currency' => config('payments.currency', 'MMK'),
                'webhook_url' => route('payments.webhook', 'stripe'),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['qr_image'] = $this->storeQr($request, $data['name']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] ??= (int) PaymentMethod::max('sort_order') + 1;

        PaymentMethod::create($data);

        return back()->with('success', "Payment method “{$data['name']}” added.");
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $data = $this->validated($request, $paymentMethod);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('qr_image')) {
            $this->deleteQr($paymentMethod);
            $data['qr_image'] = $this->storeQr($request, $data['name']);
        } elseif ($request->boolean('remove_qr')) {
            $this->deleteQr($paymentMethod);
            $data['qr_image'] = null;
        }

        $paymentMethod->update($data);

        return back()->with('success', "“{$paymentMethod->name}” saved.");
    }

    /** Enable / disable – disabled methods are hidden from customers but old payments keep their name. */
    public function toggle(PaymentMethod $paymentMethod)
    {
        if ($paymentMethod->is_active && PaymentMethod::where('is_active', true)->count() === 1) {
            return back()->with('error', 'Keep at least one payment method enabled, or customers cannot pay.');
        }

        $paymentMethod->update(['is_active' => ! $paymentMethod->is_active]);

        return back()->with('success', "“{$paymentMethod->name}” is now ".($paymentMethod->is_active ? 'enabled' : 'disabled').'.');
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        if ($paymentMethod->payments()->where('payment_status', 'pending')->exists()) {
            return back()->with('error', "“{$paymentMethod->name}” has payments waiting for verification. Verify them first, or disable the method instead.");
        }
        if ($paymentMethod->is_active && PaymentMethod::where('is_active', true)->count() === 1) {
            return back()->with('error', 'You cannot delete the only enabled payment method.');
        }

        $this->deleteQr($paymentMethod);
        $name = $paymentMethod->name;
        $paymentMethod->delete();   // payments keep the method name; payment_method_id becomes NULL

        return back()->with('success', "“{$name}” deleted. Past payments still show its name.");
    }

    private function validated(Request $request, ?PaymentMethod $method = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('payment_methods', 'name')->ignore($method?->payment_method_id, 'payment_method_id')],
            'type' => ['required', Rule::in(array_keys(PaymentMethod::TYPES))],
            'account_name' => ['nullable', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            // QR codes must be big enough to scan; a card method's logo (e.g. Stripe) can be small.
            'qr_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048',
                $request->input('type') === 'online' ? 'dimensions:min_width=40,min_height=20' : 'dimensions:min_width=150,min_height=150'],
        ], [
            'qr_image.image' => 'The image must be a PNG, JPG or WEBP file.',
            'qr_image.max' => 'The image may be at most 2 MB.',
            'qr_image.dimensions' => $request->input('type') === 'online'
                ? 'The logo is too small – use at least 40 × 20 pixels.'
                : 'The QR image is too small to scan – use at least 150 × 150 pixels.',
        ]);
    }

    private function storeQr(Request $request, string $name): ?string
    {
        if (! $request->hasFile('qr_image')) return null;

        $file = $request->file('qr_image');

        return $file->storeAs('payment-qr', Str::slug($name).'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4)).'.'.$file->extension(), 'public');
    }

    private function deleteQr(PaymentMethod $method): void
    {
        if ($method->qr_image) Storage::disk('public')->delete($method->qr_image);
    }
}
