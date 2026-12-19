<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\SalesInvoice;
use App\Models\StockMovement;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class AdminReportsController extends Controller
{
    use ApiResponse;

    private const PO_SECTIONS = ['construction', 'workshop', 'sales'];

    private const PO_STATUSES = ['pending_approval', 'approved', 'received', 'cancelled'];

    private const WAREHOUSE_SECTIONS = ['construction_site', 'workshop', 'sales_store', 'main_warehouse'];

    private const WAREHOUSE_TO_ROLE = [
        'construction_site' => 'construction',
        'workshop' => 'workshop',
        'sales_store' => 'sales',
    ];

    /**
     * Module F: Executive Admin Reports (PO Analytics, Inventory Valuation, Sales vs Purchasing, Project Costs).
     */
    public function summary(): JsonResponse
    {
        return $this->success([
            'generated_at' => now('Asia/Riyadh')->toIso8601String(),
            'currency' => 'SAR',
            'po_analytics' => $this->poAnalytics(),
            'inventory_valuation' => $this->inventoryValuation(),
            'sales_vs_purchasing' => $this->salesVsPurchasing(),
            'project_material_costs' => $this->projectMaterialCosts(),
        ], 'Admin executive reports generated.');
    }

    /**
     * Counts & total SAR value of Pending vs Approved vs Received vs Cancelled POs grouped by section.
     *
     * @return array<string, mixed>
     */
    private function poAnalytics(): array
    {
        $orders = PurchaseOrder::all(['id', 'section', 'status', 'total_amount']);

        $bySection = [];
        foreach (self::PO_SECTIONS as $section) {
            $sectionOrders = $orders->where('section', $section);
            $statuses = [];
            foreach (self::PO_STATUSES as $status) {
                $filtered = $sectionOrders->where('status', $status);
                $statuses[$status] = [
                    'count' => $filtered->count(),
                    'total_sar' => round((float) $filtered->sum('total_amount'), 2),
                ];
            }

            $bySection[] = [
                'section' => $section,
                'total_count' => $sectionOrders->count(),
                'total_sar' => round((float) $sectionOrders->sum('total_amount'), 2),
                'statuses' => $statuses,
            ];
        }

        $overallStatuses = [];
        foreach (self::PO_STATUSES as $status) {
            $filtered = $orders->where('status', $status);
            $overallStatuses[$status] = [
                'count' => $filtered->count(),
                'total_sar' => round((float) $filtered->sum('total_amount'), 2),
            ];
        }

        return [
            'by_section' => $bySection,
            'overall' => [
                'total_count' => $orders->count(),
                'total_sar' => round((float) $orders->sum('total_amount'), 2),
                'statuses' => $overallStatuses,
            ],
        ];
    }

    /**
     * Current stock levels and total SAR value per warehouse section, plus Low-Stock alerts.
     *
     * @return array<string, mixed>
     */
    private function inventoryValuation(): array
    {
        $inventories = Inventory::with('product')->get();

        $bySection = [];
        $lowStockAlerts = [];
        $grandValuation = 0.0;
        $grandUnits = 0.0;

        foreach (self::WAREHOUSE_SECTIONS as $warehouse) {
            $rows = $inventories->where('section', $warehouse)->filter(function (Inventory $inv): bool {
                $product = $inv->product;
                if (! $product) {
                    return false;
                }
                if ((float) $inv->quantity > 0 || $inv->section === 'main_warehouse') {
                    return true;
                }
                $role = self::WAREHOUSE_TO_ROLE[$inv->section] ?? null;

                return $role !== null && in_array($role, $product->allowed_sections ?? [], true);
            });

            $sectionCostValue = 0.0;
            $sectionRetailValue = 0.0;
            $sectionUnits = 0.0;
            $sectionLowCount = 0;

            foreach ($rows as $inv) {
                $qty = (float) $inv->quantity;
                $cost = (float) ($inv->product->purchase_price ?? 0);
                $retail = (float) ($inv->product->selling_price ?? $cost);
                $reorder = (int) ($inv->product->reorder_level ?? 0);

                $sectionUnits += $qty;
                $sectionCostValue += ($qty * $cost);
                $sectionRetailValue += ($qty * $retail);

                if ($qty <= $reorder) {
                    $sectionLowCount++;
                    $lowStockAlerts[] = [
                        'product_id' => $inv->product_id,
                        'sku' => $inv->product->sku,
                        'name_en' => $inv->product->name_en,
                        'name_ar' => $inv->product->name_ar,
                        'unit' => $inv->product->unit,
                        'section' => $warehouse,
                        'current_qty' => $qty,
                        'reorder_level' => $reorder,
                        'shortage_qty' => max(0, $reorder - $qty),
                    ];
                }
            }

            $grandValuation += $sectionCostValue;
            $grandUnits += $sectionUnits;

            $bySection[] = [
                'section' => $warehouse,
                'sku_count' => $rows->count(),
                'total_units' => round($sectionUnits, 2),
                'cost_valuation_sar' => round($sectionCostValue, 2),
                'retail_valuation_sar' => round($sectionRetailValue, 2),
                'low_stock_count' => $sectionLowCount,
            ];
        }

        return [
            'by_section' => $bySection,
            'total_valuation_sar' => round($grandValuation, 2),
            'total_units' => round($grandUnits, 2),
            'low_stock_count' => count($lowStockAlerts),
            'low_stock_alerts' => $lowStockAlerts,
        ];
    }

    /**
     * Total PO spend (approved + received) vs Total Sales revenue.
     *
     * @return array<string, mixed>
     */
    private function salesVsPurchasing(): array
    {
        $approvedPoSpend = (float) PurchaseOrder::whereIn('status', ['approved', 'received'])->sum('total_amount');
        $receivedPoSpend = (float) PurchaseOrder::where('status', 'received')->sum('total_amount');
        $pendingPoExposure = (float) PurchaseOrder::where('status', 'pending_approval')->sum('total_amount');

        $invoices = SalesInvoice::all(['id', 'invoice_type', 'subtotal', 'vat_amount', 'total_amount']);
        $salesNet = (float) $invoices->sum('subtotal');
        $salesVat = (float) $invoices->sum('vat_amount');
        $salesGross = (float) $invoices->sum('total_amount');

        $b2c = $invoices->where('invoice_type', 'simplified_b2c');
        $b2b = $invoices->where('invoice_type', 'standard_b2b');

        return [
            'approved_po_spend_sar' => round($approvedPoSpend, 2),
            'received_po_spend_sar' => round($receivedPoSpend, 2),
            'pending_po_exposure_sar' => round($pendingPoExposure, 2),
            'sales_net_excl_vat_sar' => round($salesNet, 2),
            'sales_vat_collected_sar' => round($salesVat, 2),
            'sales_revenue_incl_vat_sar' => round($salesGross, 2),
            'net_position_sar' => round($salesGross - $approvedPoSpend, 2),
            'invoice_count' => $invoices->count(),
            'b2c' => [
                'count' => $b2c->count(),
                'total_sar' => round((float) $b2c->sum('total_amount'), 2),
            ],
            'b2b' => [
                'count' => $b2b->count(),
                'total_sar' => round((float) $b2b->sum('total_amount'), 2),
            ],
        ];
    }

    /**
     * Total approved/received PO spend grouped by Construction Project.
     *
     * @return list<array<string, mixed>>
     */
    private function projectMaterialCosts(): array
    {
        $projects = Project::orderByDesc('id')->get();
        $constructionPos = PurchaseOrder::where('section', 'construction')
            ->whereNotNull('project_id')
            ->get(['id', 'project_id', 'status', 'total_amount']);

        $consumptionMovements = StockMovement::with('product:id,purchase_price')
            ->where('reference_type', 'project_consumption')
            ->whereNotNull('reference_id')
            ->get();

        return $projects->map(function (Project $project) use ($constructionPos, $consumptionMovements): array {
            $projectPos = $constructionPos->where('project_id', $project->id);
            $approvedOrders = $projectPos->whereIn('status', ['approved', 'received']);
            $pendingOrders = $projectPos->where('status', 'pending_approval');

            $approvedSpend = round((float) $approvedOrders->sum('total_amount'), 2);
            $pendingSpend = round((float) $pendingOrders->sum('total_amount'), 2);
            $budget = (float) $project->budget;
            $utilizationPct = $budget > 0 ? round(($approvedSpend / $budget) * 100, 2) : 0.0;

            $consumedCost = $consumptionMovements
                ->where('reference_id', $project->id)
                ->sum(fn (StockMovement $m) => (float) $m->quantity * (float) ($m->product?->purchase_price ?? 0));

            return [
                'project_id' => $project->id,
                'name_en' => $project->name_en,
                'name_ar' => $project->name_ar,
                'district' => $project->district,
                'status' => $project->status,
                'budget_sar' => round($budget, 2),
                'approved_po_count' => $approvedOrders->count(),
                'approved_po_spend_sar' => $approvedSpend,
                'pending_po_count' => $pendingOrders->count(),
                'pending_po_spend_sar' => $pendingSpend,
                'consumed_material_cost_sar' => round($consumedCost, 2),
                'budget_utilization_pct' => $utilizationPct,
            ];
        })->values()->all();
    }
}
