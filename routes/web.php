<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| USER SIDE – follows the "Pet Service Platform – User System Flowchart"
| Browsing is public. Pet, delivery address and booking/order actions require login.
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');                                   // 04 Home page

// Product shopping (public browsing)
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');                         // 05 Shop
Route::get('/shop/{product}', [ShopController::class, 'show'])->name('shop.show');                 // 06 Product details

// QR code image of a payment method (streamed from storage – no `storage:link` needed)
Route::get('/payment-methods/{paymentMethod}/qr', [PaymentController::class, 'qr'])->name('payment-methods.qr');

// Online payment gateway webhook (server-to-server, signed – no login, no CSRF token; see bootstrap/app.php)
Route::post('/payments/webhook/{provider}', \App\Http\Controllers\PaymentWebhookController::class)->middleware('throttle:60,1')->name('payments.webhook');

// PekoPay Sandbox – the free demo gateway's hosted checkout page (with a real gateway this lives on their website).
// Switched off unless PAYMENT_DRIVER=sandbox.
if (config('payments.driver') === 'sandbox') Route::prefix('sandbox/pekopay')->name('sandbox.pekopay.')->group(function () {
    Route::get('/checkout/{reference}', [\App\Http\Controllers\Sandbox\PekoPayController::class, 'show'])->name('show');
    Route::post('/checkout/{reference}/pay', [\App\Http\Controllers\Sandbox\PekoPayController::class, 'pay'])->middleware('throttle:20,1')->name('pay');
    Route::post('/checkout/{reference}/cancel', [\App\Http\Controllers\Sandbox\PekoPayController::class, 'cancel'])->name('cancel');
});

// Pet hotel rooms (public)
Route::get('/hotel', [HotelController::class, 'index'])->name('hotel.index');                     // 18 Rooms & suites

// Spa packages & add-on services (v2.2: public – booking itself needs an account)
Route::get('/spa-care', [SpaController::class, 'index'])->name('spa.index');

// Cart (v2.2: open to guests – the cart is kept in the session and merged into the account on sign-in).
// Checkout, orders and bookings below still require an account.
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');                           // 07 Cart
Route::get('/cart/summary', [CartController::class, 'summary'])->name('cart.summary');
Route::post('/cart', [CartController::class, 'store'])->middleware('throttle:60,1')->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->middleware('throttle:120,1')->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy');

// Account: sign in / create account
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');                      // 01 Sign in
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/login/unlock-request', [AuthController::class, 'requestUnlock'])->middleware('throttle:unlock-request')->name('login.unlock');   // v3 locked → ask admin
    // v3 two-step sign-in (2FA) for admins: enter the e-mailed 6-digit code
    Route::get('/login/code', [\App\Http\Controllers\TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('/login/code', [\App\Http\Controllers\TwoFactorController::class, 'verify'])->middleware('throttle:two-factor')->name('two-factor.verify');
    Route::post('/login/code/resend', [\App\Http\Controllers\TwoFactorController::class, 'resend'])->middleware('throttle:two-factor')->name('two-factor.resend');
    Route::post('/login/code/cancel', [\App\Http\Controllers\TwoFactorController::class, 'cancel'])->name('two-factor.cancel');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');             // 02 Create account
    Route::post('/register', [AuthController::class, 'register']);

    // Password reset (Laravel password broker: password_reset_tokens table, 60-minute signed token)
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    // v3: the reset e-mail also has a 6-digit code – type it here instead of tapping the button
    Route::get('/forgot-password/code', [PasswordResetController::class, 'code'])->name('password.code');
    Route::post('/forgot-password/code', [PasswordResetController::class, 'verifyCode'])->middleware('throttle:reset-code')->name('password.code.verify');
    Route::post('/forgot-password/code/resend', [PasswordResetController::class, 'resendCode'])->middleware('throttle:reset-code')->name('password.code.resend');
});
// Reset link from the e-mail – works signed in or out (v2.2: "Forgot password?" in Profile → Change password).
Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');     // Logout

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [Account\DashboardController::class, 'index'])->name('dashboard');     // 03 User dashboard

    // Cart → Order & invoice → Delivery address → Payment method → Mock gateway → Receipt
    Route::get('/checkout/invoice', [CheckoutController::class, 'invoice'])->name('checkout.invoice'); // 08 Order & invoice
    Route::get('/checkout/address', [CheckoutController::class, 'address'])->name('checkout.address'); // 09 Delivery address
    Route::post('/checkout/address', [CheckoutController::class, 'saveAddress'])->name('checkout.address.save');
    Route::get('/checkout/payment', [CheckoutController::class, 'payment'])->name('checkout.payment'); // 10 Payment method
    Route::post('/checkout/place', [CheckoutController::class, 'place'])->name('checkout.place');
    Route::match(['get', 'post'], '/orders/{order}/pay', [CheckoutController::class, 'payOrder'])->name('orders.pay');
    Route::get('/pay/{payment}', [PaymentController::class, 'gateway'])->name('pay.gateway');         // 11 Mock payment gateway
    Route::post('/pay/{payment}', [PaymentController::class, 'result'])->name('pay.result');
    Route::get('/pay/{payment}/return', [PaymentController::class, 'returnFromGateway'])->name('pay.return');      // back from the online gateway
    Route::post('/pay/{payment}/submit', [PaymentController::class, 'submit'])->name('pay.submit');          // "I have paid" (QR / transfer)
    Route::get('/pay/{payment}/proof', [PaymentController::class, 'proof'])->name('pay.proof');
    Route::get('/orders/{order}', [Account\OrderController::class, 'show'])->name('account.orders.show'); // 12 Receipt
    Route::post('/orders/{order}/return', [Account\OrderController::class, 'requestReturn'])->name('account.orders.return');
    Route::post('/orders/{order}/received', [Account\OrderController::class, 'received'])->name('account.orders.received');
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');

    // Spa booking: pet → packages & services → date & time → 30% deposit → token
    Route::get('/spa', [SpaController::class, 'pet'])->name('spa.pet');                              // 13 Select your pet
    Route::post('/spa', [SpaController::class, 'savePet'])->name('spa.pet.save');
    Route::get('/spa/services', [SpaController::class, 'services'])->name('spa.services');           // 14 Packages & services
    Route::post('/spa/services', [SpaController::class, 'saveServices'])->name('spa.services.save');
    Route::get('/spa/date-time', [SpaController::class, 'datetime'])->name('spa.datetime');          // 15 Date & time
    Route::post('/spa/book', [SpaController::class, 'book'])->name('spa.book');

    // Hotel booking: room type → pets & stay dates → 30% deposit → token
    Route::get('/hotel/{roomType}/stay', [HotelController::class, 'stay'])->name('hotel.stay');       // 19 Pets & stay dates
    Route::post('/hotel/{roomType}/book', [HotelController::class, 'book'])->name('hotel.book');

    // Bookings: deposit, token receipt, cancel
    Route::get('/bookings/{booking}/deposit', [Account\BookingController::class, 'deposit'])->name('bookings.deposit'); // 16 / 20
    Route::post('/bookings/{booking}/deposit', [Account\BookingController::class, 'payDeposit'])->name('bookings.deposit.pay');
    Route::get('/bookings/{booking}', [Account\BookingController::class, 'show'])->name('account.bookings.show');      // 17 / 21 Token
    Route::get('/bookings/{booking}/cancel', [Account\BookingController::class, 'cancel'])->name('bookings.cancel');  // 25 Cancel
    Route::post('/bookings/{booking}/cancel', [Account\BookingController::class, 'confirmCancel'])->name('bookings.cancel.confirm');

    // Order history (tabs: product orders · spa bookings · hotel bookings)
    Route::get('/order-history', [Account\HistoryController::class, 'index'])->name('history');      // 22–24

    // Profile management
    Route::get('/profile', [Account\ProfileController::class, 'show'])->name('profile');             // 26 Profile
    Route::put('/profile', [Account\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [Account\ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/password/forgot', [PasswordResetController::class, 'emailSignedIn'])->middleware('throttle:3,1')->name('profile.password.forgot');
    Route::get('/profile/pets/create', [Account\PetController::class, 'create'])->name('pets.create'); // 27 Add / edit pet
    Route::post('/profile/pets', [Account\PetController::class, 'store'])->name('pets.store');
    Route::get('/profile/pets/{pet}/edit', [Account\PetController::class, 'edit'])->name('pets.edit');
    Route::put('/profile/pets/{pet}', [Account\PetController::class, 'update'])->name('pets.update');
    Route::delete('/profile/pets/{pet}', [Account\PetController::class, 'destroy'])->name('pets.destroy');
    Route::get('/profile/addresses/create', [Account\AddressController::class, 'create'])->name('addresses.create'); // 28
    Route::post('/profile/addresses', [Account\AddressController::class, 'store'])->name('addresses.store');
    Route::get('/profile/addresses/{address}/edit', [Account\AddressController::class, 'edit'])->name('addresses.edit');
    Route::put('/profile/addresses/{address}', [Account\AddressController::class, 'update'])->name('addresses.update');
    Route::patch('/profile/addresses/{address}/default', [Account\AddressController::class, 'setDefault'])->name('addresses.default');
    Route::delete('/profile/addresses/{address}', [Account\AddressController::class, 'destroy'])->name('addresses.destroy');

    Route::get('/notifications', [Account\NotificationController::class, 'index'])->name('account.notifications');
    Route::post('/notifications/read-all', [Account\NotificationController::class, 'readAll'])->name('account.notifications.read');

    // v2.2 real-time sync (customer website and admin panel) – see app/Support/Realtime.php
    Route::get('/realtime/poll', [\App\Http\Controllers\RealtimeController::class, 'poll'])->name('realtime.poll');
    Route::get('/realtime/stream', [\App\Http\Controllers\RealtimeController::class, 'stream'])->name('realtime.stream');
});

/*
|--------------------------------------------------------------------------
| Admin panel (admin role only)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::post('/security/seen', [Admin\DashboardController::class, 'securitySeen'])->name('security.seen');   // v3

    Route::get('/profile', [Admin\ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [Admin\ProfileController::class, 'password'])->name('profile.password');

    // 1. Product & Inventory Management
    Route::resource('products', Admin\ProductController::class)->except('show');
    Route::get('/products/{product}/delete', [Admin\ProductController::class, 'confirmDelete'])->name('products.delete');
    Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

    // 2. Order Management (paid orders → packaging → shipped → delivered → completed / returned)
    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/action', [Admin\OrderController::class, 'action'])->name('orders.action');
    Route::post('/orders-bulk', [Admin\OrderController::class, 'bulk'])->name('orders.bulk');
    Route::post('/orders-automation', [Admin\OrderController::class, 'automation'])->name('orders.automation');   // v2.3

    // Payment check (receipts uploaded by customers)
    Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::patch('/payments/{payment}/approve', [Admin\PaymentController::class, 'approve'])->name('payments.approve');
    Route::patch('/payments/{payment}/reject', [Admin\PaymentController::class, 'reject'])->name('payments.reject');

    // Payment methods (KBZPay, WavePay, Bank Transfer …) with QR code upload
    Route::get('/payment-methods', [Admin\PaymentMethodController::class, 'index'])->name('payment-methods.index');
    Route::post('/payment-methods', [Admin\PaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::put('/payment-methods/{paymentMethod}', [Admin\PaymentMethodController::class, 'update'])->name('payment-methods.update');
    Route::patch('/payment-methods/{paymentMethod}/toggle', [Admin\PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle');
    Route::delete('/payment-methods/{paymentMethod}', [Admin\PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');

    // 3. Booking Management (hotel & spa)
    Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings/check-token', [Admin\BookingController::class, 'checkToken'])->name('bookings.check-token');
    Route::get('/bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/confirm', [Admin\BookingController::class, 'confirm'])->name('bookings.confirm');
    Route::post('/bookings/{booking}/cancel', [Admin\BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/arrive', [Admin\BookingController::class, 'arrive'])->name('bookings.arrive');
    Route::post('/bookings/{booking}/finish', [Admin\BookingController::class, 'finish'])->name('bookings.finish');
    Route::post('/bookings/{booking}/balance', [Admin\BookingController::class, 'collectBalance'])->name('bookings.balance');
    Route::post('/bookings/{booking}/remind', [Admin\BookingController::class, 'remind'])->name('bookings.remind');

    // 4. User & Pet Management (pets are view only)
    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::patch('/users/{user}/active', [Admin\UserController::class, 'toggleActive'])->name('users.toggle');
    Route::patch('/users/{user}/unlock', [Admin\UserController::class, 'unlock'])->name('users.unlock');            // v3 sign-in lock
    Route::get('/users/{user}/pets/{pet}', [Admin\UserController::class, 'pet'])->name('users.pet');

    // 5. Reports & Analytics
    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/{format}', [Admin\ReportController::class, 'export'])->name('reports.export');

    // Availability (computed from bookings – there are no slot tables)
    Route::get('/schedule/spa', [Admin\ScheduleController::class, 'spa'])->name('schedule.spa');
    Route::get('/schedule/hotel', [Admin\ScheduleController::class, 'hotel'])->name('schedule.hotel');

    // Catalog settings: spa packages, stand-alone add-on services, room types & rooms, reviews
    Route::get('/spa', [Admin\SpaController::class, 'index'])->name('spa.index');
    Route::post('/spa/packages', [Admin\SpaController::class, 'storePackage'])->name('spa.packages.store');
    Route::put('/spa/packages/{package}', [Admin\SpaController::class, 'updatePackage'])->name('spa.packages.update');
    Route::post('/spa/services', [Admin\SpaController::class, 'storeService'])->name('spa.services.store');
    Route::put('/spa/services/{service}', [Admin\SpaController::class, 'updateService'])->name('spa.services.update');
    Route::get('/hotel', [Admin\HotelController::class, 'index'])->name('hotel.index');
    Route::post('/hotel/room-types', [Admin\HotelController::class, 'storeType'])->name('hotel.types.store');
    Route::put('/hotel/room-types/{roomType}', [Admin\HotelController::class, 'updateType'])->name('hotel.types.update');
    Route::post('/hotel/rooms', [Admin\HotelController::class, 'storeRoom'])->name('hotel.rooms.store');
    Route::patch('/hotel/rooms/{room}', [Admin\HotelController::class, 'updateRoom'])->name('hotel.rooms.update');
    Route::get('/reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}', [Admin\ReviewController::class, 'toggle'])->name('reviews.toggle');
});
