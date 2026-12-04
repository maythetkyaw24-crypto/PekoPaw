<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductReview;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\SpaPackage;
use App\Models\Order;
use App\Models\Payment;
use App\Observers\RealtimeObserver;
use App\Services\CartService;
use App\Support\Realtime;
use Illuminate\Auth\Events\Login;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One cart object per request (guest session cart or the customer's saved cart).
        $this->app->scoped(CartService::class);

        // Online payment gateway (config/payments.php → PAYMENT_DRIVER). Add a real gateway here later, e.g.
        // 'dinger' => \App\Services\Payments\DingerGateway::class.
        $this->app->bind(\App\Services\Payments\PaymentGateway::class, fn ($app) => $app->make(match (config('payments.driver')) {
            'stripe' => \App\Services\Payments\StripeGateway::class,
            default => \App\Services\Payments\PekoPaySandboxGateway::class,
        }));
        $this->app->singleton(\App\Services\Payments\Sandbox\PekoPaySandboxServer::class);
    }

    public function boot(): void
    {
        // v3: own counter for "ask Peko Paw to unlock" (3 requests / 10 min per IP). A plain throttle:3,10 would share
        // the per-IP counter with the sign-in form, so after 3 wrong passwords the request itself would be refused.
        \Illuminate\Support\Facades\RateLimiter::for('unlock-request', fn (\Illuminate\Http\Request $r) =>
            \Illuminate\Cache\RateLimiting\Limit::perMinutes(10, 3)->by('unlock|'.$r->ip()));
        // v3 2FA code page: 10 tries a minute per IP (each code also dies after 5 wrong tries).
        \Illuminate\Support\Facades\RateLimiter::for('two-factor', fn (\Illuminate\Http\Request $r) =>
            \Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by('2fa|'.$r->ip()));
        // v3 forgot-password code page: 10 tries a minute per IP (each code also dies after 5 wrong tries).
        \Illuminate\Support\Facades\RateLimiter::for('reset-code', fn (\Illuminate\Http\Request $r) =>
            \Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by('reset|'.$r->ip()));

        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        // v2.2 real-time sync: every change to orders, bookings and payments becomes an event for the
        // customer's open tabs and the admin panel (see app/Observers/RealtimeObserver.php).
        Order::observe(RealtimeObserver::class);
        Booking::observe(RealtimeObserver::class);
        Payment::observe(RealtimeObserver::class);

        // New in-app notice → pops up in the customer's open tabs and updates the bell, no refresh needed.
        Event::listen(NotificationSent::class, function (NotificationSent $e) {
            if ($e->channel === 'database' && $e->notifiable instanceof \App\Models\User) {
                Realtime::toUser($e->notifiable->user_id, 'notification', ['notification_id' => $e->notification->id], 'n.'.$e->notification->id);
            }
        });

        // v2.2 guest shopping: signing in / registering moves the guest cart into the customer's cart.
        Event::listen(Login::class, function (Login $e) {
            app(CartService::class)->mergeGuestCart($e->user);
            if ($e->user instanceof \App\Models\User) {
                $e->user->forceFill([
                    'previous_login_at' => $e->user->last_login_at,
                    'previous_login_ip' => $e->user->last_login_ip,
                    'last_login_at' => now(),
                    'last_login_ip' => request()->ip(),
                ])->saveQuietly();
            }
        });

        // Home page data – loaded here so the page works whichever route/controller returns view('home').
        View::composer('home', function ($view) {
            $tonight = today()->toDateString();

            // Next free spa start for the shortest package (computed from bookings – no slot table).
            $nextSpa = null;
            $shortest = (int) Cache::remember('home:spa-shortest', 600, fn () => (int) SpaPackage::where('is_active', true)->min('duration_minutes'));
            if ($shortest) {
                $svc = app(\App\Services\BookingService::class);
                for ($d = today(); $d->lte(today()->addDays(7)) && ! $nextSpa; $d = $d->copy()->addDay()) {
                    $first = $svc->spaStartTimes($d, $shortest)[0] ?? null;
                    if ($first) $nextSpa = \Illuminate\Support\Carbon::parse($d->toDateString().' '.$first);
                }
            }

            // v2.2 performance: catalogue blocks change rarely → cached 10 min and cleared whenever an admin
            // edits a category, package, service, room type / room or review (see the listeners below).
            // Products (live stock), tonight's guests and the next free spa time stay live.
            $catalog = Cache::remember('home:catalog', 600, fn () => [
                'categories' => ProductCategory::where('is_active', true)->orderBy('name')->take(6)->get(),
                'packages' => SpaPackage::where('is_active', true)->orderBy('price')->take(3)->get(),
                'addons' => Service::where('is_active', true)->orderBy('price')->get(),
                'roomTypes' => RoomType::where('is_active', true)->withCount('rooms')->orderBy('price_per_night')->get(),
                'reviews' => ProductReview::with('user', 'product')->where('is_visible', true)->latest()->take(5)->get(),
                'avgRating' => round((float) ProductReview::where('is_visible', true)->avg('rating'), 1) ?: 4.9,
                'reviewCount' => ProductReview::where('is_visible', true)->count(),
                'petsServed' => Pet::count(),
            ]);

            $view->with($catalog + [
                'products' => Product::available()->with('inventory', 'category', 'animalCategory')->latest('product_id')->take(10)->get(),   // v5: home page product slider
                'guestsTonight' => Booking::active()->where('booking_type', 'hotel')
                    ->whereDate('hotel_checkin_date', '<=', $tonight)->whereDate('hotel_checkout_date', '>', $tonight)->count(),
                'nextSpa' => $nextSpa,
                'myPets' => Auth::check() ? Auth::user()->pets()->with('animalCategory')->get() : collect(),
            ]);
        });
        foreach ([ProductCategory::class, SpaPackage::class, Service::class, RoomType::class, \App\Models\Room::class, ProductReview::class, Pet::class] as $model) {
            $model::saved(function () { Cache::forget('home:catalog'); Cache::forget('home:spa-shortest'); });
            $model::deleted(function () { Cache::forget('home:catalog'); Cache::forget('home:spa-shortest'); });
        }

        // Payment method choices (Admin → Payment methods): checkout, order re-payment and 30% deposit pages.
        View::composer(['partials.methods', 'payments.gateway'], function ($view) {
            $view->with('paymentMethods', \App\Models\PaymentMethod::active()->get());
        });

        // Header: cart badge (guests too), user chip and notification bell.
        View::composer('layouts.app', function ($view) {
            $unread = 0;
            $latest = collect();
            if (Auth::check()) {
                $unread = Auth::user()->unreadNotifications()->count();
                $latest = Auth::user()->notifications()->take(5)->get();   // bell dropdown
            }
            $view->with([
                'cartCount' => app(CartService::class)->count(),
                'unreadNotices' => $unread,
                'latestNotices' => $latest,
            ]);
        });
    }
}
