<?php

use App\Http\Controllers\Api\V1\AdminReportsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\PortalDashboardController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\PublicWebsiteController;
use App\Http\Controllers\Api\V1\PurchaseOrderController;
use App\Http\Controllers\Api\V1\SalesInvoiceController;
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

    // Module B: Authentication & RBAC Endpoints
    Route::prefix('auth')->group(function (): void {
        Route::get('/demo-roles', [AuthController::class, 'demoRoles']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/demo-login', [AuthController::class, 'demoLogin']);

        Route::middleware('auth:api')->group(function (): void {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/refresh', [AuthController::class, 'refresh']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // Protected ERP Portal Endpoints
    Route::middleware('auth:api')->group(function (): void {
        Route::prefix('portal')->group(function (): void {
            Route::get('/dashboard', [PortalDashboardController::class, 'summary']);

            Route::middleware('section:admin_office')->get('/admin/ping', fn () => response()->json([
                'success' => true,
                'message' => 'Admin Office RBAC verified.',
                'data' => ['section' => 'admin_office'],
            ]));

            Route::middleware('section:construction')->get('/construction/ping', fn () => response()->json([
                'success' => true,
                'message' => 'Construction RBAC verified.',
                'data' => ['section' => 'construction'],
            ]));

            Route::middleware('section:workshop')->get('/workshop/ping', fn () => response()->json([
                'success' => true,
                'message' => 'Workshop RBAC verified.',
                'data' => ['section' => 'workshop'],
            ]));

            Route::middleware('section:sales')->get('/sales/ping', fn () => response()->json([
                'success' => true,
                'message' => 'Sales RBAC verified.',
                'data' => ['section' => 'sales'],
            ]));
        });

        // Module C: Purchase Orders & Approval Workflow
        Route::prefix('purchase-orders')->group(function (): void {
            Route::get('/', [PurchaseOrderController::class, 'index']);
            Route::get('/catalog', [PurchaseOrderController::class, 'catalog']);
            Route::get('/{purchaseOrder}', [PurchaseOrderController::class, 'show']);

            Route::middleware('section:construction,workshop,sales')
                ->post('/', [PurchaseOrderController::class, 'store']);

            Route::middleware('section:admin_office')->group(function (): void {
                Route::put('/{purchaseOrder}/review', [PurchaseOrderController::class, 'review']);
                Route::post('/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive']);
            });
        });

        // Module D: Inventory & Consumption
        Route::prefix('inventory')->group(function (): void {
            Route::get('/', [InventoryController::class, 'index']);
            Route::get('/movements', [InventoryController::class, 'movements']);

            Route::middleware('section:construction,workshop')
                ->post('/consume', [InventoryController::class, 'consume']);

            Route::middleware('section:workshop')
                ->post('/workshop-transfer', [InventoryController::class, 'workshopTransfer']);

            Route::middleware('section:admin_office')
                ->post('/adjust', [InventoryController::class, 'adjust']);
        });

        // Module E: Sales & Invoicing (15% VAT + ZATCA Interface)
        Route::prefix('sales')->group(function (): void {
            Route::middleware('section:sales')->group(function (): void {
                Route::get('/catalog', [SalesInvoiceController::class, 'catalog']);
                Route::post('/invoices', [SalesInvoiceController::class, 'store']);
            });

            Route::middleware('section:sales,admin_office')->group(function (): void {
                Route::get('/invoices', [SalesInvoiceController::class, 'index']);
                Route::get('/invoices/{salesInvoice}', [SalesInvoiceController::class, 'show']);
                Route::post('/invoices/{salesInvoice}/reverify-zatca', [SalesInvoiceController::class, 'reverifyZatca']);
            });
        });

        // Module F: Admin Reports Dashboard
        Route::middleware('section:admin_office')
            ->get('/reports/admin', [AdminReportsController::class, 'summary']);

        // Inventory Item Master Catalog CRUD (Admin Office)
        Route::middleware('section:admin_office')->prefix('products')->group(function (): void {
            Route::get('/', [ProductController::class, 'index']);
            Route::post('/', [ProductController::class, 'store']);
            Route::put('/{product}', [ProductController::class, 'update']);
        });
    });
});
