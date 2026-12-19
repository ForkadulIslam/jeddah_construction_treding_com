<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AdjustInventoryRequest;
use App\Http\Requests\Inventory\ConsumeMaterialRequest;
use App\Http\Requests\Inventory\WorkshopTransferRequest;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Project;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    use ApiResponse;

    private const ROLE_TO_WAREHOUSE = [
        'construction' => 'construction_site',
        'workshop' => 'workshop',
        'sales' => 'sales_store',
    ];

    private const WAREHOUSE_TO_ROLE = [
        'construction_site' => 'construction',
        'workshop' => 'workshop',
        'sales_store' => 'sales',
    ];

    /**
     * List section-scoped inventory items with low-stock flags and valuation.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $query = Inventory::query()->with('product');

        if ($user->section !== 'admin_office') {
            $warehouse = self::ROLE_TO_WAREHOUSE[$user->section] ?? 'sales_store';
            $query->where('section', $warehouse);
        } elseif ($request->filled('section') && $request->string('section')->toString() !== 'all') {
            $query->where('section', $request->string('section')->toString());
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->trim()->toString().'%';
            $query->whereHas('product', function ($q) use ($term): void {
                $q->where('name_en', 'like', $term)
                    ->orWhere('name_ar', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('category', 'like', $term);
            });
        }

        $rows = $query->orderBy('section')->orderBy('product_id')->get()
            ->filter(function (Inventory $inv): bool {
                $product = $inv->product;
                if (! $product) {
                    return false;
                }

                if ((float) $inv->quantity > 0) {
                    return true;
                }

                if ($inv->section === 'main_warehouse') {
                    return true;
                }

                $roleKey = self::WAREHOUSE_TO_ROLE[$inv->section] ?? null;

                return $roleKey !== null && in_array($roleKey, $product->allowed_sections ?? [], true);
            })
            ->map(function (Inventory $inv): array {
                $product = $inv->product;
                $qty = (float) $inv->quantity;
                $reorder = (int) ($product->reorder_level ?? 0);
                $isLowStock = $qty <= $reorder;
                $valuation = round($qty * (float) ($product->purchase_price ?? 0), 2);

                return [
                    'id' => $inv->id,
                    'product_id' => $inv->product_id,
                    'section' => $inv->section,
                    'quantity' => $qty,
                    'reorder_level' => $reorder,
                    'is_low_stock' => $isLowStock,
                    'valuation_sar' => $valuation,
                    'updated_at' => $inv->updated_at,
                    'product' => [
                        'id' => $product->id,
                        'sku' => $product->sku,
                        'name_en' => $product->name_en,
                        'name_ar' => $product->name_ar,
                        'category' => $product->category,
                        'item_type' => $product->item_type,
                        'unit' => $product->unit,
                        'purchase_price' => (float) $product->purchase_price,
                        'selling_price' => $product->selling_price !== null ? (float) $product->selling_price : null,
                        'allowed_sections' => $product->allowed_sections,
                    ],
                ];
            })
            ->values();

        if ($request->boolean('low_stock_only')) {
            $rows = $rows->where('is_low_stock', true)->values();
        }

        $summary = [
            'total_skus' => $rows->count(),
            'total_units' => round((float) $rows->sum('quantity'), 2),
            'total_valuation_sar' => round((float) $rows->sum('valuation_sar'), 2),
            'low_stock_count' => $rows->where('is_low_stock', true)->count(),
        ];

        $projects = Project::whereIn('status', ['planning', 'ongoing'])
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar', 'district']);

        $finishedGoods = Product::where('item_type', 'finished_good')
            ->orderBy('name_en')
            ->get(['id', 'sku', 'name_en', 'name_ar', 'unit']);

        $allProducts = Product::orderBy('name_en')
            ->get(['id', 'sku', 'name_en', 'name_ar', 'unit', 'item_type']);

        return $this->success([
            'warehouse' => self::ROLE_TO_WAREHOUSE[$user->section] ?? 'all',
            'inventories' => $rows,
            'summary' => $summary,
            'projects' => $projects,
            'finished_goods' => $finishedGoods,
            'all_products' => $allProducts,
        ], 'Inventory loaded.');
    }

    /**
     * List stock movements scoped to user's section (or all for admin_office).
     */
    public function movements(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $query = StockMovement::query()
            ->with([
                'product:id,sku,name_en,name_ar,unit',
                'creator:id,name,section',
            ])
            ->orderByDesc('id')
            ->limit(60);

        if ($user->section !== 'admin_office') {
            $warehouse = self::ROLE_TO_WAREHOUSE[$user->section] ?? 'sales_store';
            $query->where('section', $warehouse);
        } elseif ($request->filled('section') && $request->string('section')->toString() !== 'all') {
            $query->where('section', $request->string('section')->toString());
        }

        return $this->success([
            'movements' => $query->get(),
        ], 'Stock movements loaded.');
    }

    /**
     * Construction / Workshop: Log material issued/consumed against a project or job order.
     */
    public function consume(ConsumeMaterialRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();
        $warehouse = self::ROLE_TO_WAREHOUSE[$user->section];
        $qty = round((float) $validated['quantity'], 2);

        $result = DB::transaction(function () use ($user, $validated, $warehouse, $qty): array {
            $inventory = Inventory::with('product')
                ->where('product_id', $validated['product_id'])
                ->where('section', $warehouse)
                ->lockForUpdate()
                ->first();

            if (! $inventory || (float) $inventory->quantity < $qty) {
                $available = $inventory ? (float) $inventory->quantity : 0;

                return [
                    'error' => "Insufficient stock in [{$warehouse}]. Available: {$available}, requested: {$qty}.",
                ];
            }

            $inventory->decrement('quantity', $qty);

            $project = null;
            if ($user->section === 'construction' && ! empty($validated['project_id'])) {
                $project = Project::find($validated['project_id']);
            }

            $referenceLabel = $user->section === 'construction'
                ? 'Project: '.($project?->name_en ?? "#{$validated['project_id']}")
                : 'Job Order: '.$validated['job_order'];

            $noteText = trim($referenceLabel.(! empty($validated['notes']) ? ' — '.$validated['notes'] : ''));

            $movement = StockMovement::create([
                'product_id' => $inventory->product_id,
                'section' => $warehouse,
                'type' => 'out',
                'quantity' => $qty,
                'reference_type' => $user->section === 'construction' ? 'project_consumption' : 'workshop_consumption',
                'reference_id' => $project?->id,
                'notes' => $noteText,
                'created_by' => $user->id,
            ]);

            return [
                'inventory' => $inventory->fresh('product'),
                'movement' => $movement->load(['product:id,sku,name_en,name_ar,unit', 'creator:id,name,section']),
            ];
        });

        if (isset($result['error'])) {
            return $this->error($result['error'], null, 422);
        }

        return $this->success(
            $result,
            "Issued {$qty} {$result['inventory']->product->unit} of {$result['inventory']->product->sku} from [{$warehouse}]."
        );
    }

    /**
     * Workshop Bonus: Convert raw materials in workshop into a finished product transferred to sales_store.
     */
    public function workshopTransfer(WorkshopTransferRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();
        $finishedQty = round((float) $validated['finished_quantity'], 2);

        $result = DB::transaction(function () use ($user, $validated, $finishedQty): array {
            $finishedProduct = Product::findOrFail($validated['finished_product_id']);
            $consumedSummary = [];

            foreach ($validated['raw_materials'] as $row) {
                $rawQty = round((float) $row['quantity'], 2);
                $rawInventory = Inventory::with('product')
                    ->where('product_id', $row['product_id'])
                    ->where('section', 'workshop')
                    ->lockForUpdate()
                    ->first();

                if (! $rawInventory || (float) $rawInventory->quantity < $rawQty) {
                    $sku = $rawInventory?->product?->sku ?? "Product #{$row['product_id']}";
                    $available = $rawInventory ? (float) $rawInventory->quantity : 0;

                    return [
                        'error' => "Insufficient workshop stock for {$sku}. Available: {$available}, required: {$rawQty}.",
                    ];
                }

                $rawInventory->decrement('quantity', $rawQty);

                StockMovement::create([
                    'product_id' => $rawInventory->product_id,
                    'section' => 'workshop',
                    'type' => 'out',
                    'quantity' => $rawQty,
                    'reference_type' => 'workshop_production',
                    'reference_id' => $finishedProduct->id,
                    'notes' => "Converted into {$finishedQty}x {$finishedProduct->sku} ({$validated['job_order']})",
                    'created_by' => $user->id,
                ]);

                $consumedSummary[] = "{$rawQty}x {$rawInventory->product->sku}";
            }

            $salesInventory = Inventory::where('product_id', $finishedProduct->id)
                ->where('section', 'sales_store')
                ->lockForUpdate()
                ->first();

            if ($salesInventory) {
                $salesInventory->increment('quantity', $finishedQty);
            } else {
                $salesInventory = Inventory::create([
                    'product_id' => $finishedProduct->id,
                    'section' => 'sales_store',
                    'quantity' => $finishedQty,
                ]);
            }

            $notes = "Workshop transfer ({$validated['job_order']}) from [".implode(', ', $consumedSummary).']';
            if (! empty($validated['notes'])) {
                $notes .= ' — '.$validated['notes'];
            }

            $transferMovement = StockMovement::create([
                'product_id' => $finishedProduct->id,
                'section' => 'sales_store',
                'type' => 'in',
                'quantity' => $finishedQty,
                'reference_type' => 'workshop_transfer',
                'reference_id' => $salesInventory->id,
                'notes' => $notes,
                'created_by' => $user->id,
            ]);

            return [
                'sales_inventory' => $salesInventory->fresh('product'),
                'movement' => $transferMovement->load(['product:id,sku,name_en,name_ar,unit', 'creator:id,name,section']),
            ];
        });

        if (isset($result['error'])) {
            return $this->error($result['error'], null, 422);
        }

        return $this->success(
            $result,
            "Transferred {$finishedQty} {$result['sales_inventory']->product->unit} of {$result['sales_inventory']->product->sku} to Sales Store."
        );
    }

    /**
     * Admin Office: Manual stock adjustment across any warehouse section.
     */
    public function adjust(AdjustInventoryRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();
        $qty = round((float) $validated['quantity'], 2);

        $result = DB::transaction(function () use ($user, $validated, $qty): array {
            $inventory = Inventory::where('product_id', $validated['product_id'])
                ->where('section', $validated['section'])
                ->lockForUpdate()
                ->first();

            if (! $inventory) {
                $inventory = Inventory::create([
                    'product_id' => $validated['product_id'],
                    'section' => $validated['section'],
                    'quantity' => 0,
                ]);
            }

            $current = (float) $inventory->quantity;
            if ($validated['type'] === 'out') {
                if ($current < $qty) {
                    return [
                        'error' => "Cannot deduct {$qty}: only {$current} available in [{$validated['section']}].",
                    ];
                }
                $inventory->decrement('quantity', $qty);
            } elseif ($validated['type'] === 'in') {
                $inventory->increment('quantity', $qty);
            } else {
                // Direct physical stock count adjustment sets exact quantity
                $inventory->update(['quantity' => $qty]);
            }

            $movement = StockMovement::create([
                'product_id' => $validated['product_id'],
                'section' => $validated['section'],
                'type' => $validated['type'],
                'quantity' => $qty,
                'reference_type' => 'manual_adjustment',
                'reference_id' => $inventory->id,
                'notes' => $validated['notes'],
                'created_by' => $user->id,
            ]);

            return [
                'inventory' => $inventory->fresh('product'),
                'movement' => $movement->load(['product:id,sku,name_en,name_ar,unit', 'creator:id,name,section']),
            ];
        });

        if (isset($result['error'])) {
            return $this->error($result['error'], null, 422);
        }

        return $this->success($result, 'Inventory updated and stock movement logged.');
    }
}
