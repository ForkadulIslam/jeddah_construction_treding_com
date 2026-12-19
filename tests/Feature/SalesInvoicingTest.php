<?php

namespace Tests\Feature;

use App\Contracts\ZatcaProcessorInterface;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SalesInvoicingTest extends TestCase
{
    use RefreshDatabase;

    private Product $paint;

    private Product $gate;

    private Product $rebar;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin_office', 'construction', 'workshop', 'sales'] as $sec) {
            User::create([
                'name' => ucfirst($sec).' User',
                'email' => "{$sec}@demo.sa",
                'section' => $sec,
                'password' => Hash::make('password123'),
            ]);
        }

        $this->paint = Product::create([
            'sku' => 'SLS-PNT-001',
            'name_en' => 'Jotun Matt Paint',
            'name_ar' => 'دهان جوتن',
            'category' => 'Paints & Coatings',
            'item_type' => 'trading_item',
            'unit' => 'bucket',
            'purchase_price' => 240.00,
            'selling_price' => 300.00,
            'tax_rate' => 15.00,
            'tax_category' => 'S',
            'is_purchasable' => true,
            'is_sellable' => true,
            'allowed_sections' => ['construction', 'sales'],
            'reorder_level' => 15,
        ]);

        $this->gate = Product::create([
            'sku' => 'FIN-GAT-001',
            'name_en' => 'Custom Steel Gate',
            'name_ar' => 'بوابة حديد',
            'category' => 'Finished Metalwork',
            'item_type' => 'finished_good',
            'unit' => 'piece',
            'purchase_price' => 2200.00,
            'selling_price' => 3800.00,
            'tax_rate' => 15.00,
            'tax_category' => 'S',
            'is_purchasable' => false,
            'is_sellable' => true,
            'allowed_sections' => ['workshop', 'sales'],
            'reorder_level' => 2,
        ]);

        $this->rebar = Product::create([
            'sku' => 'CON-STL-012',
            'name_en' => 'Steel Rebar 12mm',
            'name_ar' => 'حديد تسليح',
            'category' => 'Steel & Rebar',
            'item_type' => 'raw_material',
            'unit' => 'ton',
            'purchase_price' => 2650.00,
            'selling_price' => null,
            'is_purchasable' => true,
            'is_sellable' => false,
            'allowed_sections' => ['construction'],
            'reorder_level' => 5,
        ]);

        Inventory::create(['product_id' => $this->paint->id, 'section' => 'sales_store', 'quantity' => 20]);
        Inventory::create(['product_id' => $this->gate->id, 'section' => 'sales_store', 'quantity' => 3]);
    }

    private function authHeaders(string $section): array
    {
        $res = $this->postJson('/api/v1/auth/demo-login', ['section' => $section]);
        $res->assertOk();
        $token = $res->json('data.access_token');
        auth('api')->unsetToken();
        $this->app['auth']->forgetGuards();

        return ['Authorization' => "Bearer {$token}"];
    }

    private function asActor(array $headers): static
    {
        auth('api')->unsetToken();
        $this->app['auth']->forgetGuards();

        return $this->withHeaders($headers);
    }

    public function test_sales_catalog_returns_only_sellable_items_and_enforces_rbac(): void
    {
        $salesHeaders = $this->authHeaders('sales');
        $conHeaders = $this->authHeaders('construction');

        $this->asActor($conHeaders)->getJson('/api/v1/sales/catalog')->assertStatus(403);

        $res = $this->asActor($salesHeaders)->getJson('/api/v1/sales/catalog');
        $res->assertOk()->assertJsonCount(2, 'data.products');
    }

    public function test_b2c_invoice_calculates_vat_decrements_sales_stock_and_runs_zatca_stub(): void
    {
        $salesHeaders = $this->authHeaders('sales');

        // 2 * 300 = 600 subtotal, 15% VAT = 90, total = 690
        $res = $this->asActor($salesHeaders)->postJson('/api/v1/sales/invoices', [
            'invoice_type' => 'simplified_b2c',
            'customer_name' => 'Walk-in Customer',
            'items' => [
                ['product_id' => $this->paint->id, 'quantity' => 2],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.subtotal', '600.00')
            ->assertJsonPath('data.vat_amount', '90.00')
            ->assertJsonPath('data.total_amount', '690.00')
            ->assertJsonPath('data.zatca_status', 'verified_mock')
            ->assertJsonPath('data.tax_category', 'S');

        $invoiceId = $res->json('data.id');
        $this->assertNotEmpty($res->json('data.zatca_uuid'));
        $this->assertNotEmpty($res->json('data.zatca_hash'));
        $this->assertNotEmpty($res->json('data.zatca_qr_payload'));

        // Stock decremented from 20 to 18
        $this->assertEquals(
            18.00,
            (float) Inventory::where('product_id', $this->paint->id)->where('section', 'sales_store')->value('quantity')
        );

        // StockMovement logged
        $mov = StockMovement::where('reference_type', 'sales_invoice')
            ->where('reference_id', $invoiceId)
            ->first();
        $this->assertNotNull($mov);
        $this->assertEquals('out', $mov->type);
        $this->assertEquals(2.00, (float) $mov->quantity);
    }

    public function test_b2b_validation_non_sellable_guard_and_insufficient_stock_guard(): void
    {
        $salesHeaders = $this->authHeaders('sales');
        $adminHeaders = $this->authHeaders('admin_office');
        $conHeaders = $this->authHeaders('construction');

        // B2B without customer_vat_number fails
        $this->asActor($salesHeaders)->postJson('/api/v1/sales/invoices', [
            'invoice_type' => 'standard_b2b',
            'customer_name' => 'Jeddah Builders Co.',
            'items' => [
                ['product_id' => $this->gate->id, 'quantity' => 1],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['customer_vat_number']);

        // Non-sellable item blocked
        $this->asActor($salesHeaders)->postJson('/api/v1/sales/invoices', [
            'invoice_type' => 'simplified_b2c',
            'customer_name' => 'Walk-in',
            'items' => [
                ['product_id' => $this->rebar->id, 'quantity' => 1],
            ],
        ])->assertStatus(422);

        // Overdraw beyond available stock (3 gates available) blocked
        $this->asActor($salesHeaders)->postJson('/api/v1/sales/invoices', [
            'invoice_type' => 'standard_b2b',
            'customer_name' => 'Jeddah Builders Co.',
            'customer_vat_number' => '310123456700003',
            'items' => [
                ['product_id' => $this->gate->id, 'quantity' => 10],
            ],
        ])->assertStatus(422);

        // Valid B2B invoice succeeds
        $this->asActor($salesHeaders)->postJson('/api/v1/sales/invoices', [
            'invoice_type' => 'standard_b2b',
            'customer_name' => 'Jeddah Builders Co.',
            'customer_vat_number' => '310123456700003',
            'items' => [
                ['product_id' => $this->gate->id, 'quantity' => 1],
            ],
        ])->assertStatus(201)->assertJsonPath('data.total_amount', '4370.00');

        // Admin can view invoices, Construction cannot
        $this->asActor($adminHeaders)->getJson('/api/v1/sales/invoices')->assertOk()->assertJsonCount(1, 'data.invoices');
        $this->asActor($conHeaders)->getJson('/api/v1/sales/invoices')->assertStatus(403);
    }

    public function test_custom_zatca_processor_implementation_can_be_bound(): void
    {
        $this->app->bind(ZatcaProcessorInterface::class, fn () => new class implements ZatcaProcessorInterface
        {
            public function verifyInvoice(SalesInvoice $invoice): array
            {
                return [
                    'zatca_status' => 'cleared_phase2',
                    'zatca_uuid' => 'custom-engine-uuid-001',
                    'zatca_hash' => 'custom-engine-hash-001',
                    'zatca_qr_payload' => 'custom-qr',
                    'tax_category' => 'S',
                ];
            }
        });

        $salesHeaders = $this->authHeaders('sales');
        $res = $this->asActor($salesHeaders)->postJson('/api/v1/sales/invoices', [
            'invoice_type' => 'simplified_b2c',
            'customer_name' => 'Custom ZATCA Test',
            'items' => [
                ['product_id' => $this->paint->id, 'quantity' => 1],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.zatca_status', 'cleared_phase2')
            ->assertJsonPath('data.zatca_uuid', 'custom-engine-uuid-001');
    }
}
