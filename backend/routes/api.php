<?php
use App\Http\Controllers\{AccountController as A, AuthController as Auth, CatalogController as C};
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
    Route::get('pressing/me', [A::class, 'pressing'])->middleware('role:PRESSING');
    Route::middleware('role:PRESSING')->prefix('pressing/services')->group(function () {
        Route::get('/', [C::class, 'mine']);
        Route::post('/', [C::class, 'store']);
        Route::put('{service}', [C::class, 'update']);
    });
    Route::patch('livreur/availability', [A::class, 'availability'])->middleware('role:LIVREUR');

    Route::middleware('role:ADMIN')->prefix('admin')->group(function () {
        Route::get('pending', [A::class, 'pending']);
        Route::post('providers/{provider}/decision', [A::class, 'decideProvider']);
        Route::post('couriers/{courier}/decision', [A::class, 'decideCourier']);
        Route::post('users/{user}/suspend', [A::class, 'suspend']);
    });
});
