<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    use ApiResponse;

    /**
     * List all inventory master items with per-warehouse stock summary.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with('inventories')
            ->orderByDesc('id');

        if ($request->filled('category') && $request->string('category')->toString() !== 'all') {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('item_type') && $request->string('item_type')->toString() !== 'all') {
            $query->where('item_type', $request->string('item_type')->toString());
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->trim()->toString().'%';
            $query->where(function ($q) use ($term): void {
                $q->where('sku', 'like', $term)
                    ->orWhere('barcode', 'like', $term)
                    ->orWhere('name_en', 'like', $term)
                    ->orWhere('name_ar', 'like', $term)
                    ->orWhere('brand', 'like', $term)
                    ->orWhere('category', 'like', $term);
            });
        }

        $products = $query->get()->map(fn (Product $p) => $this->transformProduct($p))->values();

        $categories = Product::distinct()->orderBy('category')->pluck('category')->values();

        return $this->success([
            'products' => $products,
            'categories' => $categories,
        ], 'Inventory items loaded.');
    }

    /**
     * Create a new inventory item (product) with optional opening stock per warehouse.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();

        $product = DB::transaction(function () use ($validated, $user): Product {
            $product = Product::create([
                'sku' => strtoupper(trim($validated['sku'])),
                'barcode' => $validated['barcode'] ?? null,
                'name_en' => $validated['name_en'],
                'name_ar' => $validated['name_ar'],
                'category' => $validated['category'],
                'brand' => $validated['brand'] ?? null,
                'item_type' => $validated['item_type'],
                'unit' => $validated['unit'],
                'purchase_price' => round((float) $validated['purchase_price'], 2),
                'selling_price' => isset($validated['selling_price']) && $validated['selling_price'] !== null
                    ? round((float) $validated['selling_price'], 2)
                    : null,
                'tax_rate' => round((float) ($validated['tax_rate'] ?? 15.00), 2),
                'tax_category' => $validated['tax_category'] ?? 'S',
                'is_purchasable' => (bool) $validated['is_purchasable'],
                'is_sellable' => (bool) $validated['is_sellable'],
                'allowed_sections' => array_values($validated['allowed_sections']),
                'reorder_level' => (int) $validated['reorder_level'],
                'specifications' => $validated['specifications'] ?? [],
                'image_url' => ($validated['image_url'] ?? null) ?: '/images/materials-showroom.jpg',
            ]);

            $roleToWarehouse = [
                'construction' => 'construction_site',
                'workshop' => 'workshop',
                'sales' => 'sales_store',
            ];

            $initialStock = $validated['initial_stock'] ?? [];

            // Ensure inventory rows exist for each allowed section warehouse (+ any warehouse with opening qty)
            $warehouses = collect($validated['allowed_sections'])
                ->map(fn (string $sec) => $roleToWarehouse[$sec] ?? null)
                ->filter()
                ->merge(array_keys(array_filter($initialStock, fn ($qty) => (float) $qty > 0)))
                ->unique()
                ->values();

            foreach ($warehouses as $warehouse) {
                $qty = round((float) ($initialStock[$warehouse] ?? 0), 2);
                $inv = Inventory::create([
                    'product_id' => $product->id,
                    'section' => $warehouse,
                    'quantity' => $qty,
                ]);

                if ($qty > 0) {
                    StockMovement::create([
                        'product_id' => $product->id,
                        'section' => $warehouse,
                        'type' => 'in',
                        'quantity' => $qty,
                        'reference_type' => 'opening_balance',
                        'reference_id' => $inv->id,
                        'notes' => "Opening stock for new item {$product->sku}",
                        'created_by' => $user->id,
                    ]);
                }
            }

            return $product->load('inventories');
        });

        return $this->success(
            $this->transformProduct($product),
            "Inventory item {$product->sku} created successfully.",
            201
        );
    }

    /**
     * Update an existing inventory item (product).
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $validated = $request->validated();

        $product->update([
            'sku' => strtoupper(trim($validated['sku'])),
            'barcode' => $validated['barcode'] ?? null,
            'name_en' => $validated['name_en'],
            'name_ar' => $validated['name_ar'],
            'category' => $validated['category'],
            'brand' => $validated['brand'] ?? null,
            'item_type' => $validated['item_type'],
            'unit' => $validated['unit'],
            'purchase_price' => round((float) $validated['purchase_price'], 2),
            'selling_price' => isset($validated['selling_price']) && $validated['selling_price'] !== null
                ? round((float) $validated['selling_price'], 2)
                : null,
            'tax_rate' => round((float) ($validated['tax_rate'] ?? 15.00), 2),
            'tax_category' => $validated['tax_category'] ?? 'S',
            'is_purchasable' => (bool) $validated['is_purchasable'],
            'is_sellable' => (bool) $validated['is_sellable'],
            'allowed_sections' => array_values($validated['allowed_sections']),
            'reorder_level' => (int) $validated['reorder_level'],
            'specifications' => $validated['specifications'] ?? [],
            'image_url' => ($validated['image_url'] ?? null) ?: $product->image_url,
        ]);

        // Ensure allowed section warehouses have inventory rows initialized
        $roleToWarehouse = [
            'construction' => 'construction_site',
            'workshop' => 'workshop',
            'sales' => 'sales_store',
        ];
        foreach ($validated['allowed_sections'] as $sec) {
            $warehouse = $roleToWarehouse[$sec] ?? null;
            if ($warehouse) {
                Inventory::firstOrCreate(
                    ['product_id' => $product->id, 'section' => $warehouse],
                    ['quantity' => 0]
                );
            }
        }

        return $this->success(
            $this->transformProduct($product->fresh('inventories')),
            "Inventory item {$product->sku} updated successfully."
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function transformProduct(Product $product): array
    {
        $stockByWarehouse = [
            'construction_site' => 0.0,
            'workshop' => 0.0,
            'sales_store' => 0.0,
            'main_warehouse' => 0.0,
        ];

        foreach ($product->inventories as $inv) {
            if (array_key_exists($inv->section, $stockByWarehouse)) {
                $stockByWarehouse[$inv->section] = (float) $inv->quantity;
            }
        }

        return [
            'id' => $product->id,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'name_en' => $product->name_en,
            'name_ar' => $product->name_ar,
            'category' => $product->category,
            'brand' => $product->brand,
            'item_type' => $product->item_type,
            'unit' => $product->unit,
            'purchase_price' => (float) $product->purchase_price,
            'selling_price' => $product->selling_price !== null ? (float) $product->selling_price : null,
            'tax_rate' => (float) $product->tax_rate,
            'tax_category' => $product->tax_category,
            'is_purchasable' => (bool) $product->is_purchasable,
            'is_sellable' => (bool) $product->is_sellable,
            'allowed_sections' => $product->allowed_sections ?? [],
            'reorder_level' => (int) $product->reorder_level,
            'specifications' => $product->specifications ?? [],
            'image_url' => $product->image_url,
            'stock_by_warehouse' => $stockByWarehouse,
            'total_stock' => round(array_sum($stockByWarehouse), 2),
        ];
    }
}
