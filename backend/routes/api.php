<?php
use App\Http\Controllers\{AccountController as A, AuthController as Auth, CatalogController as C, FulfilmentController as F, MissionController as M, OrderController as O, FinanceController as Fi, FeedbackController as Fb, UnblockController as U, AdminController as Ad, DocumentController as D, DashboardController as Db, PaymentController as P};
use App\Http\Middleware\EnsureActive;
use App\Models\Zone;
use Illuminate\Support\Facades\Route;

Route::get('zones', fn () => Zone::where('active', true)->get(['id', 'name', 'type', 'parent_id']));

Route::get('pressings', [C::class, 'pressings']);
Route::get('pressings/{provider}', [C::class, 'show']);

Route::middleware('throttle:auth')->prefix('auth')->group(function () {
    Route::post('register', [Auth::class, 'register']);
    Route::post('verify', [Auth::class, 'verify']);
    Route::post('login', [Auth::class, 'login']);
    Route::post('forgot', [Auth::class, 'forgot']);
    Route::post('reset', [Auth::class, 'reset']);
});

Route::middleware(['auth:sanctum', EnsureActive::class])->group(function () {
    Route::get('me', [Auth::class, 'me']);
    Route::post('logout', [Auth::class, 'logout']);
    Route::get('documents', [D::class, 'mine']);
    Route::post('documents', [D::class, 'store']);
    Route::get('account/balance', [Fi::class, 'mine']);
    Route::get('orders/{order}/feedback', [Fb::class, 'show']);
    Route::post('orders/{order}/reviews', [Fb::class, 'review']);
    Route::post('orders/{order}/disputes', [Fb::class, 'dispute']);
    Route::get('pressing/me', [A::class, 'pressing'])->middleware('role:PRESSING');
    Route::middleware('role:PRESSING')->prefix('pressing/services')->group(function () {
        Route::get('/', [C::class, 'mine']);
        Route::post('/', [C::class, 'store']);
        Route::put('{service}', [C::class, 'update']);
    });
    Route::middleware('role:CLIENT')->group(function () {
        Route::get('orders', [O::class, 'mine']);
        Route::post('orders', [O::class, 'store']);
        Route::post('orders/{order}/cancel', [O::class, 'cancel']);
        Route::post('orders/{order}/payment', [P::class, 'declare']);
    });
    Route::middleware('role:PRESSING')->group(function () {
        Route::post('pressing/orders/{order}/mission', [M::class, 'publish']);
        Route::post('pressing/missions/{mission}/select', [M::class, 'select']);
        Route::post('pressing/missions/{mission}/receive', [M::class, 'receive']);
        Route::post('pressing/orders/{order}/received', [F::class, 'receiveDropoff']);
        Route::post('pressing/orders/{order}/status', [F::class, 'advance']);
        Route::post('pressing/orders/{order}/handover', [F::class, 'handToClient']);
        Route::post('pressing/missions/{mission}/handover', [M::class, 'handover']);
        Route::post('pressing/missions/{mission}/release', [U::class, 'remove']);
        Route::post('pressing/missions/{mission}/reschedule', [U::class, 'reschedule']);
        Route::get('pressing/dashboard', [Db::class, 'pressing']);
        Route::get('pressing/orders', [O::class, 'received']);
        Route::post('pressing/orders/{order}/decision', [O::class, 'decide']);
    });
    Route::middleware('role:LIVREUR')->prefix('livreur')->group(function () {
        Route::get('me', [M::class, 'profile']);
        Route::get('missions/available', [M::class, 'available']);
        Route::get('missions', [M::class, 'mine']);
        Route::post('missions/{mission}/apply', [M::class, 'apply']);
        Route::post('missions/{mission}/collect', [M::class, 'collect']);
        Route::post('missions/{mission}/deliver', [M::class, 'deliver']);
        Route::post('missions/{mission}/withdraw', [U::class, 'withdraw']);
    });
    Route::patch('livreur/availability', [A::class, 'availability'])->middleware('role:LIVREUR');

    Route::middleware('role:ADMIN')->prefix('admin')->group(function () {
        Route::get('disputes', [Fb::class, 'disputes']);
        Route::post('disputes/{dispute}/resolve', [Fb::class, 'resolve'])->whereNumber('dispute');
        Route::get('users/{user}/documents', [D::class, 'ofUser']);
        Route::get('documents/{document}', [D::class, 'download'])->whereNumber('document');
        Route::get('dashboard', [Db::class, 'admin']);
        Route::get('users', [Ad::class, 'users']);
        Route::post('users/{user}/reactivate', [Ad::class, 'reactivate']);
        Route::get('settings', [Ad::class, 'settings']);
        Route::put('settings', [Ad::class, 'saveSettings']);
        Route::get('zones', [Ad::class, 'zones']);
        Route::post('zones', [Ad::class, 'addZone']);
        Route::put('zones/{zone}', [Ad::class, 'updateZone']);
        Route::get('locked', [U::class, 'locked']);
        Route::post('missions/{mission}/unlock', [U::class, 'unlockMission']);
        Route::post('orders/{order}/unlock', [U::class, 'unlockOrder']);
        Route::get('finances', [Fi::class, 'overview']);
        Route::post('users/{user}/settlements', [Fi::class, 'settle']);
        Route::get('payments', [P::class, 'toCheck']);
        Route::post('payments/{payment}/decision', [P::class, 'decide']);
        Route::get('pending', [A::class, 'pending']);
        Route::post('providers/{provider}/decision', [A::class, 'decideProvider']);
        Route::post('couriers/{courier}/decision', [A::class, 'decideCourier']);
        Route::post('users/{user}/suspend', [A::class, 'suspend']);
    });
});
