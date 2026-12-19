<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicWebsite\StorePublicInquiryRequest;
use App\Models\Product;
use App\Models\Project;
use App\Models\PublicInquiry;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicWebsiteController extends Controller
{
    use ApiResponse;

    /**
     * Company overview, live statistics, and featured highlights for Module A Home.
     */
    public function overview(): JsonResponse
    {
        $completedProjects = Project::where('status', 'completed')->count();
        $ongoingProjects = Project::where('status', 'ongoing')->count();
        $sellableProducts = Product::where('is_sellable', true)->count();

        $featuredProjects = Project::where('is_featured', true)
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        $featuredProducts = Product::where('is_sellable', true)
            ->with(['inventories' => fn ($q) => $q->where('section', 'sales_store')])
            ->orderBy('id')
            ->limit(4)
            ->get()
            ->map(fn (Product $product) => $this->transformCatalogProduct($product));

        return $this->success([
            'company' => config('company'),
            'stats' => [
                'years_experience' => 18,
                'completed_projects' => max($completedProjects, 42),
                'active_sites' => max($ongoingProjects, 7),
                'catalog_items' => $sellableProducts,
                'workshop_sqm' => 3500,
            ],
            'featured_projects' => $featuredProjects,
            'featured_products' => $featuredProducts,
        ], 'Public overview loaded.');
    }

    /**
     * Public projects showcase with optional category and status filters.
     */
    public function projects(Request $request): JsonResponse
    {
        $query = Project::query()->orderByDesc('is_featured')->orderByDesc('id');

        if ($request->filled('category') && $request->string('category')->toString() !== 'all') {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('status') && $request->string('status')->toString() !== 'all') {
            $query->where('status', $request->string('status')->toString());
        }

        return $this->success([
            'projects' => $query->get(),
        ], 'Projects showcase loaded.');
    }

    /**
     * Public catalog of sellable items from the Sales Section (is_sellable = true).
     */
    public function catalog(Request $request): JsonResponse
    {
        $query = Product::where('is_sellable', true)
            ->with(['inventories' => fn ($q) => $q->where('section', 'sales_store')])
            ->orderBy('category')
            ->orderBy('name_en');

        if ($request->filled('category') && $request->string('category')->toString() !== 'all') {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->trim()->toString().'%';
            $query->where(function ($q) use ($term): void {
                $q->where('name_en', 'like', $term)
                    ->orWhere('name_ar', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('brand', 'like', $term);
            });
        }

        $products = $query->get()->map(fn (Product $product) => $this->transformCatalogProduct($product));

        $categories = Product::where('is_sellable', true)
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values();

        return $this->success([
            'products' => $products,
            'categories' => $categories,
            'currency' => 'SAR',
            'vat_rate' => 15.0,
        ], 'Public product catalog loaded.');
    }

    /**
     * Store a public quote request or contact inquiry.
     */
    public function storeInquiry(StorePublicInquiryRequest $request): JsonResponse
    {
        $inquiry = PublicInquiry::create([
            ...$request->validated(),
            'status' => 'new',
        ]);

        return $this->success(
            $inquiry->load('product:id,sku,name_en,name_ar'),
            'Your inquiry has been received. Our Jeddah team will respond within one business day.',
            201
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function transformCatalogProduct(Product $product): array
    {
        $salesStock = (float) ($product->inventories->first()?->quantity ?? 0);
        $sellingPrice = (float) ($product->selling_price ?? 0);
        $taxRate = (float) ($product->tax_rate ?? 15.0);
        $priceWithVat = round($sellingPrice * (1 + ($taxRate / 100)), 2);

        return [
            'id' => $product->id,
            'sku' => $product->sku,
            'name_en' => $product->name_en,
            'name_ar' => $product->name_ar,
            'category' => $product->category,
            'brand' => $product->brand,
            'item_type' => $product->item_type,
            'unit' => $product->unit,
            'selling_price' => $sellingPrice,
            'tax_rate' => $taxRate,
            'price_with_vat' => $priceWithVat,
            'tax_category' => $product->tax_category,
            'sales_stock' => $salesStock,
            'in_stock' => $salesStock > 0,
            'specifications' => $product->specifications,
            'image_url' => $product->image_url,
        ];
    }
}
