<?php

use App\Http\Controllers\Auth\AuthProfileController;
use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Middleware\PreventAccessFromTenantDomains;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;

Route::middleware([InitializeTenancyByDomain::class])->group(function () {
    Route::get('/', [AuthProfileController::class, 'edit'])
        ->name('edit');

    Route::patch('/', [AuthProfileController::class, 'update'])
        ->name('update');

    Route::put('/senha', [AuthProfileController::class, 'updatePassword'])
        ->name('password.update');

    Route::delete('/', [AuthProfileController::class, 'destroy'])
        ->name('destroy');

    Route::get('/foto', [AuthProfileController::class, 'showFoto'])
        ->name('foto.show');

    // POST: upload de arquivo pelo Inertia não funciona com PUT/PATCH.
    Route::post('/foto', [AuthProfileController::class, 'updateFoto'])
        ->name('foto.update');

    Route::delete('/foto', [AuthProfileController::class, 'destroyFoto'])
        ->name('foto.destroy');
});

// Passkeys: só no painel central (o login com passkey não existe nos parceiros).
Route::middleware([PreventAccessFromTenantDomains::class])->prefix('passkeys')->name('passkeys.')->group(function () {
    Route::post('/opcoes', [PasskeyController::class, 'opcoes'])
        ->middleware('throttle:10,1')
        ->name('opcoes');

    Route::post('/', [PasskeyController::class, 'store'])
        ->name('store');

    Route::delete('/{passkey}', [PasskeyController::class, 'destroy'])
        ->whereNumber('passkey')
        ->name('destroy');
});
