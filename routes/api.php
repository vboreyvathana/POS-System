<?php

use App\Http\Controllers\Business\BusinessProfileController;
use App\Http\Controllers\Business\StoreController;
use App\Http\Controllers\Registration\RegistrationRequestController;
use App\Http\Controllers\Root\RegistrationReviewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | 2. Business Registration and Approval
    |--------------------------------------------------------------------------
    */

    // Applicant (public, no login). Reference code + email.
    Route::prefix('registration-requests')->middleware('throttle:10,1')->group(function () {
        Route::post('/', [RegistrationRequestController::class, 'store']);
        Route::get('{reference}', [RegistrationRequestController::class, 'show']);
        Route::post('{reference}/documents', [RegistrationRequestController::class, 'uploadDocuments']);
        Route::post('{reference}/cancel', [RegistrationRequestController::class, 'cancel']);
    });

    // ROOT
    Route::prefix('root/registration-requests')->middleware(['auth:sanctum', 'account:root'])->group(function () {
        Route::get('/', [RegistrationReviewController::class, 'index']);
        Route::get('{registrationRequest}', [RegistrationReviewController::class, 'show']);
        Route::get('{registrationRequest}/documents/{document}', [RegistrationReviewController::class, 'downloadDocument'])
            ->scopeBindings();
        Route::post('{registrationRequest}/request-information', [RegistrationReviewController::class, 'requestInformation']);
        Route::post('{registrationRequest}/approve', [RegistrationReviewController::class, 'approve']);
        Route::post('{registrationRequest}/reject', [RegistrationReviewController::class, 'reject']);
    });

    /*
    |--------------------------------------------------------------------------
    | 3. Business and Store Management (OWNER)
    |--------------------------------------------------------------------------
    | Managers (MGR*) will be added by the Staff Management module (permissions).
    */
    Route::middleware(['auth:sanctum', 'account:owner'])->group(function () {
        Route::get('business', [BusinessProfileController::class, 'show']);
        Route::put('business', [BusinessProfileController::class, 'update']);

        Route::get('stores', [StoreController::class, 'index']);
        Route::post('stores', [StoreController::class, 'store']);
        Route::get('stores/{id}', [StoreController::class, 'show']);
        Route::put('stores/{id}', [StoreController::class, 'update']);
        Route::post('stores/{id}/deactivate', [StoreController::class, 'deactivate']);
        Route::post('stores/{id}/reactivate', [StoreController::class, 'reactivate']);
    });
});
