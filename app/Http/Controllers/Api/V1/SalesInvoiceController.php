<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\ZatcaProcessorInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\StoreSalesInvoiceRequest;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesInvoiceController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ZatcaProcessorInterface $zatcaProcessor,
    ) {}

    /**
     * Return sellable items with live sales_store stock for POS.
     */
    public function catalog(): JsonResponse
    {
        $products = Product::where('is_sellable', true)
            ->whereNotNull('selling_price')
            ->with(['inventories' => fn ($q) => $q->where('section', 'sales_store')])
            ->orderBy('category')
            ->orderBy('name_en')
            ->get()
            ->map(function (Product $product): array {
                $availableQty = (float) ($product->inventories->first()?->quantity ?? 0);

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
                    'selling_price' => (float) $product->selling_price,
                    'tax_rate' => (float) ($product->tax_rate ?? 15.0),
                    'tax_category' => $product->tax_category ?? 'S',
                    'available_qty' => $availableQty,
                    'image_url' => $product->image_url,
                ];
            })
            ->values();

        return $this->success([
            'products' => $products,
            'vat_rate' => 15.0,
            'currency' => 'SAR',
        ], 'Sellable POS catalog loaded.');
    }

    /**
     * List issued sales invoices (sales & admin_office).
     */
    public function index(Request $request): JsonResponse
    {
        $query = SalesInvoice::query()
            ->with([
                'items.product:id,sku,name_en,name_ar,unit',
                'creator:id,name,email,section',
            ])
            ->orderByDesc('id');

        if ($request->filled('invoice_type') && $request->string('invoice_type')->toString() !== 'all') {
            $query->where('invoice_type', $request->string('invoice_type')->toString());
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->trim()->toString().'%';
            $query->where(function ($q) use ($term): void {
                $q->where('invoice_number', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('customer_vat_number', 'like', $term);
            });
        }

        $invoices = $query->get();

        $summary = [
            'total_invoices' => $invoices->count(),
            'total_subtotal' => round((float) $invoices->sum('subtotal'), 2),
            'total_vat' => round((float) $invoices->sum('vat_amount'), 2),
            'total_revenue' => round((float) $invoices->sum('total_amount'), 2),
        ];

        return $this->success([
            'invoices' => $invoices,
            'summary' => $summary,
        ], 'Sales invoices loaded.');
    }

    /**
     * Show a single sales invoice.
     */
    public function show(SalesInvoice $salesInvoice): JsonResponse
    {
        return $this->success(
            $salesInvoice->load([
                'items.product:id,sku,name_en,name_ar,unit',
                'creator:id,name,email,section',
            ]),
            'Sales invoice loaded.'
        );
    }

    /**
     * Create a new sales invoice (15% VAT), decrement sales_store inventory, and run ZatcaProcessorInterface.
     */
    public function store(StoreSalesInvoiceRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();

        $result = DB::transaction(function () use ($user, $validated): array {
            $productIds = collect($validated['items'])->pluck('product_id')->all();
            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

            $subtotal = 0;
            $vatTotal = 0;
            $preparedLines = [];
            $stockDeductions = [];

            foreach ($validated['items'] as $row) {
                $product = $products->get($row['product_id']);
                $qty = round((float) $row['quantity'], 2);

                $inventory = Inventory::where('product_id', $product->id)
                    ->where('section', 'sales_store')
                    ->lockForUpdate()
                    ->first();

                $available = $inventory ? (float) $inventory->quantity : 0;
                if (! $inventory || $available < $qty) {
                    return [
                        'error' => "Insufficient stock in [sales_store] for {$product->sku}. Available: {$available}, requested: {$qty}.",
                    ];
                }

                $unitPrice = round((float) $product->selling_price, 2);
                $taxRate = (float) ($product->tax_rate ?? 15.00);
                $lineNet = round($qty * $unitPrice, 2);
                $lineVat = round($lineNet * ($taxRate / 100), 2);
                $lineTotal = round($lineNet + $lineVat, 2);

                $subtotal += $lineNet;
                $vatTotal += $lineVat;

                $preparedLines[] = [
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'vat_amount' => $lineVat,
                    'line_total' => $lineTotal,
                ];

                $stockDeductions[] = [
                    'inventory' => $inventory,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                ];
            }

            $invoiceNumber = $this->generateInvoiceNumber();
            $totalAmount = round($subtotal + $vatTotal, 2);

            $invoice = SalesInvoice::create([
                'invoice_number' => $invoiceNumber,
                'customer_name' => $validated['customer_name'],
                'customer_vat_number' => $validated['invoice_type'] === 'standard_b2b'
                    ? ($validated['customer_vat_number'] ?? null)
                    : null,
                'invoice_type' => $validated['invoice_type'],
                'subtotal' => round($subtotal, 2),
                'vat_amount' => round($vatTotal, 2),
                'total_amount' => $totalAmount,
                'zatca_status' => 'pending_integration',
                'tax_category' => 'S',
                'created_by' => $user->id,
            ]);

            $invoice->items()->createMany($preparedLines);

            foreach ($stockDeductions as $deduction) {
                $deduction['inventory']->decrement('quantity', $deduction['quantity']);

                StockMovement::create([
                    'product_id' => $deduction['product_id'],
                    'section' => 'sales_store',
                    'type' => 'out',
                    'quantity' => $deduction['quantity'],
                    'reference_type' => 'sales_invoice',
                    'reference_id' => $invoice->id,
                    'notes' => "Sold via {$invoiceNumber} ({$invoice->invoice_type})",
                    'created_by' => $user->id,
                ]);
            }

            // Trigger decoupled ZATCA processor (ZatcaStubService in prototype)
            $zatcaMetadata = $this->zatcaProcessor->verifyInvoice($invoice);
            $invoice->update($zatcaMetadata);

            return ['invoice' => $invoice];
        });

        if (isset($result['error'])) {
            return $this->error($result['error'], null, 422);
        }

        /** @var SalesInvoice $invoice */
        $invoice = $result['invoice']->load([
            'items.product:id,sku,name_en,name_ar,unit',
            'creator:id,name,email,section',
        ]);

        return $this->success(
            $invoice,
            "Invoice {$invoice->invoice_number} issued and processed via ZATCA ({$invoice->zatca_status}).",
            201
        );
    }

    /**
     * Re-trigger ZatcaProcessorInterface on an existing invoice.
     */
    public function reverifyZatca(SalesInvoice $salesInvoice): JsonResponse
    {
        $metadata = $this->zatcaProcessor->verifyInvoice($salesInvoice);
        $salesInvoice->update($metadata);

        return $this->success(
            $salesInvoice->fresh(['items.product:id,sku,name_en,name_ar,unit', 'creator:id,name,email,section']),
            "ZATCA verification executed for {$salesInvoice->invoice_number}."
        );
    }

    private function generateInvoiceNumber(): string
    {
        $year = now('Asia/Riyadh')->format('Y');
        $prefix = "INV-{$year}-";

        $lastNumber = SalesInvoice::where('invoice_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('invoice_number');

        $nextSeq = 1;
        if ($lastNumber && preg_match('/(\d+)$/', $lastNumber, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
