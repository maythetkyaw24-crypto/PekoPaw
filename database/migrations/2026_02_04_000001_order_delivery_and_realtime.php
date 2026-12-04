<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v2.2
 *  1. Order delivery workflow
 *     Pending → Confirmed → Processing → Ready for delivery → Handed over to delivery → Delivered → Completed
 *     (+ Cancelled, Return requested, Returned).
 *     The three new statuses are APPENDED to the existing ENUM lists, which MySQL and TiDB apply as a quick,
 *     lossless change. Existing rows move from the old names: packed → ready_for_delivery, shipped → handed_over
 *     (the old values stay in the list so old data and a rollback keep working).
 *     New delivery handover columns: delivery_provider, handed_over_at, handed_over_by, delivery_note
 *     (tracking_number already exists).
 *  2. realtime_events – a small event log that keeps the customer website and the admin panel in sync
 *     without page refreshes (read by /realtime/poll and /realtime/stream). Old rows are pruned automatically.
 */
return new class extends Migration
{
    private array $old = ['pending', 'confirmed', 'packed', 'shipped', 'delivered', 'cancelled', 'return_requested', 'returned', 'completed'];
    private array $added = ['processing', 'ready_for_delivery', 'handed_over'];

    public function up(): void
    {
        $all = array_merge($this->old, $this->added);

        Schema::table('orders', function (Blueprint $t) use ($all) {
            $t->enum('order_status', $all)->default('pending')->change();
        });
        Schema::table('order_status_history', function (Blueprint $t) use ($all) {
            $t->enum('status', $all)->change();
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->string('delivery_provider', 100)->nullable()->after('tracking_number');
            $t->dateTime('handed_over_at')->nullable()->after('delivery_provider');
            $t->unsignedBigInteger('handed_over_by')->nullable()->after('handed_over_at');
            $t->string('delivery_note', 500)->nullable()->after('handed_over_by');
            $t->foreign('handed_over_by')->references('user_id')->on('users')->nullOnDelete();
            $t->index(['user_id', 'created_at'], 'orders_user_id_created_at_index');
        });

        // Existing data → new names. Shipped orders were handed to a courier; keep the time of that step.
        foreach (['orders' => 'order_status', 'order_status_history' => 'status'] as $table => $col) {
            DB::table($table)->where($col, 'packed')->update([$col => 'ready_for_delivery']);
            DB::table($table)->where($col, 'shipped')->update([$col => 'handed_over']);
        }
        $shipped = DB::table('order_status_history')->where('status', 'handed_over')
            ->select('order_id', DB::raw('MAX(changed_at) as at'))->groupBy('order_id')->pluck('at', 'order_id');
        foreach ($shipped as $orderId => $at) {
            DB::table('orders')->where('order_id', $orderId)->whereNull('handed_over_at')
                ->update(['handed_over_at' => $at, 'delivery_provider' => 'Courier']);
        }

        Schema::create('realtime_events', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('channel', 40);            // "admin" or "user.{user_id}"
            $t->string('type', 60);               // order.created, order.updated, payment.updated, booking.updated, notification, cart.updated …
            $t->text('payload')->nullable();      // JSON: what changed + toast text
            $t->timestamp('created_at')->useCurrent();
            $t->index(['channel', 'id'], 'realtime_events_channel_id_index');
            $t->index('created_at');
        });

        Schema::table('notifications', function (Blueprint $t) {
            $t->index(['notifiable_id', 'read_at'], 'notifications_notifiable_id_read_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', fn (Blueprint $t) => $t->dropIndex('notifications_notifiable_id_read_at_index'));
        Schema::dropIfExists('realtime_events');

        foreach (['orders' => 'order_status', 'order_status_history' => 'status'] as $table => $col) {
            DB::table($table)->whereIn($col, ['processing', 'ready_for_delivery'])->update([$col => 'packed']);
            DB::table($table)->where($col, 'handed_over')->update([$col => 'shipped']);
        }
        Schema::table('orders', function (Blueprint $t) {
            $t->dropForeign(['handed_over_by']);
            $t->dropIndex('orders_user_id_created_at_index');
            $t->dropColumn(['delivery_provider', 'handed_over_at', 'handed_over_by', 'delivery_note']);
        });
        Schema::table('orders', fn (Blueprint $t) => $t->enum('order_status', $this->old)->default('pending')->change());
        Schema::table('order_status_history', fn (Blueprint $t) => $t->enum('status', $this->old)->change());
    }
};
