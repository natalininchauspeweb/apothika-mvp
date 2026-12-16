<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\FamilyLinkController;
use App\Http\Controllers\Api\PatientPointsController;
use App\Http\Controllers\Api\PharmacyController;
use App\Http\Controllers\Api\PharmacyPointsController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\Api\RewardController;
use App\Http\Controllers\Api\TriviaController;
use App\Http\Controllers\PwaManifestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Recursos PWA White-Label (Manifest e íconos dinámicos)
|--------------------------------------------------------------------------
*/
Route::get('/manifest.webmanifest', [PwaManifestController::class, 'manifest']);
Route::get('/pwa-icon/{size}', [PwaManifestController::class, 'icon'])
    ->whereIn('size', ['192', '512']);

/*
|--------------------------------------------------------------------------
| Rutas Públicas (sin token)
|--------------------------------------------------------------------------
*/
Route::get('/pharmacies/{slug}/branding', [PharmacyController::class, 'showBranding']);

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

/*
|--------------------------------------------------------------------------
| Rutas Protegidas (requieren Bearer Token válido de Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Zona exclusiva Cliente (B2C)
    Route::prefix('patient')
        ->middleware('role:patient')
        ->group(function () {
            // Puntos, perfil y grupo familiar
            Route::get('/points', [PatientPointsController::class, 'summary']);
            Route::patch('/profile', [ProfileController::class, 'updateOwnProfile']);

            Route::get('/family', [FamilyLinkController::class, 'index']);
            Route::post('/family', [FamilyLinkController::class, 'store']);
            Route::get('/family/{familyLink}/points', [FamilyLinkController::class, 'summary'])
                ->whereNumber('familyLink');
            Route::delete('/family/{familyLink}', [FamilyLinkController::class, 'destroy'])
                ->whereNumber('familyLink');

            // Notificaciones Web Push (VAPID)
            Route::get('/push/config', [PushSubscriptionController::class, 'config']);
            Route::post('/push/subscribe', [PushSubscriptionController::class, 'store']);
            Route::delete('/push/subscribe', [PushSubscriptionController::class, 'destroy']);
            Route::post('/push/test', [PushSubscriptionController::class, 'sendTest'])
                ->middleware('throttle:10,1');

            // Catálogo de beneficios y cupones
            Route::get('/rewards', [RewardController::class, 'indexForPatient']);
            Route::post('/rewards/{reward}/redeem', [CouponController::class, 'redeem'])
                ->whereNumber('reward');
            Route::get('/coupons', [CouponController::class, 'indexForPatient']);

            // Trivias educativas estacionales
            Route::get('/trivias', [TriviaController::class, 'index']);
            Route::post('/trivias/{trivia}/answer', [TriviaController::class, 'answer'])
                ->whereNumber('trivia');
        });

    // Zona exclusiva Farmacia (B2B)
    Route::prefix('pharmacy')
        ->middleware('role:pharmacy')
        ->group(function () {
            // Analítica gerencial y operación en mostrador
            Route::get('/dashboard', [PharmacyPointsController::class, 'dashboard']);
            Route::get('/patients/lookup', [PharmacyPointsController::class, 'lookupPatient']);
            Route::post('/patients/offline', [PharmacyPointsController::class, 'registerOfflineClient']);
            Route::patch('/patients/{patient}', [ProfileController::class, 'updateClientByPharmacy'])
                ->whereNumber('patient');
            Route::post('/points/award', [PharmacyPointsController::class, 'awardPurchasePoints']);

            // CRUD de beneficios (POST /rewards/{reward} soporta multipart con imagen)
            Route::get('/rewards', [RewardController::class, 'indexForPharmacy']);
            Route::post('/rewards', [RewardController::class, 'store']);
            Route::match(['put', 'patch', 'post'], '/rewards/{reward}', [RewardController::class, 'update'])
                ->whereNumber('reward');
            Route::patch('/rewards/{reward}/toggle', [RewardController::class, 'toggleActive'])
                ->whereNumber('reward');
            Route::delete('/rewards/{reward}', [RewardController::class, 'destroy'])
                ->whereNumber('reward');

            // Validación de cupones y canje presencial en caja
            Route::post('/coupons/validate', [CouponController::class, 'validateInCounter']);
            Route::post('/patients/{patient}/redeem', [CouponController::class, 'redeemInCounter'])
                ->whereNumber('patient');

            // Personalización White-Label
            Route::post('/branding', [PharmacyController::class, 'updateBranding']);
        });
});