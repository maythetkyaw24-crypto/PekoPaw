<?php

namespace App\Observers;

use App\Models\Booking;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Realtime;
use Illuminate\Database\Eloquent\Model;

/**
 * v2.2 – turns database changes into real-time events, in ONE place, so every code path
 * (checkout, payment gateway, admin actions, customer cancel / return, scheduled jobs) keeps
 * the customer website and the admin panel in sync without a page refresh.
 *
 * "actor" = the signed-in user who made the change: the browser updates that person's own pages
 * but does not pop a toast for their own action.
 */
class RealtimeObserver
{
    public function created(Model $model): void
    {
        $actor = auth()->id();

        if ($model instanceof Order) {
            Realtime::toAdmins('order.created', [
                'id' => $model->order_id, 'actor' => $actor,
                'title' => 'New order '.$model->code(),
                'message' => trim(($model->recipient_name ?? '').' · '.ks($model->total_amount).' · waiting for payment', ' ·'),
                'url' => route('admin.orders.show', $model->order_id, false),
            ], 'order.'.$model->order_id);
            Realtime::toUser($model->user_id, 'order.updated', ['id' => $model->order_id, 'actor' => $actor], 'order.'.$model->order_id);
        }

        if ($model instanceof Booking) {
            Realtime::toAdmins('booking.created', [
                'id' => $model->booking_id, 'actor' => $actor,
                'title' => 'New '.($model->booking_type === 'spa' ? 'spa' : 'hotel').' booking '.$model->code(),
                'message' => 'Waiting for the 30% deposit · '.ks($model->total_amount),
                'url' => route('admin.bookings.show', $model->booking_id, false),
            ], 'booking.'.$model->booking_id);
            Realtime::toUser($model->user_id, 'booking.updated', ['id' => $model->booking_id, 'actor' => $actor], 'booking.'.$model->booking_id);
        }

        if ($model instanceof Payment) {
            $this->payment($model, $actor, true);
        }
    }

    public function updated(Model $model): void
    {
        $actor = auth()->id();

        if ($model instanceof Order && $model->wasChanged(['order_status', 'payment_status', 'tracking_number', 'delivery_provider', 'handed_over_at'])) {
            $customerAction = $actor && (int) $actor === (int) $model->user_id;
            $toast = null;
            if ($customerAction && $model->wasChanged('order_status')) {
                $toast = match ($model->order_status) {
                    'return_requested' => ['Return requested for '.$model->code(), 'The customer asked to return this order.'],
                    'delivered' => ['Order '.$model->code().' received', 'The customer confirmed the delivery.'],
                    default => null,
                };
            }
            Realtime::toAdmins('order.updated', array_filter([
                'id' => $model->order_id, 'actor' => $actor, 'status' => $model->order_status, 'payment' => $model->payment_status,
                'title' => $toast[0] ?? null, 'message' => $toast[1] ?? null,
                'url' => $toast ? route('admin.orders.show', $model->order_id, false) : null,
            ], fn ($v) => $v !== null), 'order.'.$model->order_id.'.'.$model->order_status.'.'.$model->payment_status);
            Realtime::toUser($model->user_id, 'order.updated', ['id' => $model->order_id, 'actor' => $actor, 'status' => $model->order_status, 'payment' => $model->payment_status],
                'order.'.$model->order_id.'.'.$model->order_status.'.'.$model->payment_status);
        }

        if ($model instanceof Booking && $model->wasChanged(['booking_status', 'token_status', 'room_id', 'spa_date', 'spa_start_time', 'hotel_checkin_date', 'hotel_checkout_date'])) {
            $customerCancel = $model->booking_status === 'cancelled' && $actor && (int) $actor === (int) $model->user_id;
            Realtime::toAdmins('booking.updated', array_filter([
                'id' => $model->booking_id, 'actor' => $actor, 'status' => $model->booking_status,
                'title' => $customerCancel ? 'Booking '.$model->code().' cancelled' : null,
                'message' => $customerCancel ? 'The customer cancelled this booking.' : null,
                'url' => $customerCancel ? route('admin.bookings.show', $model->booking_id, false) : null,
            ], fn ($v) => $v !== null), 'booking.'.$model->booking_id.'.'.$model->booking_status);
            Realtime::toUser($model->user_id, 'booking.updated', ['id' => $model->booking_id, 'actor' => $actor, 'status' => $model->booking_status],
                'booking.'.$model->booking_id.'.'.$model->booking_status);
        }

        if ($model instanceof Payment && $model->wasChanged(['payment_status', 'submitted_at'])) {
            $this->payment($model, $actor, false);
        }
    }

    private function payment(Payment $p, ?int $actor, bool $new): void
    {
        $toast = null;
        if (! $new && $p->wasChanged('submitted_at') && $p->submitted_at && $p->payment_status === 'pending') {
            $toast = ['Payment to verify – '.$p->purpose(), ks($p->amount).' with '.$p->payment_method.' · ref '.($p->transaction_reference ?: '—')];
        } elseif ($p->payment_status === 'paid' && ($new || $p->wasChanged('payment_status')) && ! $p->submitted_at && $p->method?->type === 'online') {
            $toast = ['Online payment received – '.$p->purpose(), ks($p->amount).' with '.$p->payment_method];
        }
        $key = 'payment.'.$p->payment_id.'.'.$p->payment_status.'.'.($p->submitted_at ? 's' : '');
        Realtime::toAdmins('payment.updated', array_filter([
            'id' => $p->payment_id, 'actor' => $actor, 'status' => $p->payment_status, 'sent' => (bool) $p->submitted_at,
            'title' => $toast[0] ?? null, 'message' => $toast[1] ?? null,
            'url' => $toast ? route('admin.payments.index', [], false) : null,
        ], fn ($v) => $v !== null), $key);
        $owner = $p->order_id ? Order::whereKey($p->order_id)->value('user_id') : Booking::whereKey($p->booking_id)->value('user_id');
        Realtime::toUser($owner, 'payment.updated', ['id' => $p->payment_id, 'actor' => $actor, 'status' => $p->payment_status, 'sent' => (bool) $p->submitted_at], $key);
    }
}
