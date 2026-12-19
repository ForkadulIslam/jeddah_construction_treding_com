<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseOrder\ReviewPurchaseOrderRequest;
use App\Http\Requests\PurchaseOrder\StorePurchaseOrderRequest;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    use ApiResponse;

    private const SECTION_WAREHOUSE_MAP = [
        'construction' => 'construction_site',
        'workshop' => 'workshop',
        'sales' => 'sales_store',
    ];

    /**
     * List Purchase Orders scoped to the user's section (or all sections for admin_office).
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $query = PurchaseOrder::query()
            ->with([
                'project:id,name_en,name_ar,district,status',
                'creator:id,name,email,section',
                'reviewer:id,name,email',
                'items.product:id,sku,name_en,name_ar,unit,category',
            ])
            ->orderByDesc('id');

        if ($user->section !== 'admin_office') {
            $query->where('section', $user->section);
        } elseif ($request->filled('section') && $request->string('section')->toString() !== 'all') {
            $query->where('section', $request->string('section')->toString());
        }

        if ($request->filled('status') && $request->string('status')->toString() !== 'all') {
            $query->where('status', $request->string('status')->toString());
        }

        $orders = $query->get();

        $summaryBase = PurchaseOrder::query();
        if ($user->section !== 'admin_office') {
            $summaryBase->where('section', $user->section);
        }

        $counts = [
            'all' => (clone $summaryBase)->count(),
            'pending_approval' => (clone $summaryBase)->where('status', 'pending_approval')->count(),
            'approved' => (clone $summaryBase)->where('status', 'approved')->count(),
            'received' => (clone $summaryBase)->where('status', 'received')->count(),
            'cancelled' => (clone $summaryBase)->where('status', 'cancelled')->count(),
        ];

        return $this->success([
            'purchase_orders' => $orders,
            'counts' => $counts,
        ], 'Purchase orders loaded.');
    }

    /**
     * Return purchasable catalog items filtered by the creator's section plus active projects.
     */
    public function catalog(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $products = Product::where('is_purchasable', true)
            ->orderBy('category')
            ->orderBy('name_en')
            ->get()
            ->filter(function (Product $product) use ($user): bool {
                if ($user->section === 'admin_office') {
                    return true;
                }

                return in_array($user->section, $product->allowed_sections ?? [], true);
            })
            ->values();

        $projects = Project::whereIn('status', ['planning', 'ongoing'])
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar', 'district', 'status']);

        return $this->success([
            'section' => $user->section,
            'products' => $products,
            'projects' => $projects,
        ], 'PO catalog options loaded.');
    }

    /**
     * Create a new Purchase Order (construction, workshop, or sales).
     */
    public function store(StorePurchaseOrderRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();

        $po = DB::transaction(function () use ($user, $validated): PurchaseOrder {
            $productIds = collect($validated['items'])->pluck('product_id')->all();
            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

            $totalAmount = 0;
            $preparedItems = [];

            foreach ($validated['items'] as $row) {
                $product = $products->get($row['product_id']);
                $quantity = round((float) $row['quantity'], 2);
                $unitPrice = isset($row['unit_price'])
                    ? round((float) $row['unit_price'], 2)
                    : round((float) $product->purchase_price, 2);
                $lineTotal = round($quantity * $unitPrice, 2);

                $totalAmount += $lineTotal;
                $preparedItems[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                ];
            }

            $jobReference = match ($user->section) {
                'workshop' => $validated['job_order'] ?? null,
                'sales' => $validated['job_order'] ?? 'restock',
                default => null,
            };

            $po = PurchaseOrder::create([
                'po_number' => $this->generatePoNumber(),
                'section' => $user->section,
                'project_id' => $user->section === 'construction' ? ($validated['project_id'] ?? null) : null,
                'job_reference' => $jobReference,
                'supplier_name' => $validated['supplier_name'],
                'status' => 'pending_approval',
                'total_amount' => round($totalAmount, 2),
                'notes' => $validated['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $po->items()->createMany($preparedItems);

            return $po;
        });

        return $this->success(
            $po->load([
                'project:id,name_en,name_ar,district,status',
                'creator:id,name,email,section',
                'items.product:id,sku,name_en,name_ar,unit,category',
            ]),
            "Purchase Order {$po->po_number} submitted for admin approval.",
            201
        );
    }

    /**
     * Show a single Purchase Order (admin_office or owning section).
     */
    public function show(PurchaseOrder $purchaseOrder): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        if ($user->section !== 'admin_office' && $purchaseOrder->section !== $user->section) {
            return $this->error('Forbidden: you cannot view a Purchase Order from another section.', null, 403);
        }

        return $this->success(
            $purchaseOrder->load([
                'project:id,name_en,name_ar,district,status',
                'creator:id,name,email,section',
                'reviewer:id,name,email',
                'items.product:id,sku,name_en,name_ar,unit,category',
            ]),
            'Purchase order loaded.'
        );
    }

    /**
     * Approve or Cancel a pending Purchase Order (admin_office only).
     */
    public function review(ReviewPurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();

        $result = DB::transaction(function () use ($purchaseOrder, $user, $validated): array {
            $po = PurchaseOrder::where('id', $purchaseOrder->id)->lockForUpdate()->firstOrFail();

            if ($po->status !== 'pending_approval') {
                return [
                    'error' => "Invalid transition: Purchase Order {$po->po_number} is currently [{$po->status}] and can only be reviewed when [pending_approval].",
                ];
            }

            $po->update([
                'status' => $validated['status'],
                'admin_remarks' => $validated['admin_remarks'] ?? null,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);

            return ['po' => $po];
        });

        if (isset($result['error'])) {
            return $this->error($result['error'], null, 422);
        }

        /** @var PurchaseOrder $po */
        $po = $result['po']->load([
            'project:id,name_en,name_ar,district,status',
            'creator:id,name,email,section',
            'reviewer:id,name,email',
            'items.product:id,sku,name_en,name_ar,unit,category',
        ]);

        $actionLabel = $po->status === 'approved' ? 'approved' : 'cancelled';

        return $this->success($po, "Purchase Order {$po->po_number} has been {$actionLabel}.");
    }

    /**
     * Receive Goods (GRN): mark an approved PO as received, increment section inventory, and log stock movements.
     */
    public function receive(PurchaseOrder $purchaseOrder): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        if ($user->section !== 'admin_office') {
            return $this->error('Forbidden: only Admin Office can process Goods Received Notes (GRN).', null, 403);
        }

        $result = DB::transaction(function () use ($purchaseOrder, $user): array {
            $po = PurchaseOrder::with('items.product')
                ->where('id', $purchaseOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($po->status !== 'approved') {
                return [
                    'error' => "Invalid transition: Purchase Order {$po->po_number} is [{$po->status}]. Only [approved] orders can be marked as received.",
                ];
            }

            $warehouseSection = self::SECTION_WAREHOUSE_MAP[$po->section] ?? 'main_warehouse';

            foreach ($po->items as $item) {
                $inventory = Inventory::where('product_id', $item->product_id)
                    ->where('section', $warehouseSection)
                    ->lockForUpdate()
                    ->first();

                if ($inventory) {
                    $inventory->increment('quantity', (float) $item->quantity);
                } else {
                    Inventory::create([
                        'product_id' => $item->product_id,
                        'section' => $warehouseSection,
                        'quantity' => (float) $item->quantity,
                    ]);
                }

                StockMovement::create([
                    'product_id' => $item->product_id,
                    'section' => $warehouseSection,
                    'type' => 'in',
                    'quantity' => (float) $item->quantity,
                    'reference_type' => 'purchase_order',
                    'reference_id' => $po->id,
                    'notes' => "GRN received for {$po->po_number} ({$po->supplier_name})",
                    'created_by' => $user->id,
                ]);
            }

            $po->update([
                'status' => 'received',
            ]);

            return ['po' => $po, 'warehouse' => $warehouseSection];
        });

        if (isset($result['error'])) {
            return $this->error($result['error'], null, 422);
        }

        /** @var PurchaseOrder $po */
        $po = $result['po']->load([
            'project:id,name_en,name_ar,district,status',
            'creator:id,name,email,section',
            'reviewer:id,name,email',
            'items.product:id,sku,name_en,name_ar,unit,category',
        ]);

        return $this->success(
            $po,
            "GRN completed: {$po->po_number} received and stock incremented in [{$result['warehouse']}]."
        );
    }

    private function generatePoNumber(): string
    {
        $year = now('Asia/Riyadh')->format('Y');
        $prefix = "PO-{$year}-";

        $lastNumber = PurchaseOrder::where('po_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('po_number');

        $nextSeq = 1;
        if ($lastNumber && preg_match('/(\d+)$/', $lastNumber, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
