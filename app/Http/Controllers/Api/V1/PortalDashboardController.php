<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Project;
use App\Models\PublicInquiry;
use App\Models\PurchaseOrder;
use App\Models\SalesInvoice;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PortalDashboardController extends Controller
{
    use ApiResponse;

    /**
     * Return role-scoped summary KPIs & snapshot data for the authenticated user's section.
     */
    public function summary(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $section = $user->section;

        $inventorySectionMap = [
            'construction' => 'construction_site',
            'workshop' => 'workshop',
            'sales' => 'sales_store',
        ];

        $data = match ($section) {
            'admin_office' => $this->adminSummary(),
            'construction' => $this->constructionSummary($inventorySectionMap['construction']),
            'workshop' => $this->workshopSummary($inventorySectionMap['workshop']),
            'sales' => $this->salesSummary($inventorySectionMap['sales']),
            default => [],
        };

        return $this->success($data, "Dashboard loaded for {$section}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function adminSummary(): array
    {
        $warehouseToRole = [
            'construction_site' => 'construction',
            'workshop' => 'workshop',
            'sales_store' => 'sales',
        ];

        $lowStockCount = Inventory::with('product')
            ->get()
            ->filter(function (Inventory $inv) use ($warehouseToRole): bool {
                $product = $inv->product;
                if (! $product) {
                    return false;
                }
                $roleKey = $warehouseToRole[$inv->section] ?? null;
                $isRelevant = (float) $inv->quantity > 0
                    || $inv->section === 'main_warehouse'
                    || ($roleKey !== null && in_array($roleKey, $product->allowed_sections ?? [], true));

                return $isRelevant && (float) $inv->quantity <= (float) $product->reorder_level;
            })
            ->count();

        $totalInventoryValue = Inventory::with('product')
            ->get()
            ->sum(fn (Inventory $inv) => (float) $inv->quantity * (float) ($inv->product?->purchase_price ?? 0));

        return [
            'section' => 'admin_office',
            'kpis' => [
                'pending_pos' => PurchaseOrder::where('status', 'pending_approval')->count(),
                'approved_pos' => PurchaseOrder::where('status', 'approved')->count(),
                'active_projects' => Project::where('status', 'ongoing')->count(),
                'low_stock_alerts' => $lowStockCount,
                'inventory_valuation_sar' => round($totalInventoryValue, 2),
                'public_inquiries' => PublicInquiry::count(),
                'total_sales_sar' => round((float) SalesInvoice::sum('total_amount'), 2),
            ],
            'recent_inquiries' => PublicInquiry::with('product:id,sku,name_en,name_ar')
                ->latest()
                ->limit(5)
                ->get(),
            'section_stock_summary' => Inventory::selectRaw('section, COUNT(*) as sku_count, SUM(quantity) as total_units')
                ->groupBy('section')
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function constructionSummary(string $invSection): array
    {
        $stockItems = Inventory::with('product')
            ->where('section', $invSection)
            ->get()
            ->filter(fn (Inventory $inv) => $inv->product && ((float) $inv->quantity > 0 || in_array('construction', $inv->product->allowed_sections ?? [], true)));

        $allowedProducts = Product::where('is_purchasable', true)
            ->get()
            ->filter(fn (Product $p) => in_array('construction', $p->allowed_sections ?? [], true))
            ->count();

        return [
            'section' => 'construction',
            'kpis' => [
                'active_projects' => Project::where('status', 'ongoing')->count(),
                'site_skus_in_stock' => $stockItems->where('quantity', '>', 0)->count(),
                'allowed_catalog_items' => $allowedProducts,
                'my_pending_pos' => PurchaseOrder::where('section', 'construction')->where('status', 'pending_approval')->count(),
            ],
            'projects' => Project::whereIn('status', ['ongoing', 'planning'])->orderByDesc('id')->get(),
            'site_inventory' => $stockItems->take(6)->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function workshopSummary(string $invSection): array
    {
        $stockItems = Inventory::with('product')
            ->where('section', $invSection)
            ->get()
            ->filter(fn (Inventory $inv) => $inv->product && ((float) $inv->quantity > 0 || in_array('workshop', $inv->product->allowed_sections ?? [], true)));

        $finishedGoodsCount = Product::where('item_type', 'finished_good')->count();

        return [
            'section' => 'workshop',
            'kpis' => [
                'raw_skus_in_stock' => $stockItems->where('quantity', '>', 0)->count(),
                'finished_good_models' => $finishedGoodsCount,
                'workshop_pending_pos' => PurchaseOrder::where('section', 'workshop')->where('status', 'pending_approval')->count(),
                'total_units_on_floor' => (float) $stockItems->sum('quantity'),
            ],
            'workshop_inventory' => $stockItems->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function salesSummary(string $invSection): array
    {
        $stockItems = Inventory::with('product')
            ->where('section', $invSection)
            ->get()
            ->filter(fn (Inventory $inv) => $inv->product && ((float) $inv->quantity > 0 || in_array('sales', $inv->product->allowed_sections ?? [], true)));

        return [
            'section' => 'sales',
            'kpis' => [
                'sellable_skus' => Product::where('is_sellable', true)->count(),
                'store_units_ready' => (float) $stockItems->sum('quantity'),
                'invoices_issued' => SalesInvoice::count(),
                'total_revenue_sar' => round((float) SalesInvoice::sum('total_amount'), 2),
                'restock_pending_pos' => PurchaseOrder::where('section', 'sales')->where('status', 'pending_approval')->count(),
            ],
            'store_inventory' => $stockItems->values(),
        ];
    }
}
