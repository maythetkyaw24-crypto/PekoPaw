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
use App\Services\CartService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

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
                    if ($first) {
                        $nextSpa = \Illuminate\Support\Carbon::parse($d->toDateString().' '.$first);
                    }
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
            $model::saved(function () {
                Cache::forget('home:catalog');
                Cache::forget('home:spa-shortest');
            });
            $model::deleted(function () {
                Cache::forget('home:catalog');
                Cache::forget('home:spa-shortest');
            });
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