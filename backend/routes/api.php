<?php

use App\Http\Controllers\Api\V1\PublicWebsiteController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'message' => config('company.short_en').' Construction & Trading API is operational.',
            'data' => [
                'timezone' => config('app.timezone'),
                'currency' => 'SAR',
                'vat_rate' => 15.0,
            ],
        ]);
    });

    // Module A: Public Company Website Endpoints
    Route::prefix('public')->group(function (): void {
        Route::get('/overview', [PublicWebsiteController::class, 'overview']);
        Route::get('/projects', [PublicWebsiteController::class, 'projects']);
        Route::get('/catalog', [PublicWebsiteController::class, 'catalog']);
        Route::post('/inquiries', [PublicWebsiteController::class, 'storeInquiry']);
    });
});
