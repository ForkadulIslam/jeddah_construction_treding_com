<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\SalesInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $construction;

    private User $sales;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@demo.sa',
            'section' => 'admin_office',
            'password' => Hash::make('password123'),
        ]);

        $this->construction = User::create([
            'name' => 'Construction',
            'email' => 'construction@demo.sa',
            'section' => 'construction',
            'password' => Hash::make('password123'),
        ]);

        User::create([
            'name' => 'Workshop',
            'email' => 'workshop@demo.sa',
            'section' => 'workshop',
            'password' => Hash::make('password123'),
        ]);

        $this->sales = User::create([
            'name' => 'Sales',
            'email' => 'sales@demo.sa',
            'section' => 'sales',
            'password' => Hash::make('password123'),
        ]);

        $this->project = Project::create([
            'slug' => 'report-project',
            'name_en' => 'Obhur Plaza',
            'name_ar' => 'بلازا أبحر',
            'category' => 'commercial',
            'location' => 'Jeddah',
            'district' => 'Obhur',
            'status' => 'ongoing',
            'budget' => 100000.00,
        ]);

        $cement = Product::create([
            'sku' => 'CON-CEM-001',
            'name_en' => 'Cement',
            'name_ar' => 'أسمنت',
            'category' => 'Cement',
            'item_type' => 'raw_material',
            'unit' => 'bag',
            'purchase_price' => 20.00,
            'selling_price' => 25.00,
            'is_purchasable' => true,
            'is_sellable' => true,
            'allowed_sections' => ['construction', 'sales'],
            'reorder_level' => 50,
        ]);

        // Low stock in construction_site (30 <= 50), healthy in sales_store (100 > 50)
        Inventory::create(['product_id' => $cement->id, 'section' => 'construction_site', 'quantity' => 30]);
        Inventory::create(['product_id' => $cement->id, 'section' => 'sales_store', 'quantity' => 100]);

        PurchaseOrder::create([
            'po_number' => 'PO-2026-1001',
            'section' => 'construction',
            'project_id' => $this->project->id,
            'supplier_name' => 'Supplier A',
            'status' => 'approved',
            'total_amount' => 10000.00,
            'created_by' => $this->construction->id,
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        PurchaseOrder::create([
            'po_number' => 'PO-2026-1002',
            'section' => 'construction',
            'project_id' => $this->project->id,
            'supplier_name' => 'Supplier B',
            'status' => 'pending_approval',
            'total_amount' => 2500.00,
            'created_by' => $this->construction->id,
        ]);

        PurchaseOrder::create([
            'po_number' => 'PO-2026-1003',
            'section' => 'sales',
            'job_reference' => 'restock',
            'supplier_name' => 'Supplier C',
            'status' => 'cancelled',
            'total_amount' => 1500.00,
            'admin_remarks' => 'Overbudget',
            'created_by' => $this->sales->id,
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        SalesInvoice::create([
            'invoice_number' => 'INV-2026-1001',
            'customer_name' => 'Client Co',
            'customer_vat_number' => '310123456700003',
            'invoice_type' => 'standard_b2b',
            'subtotal' => 20000.00,
            'vat_amount' => 3000.00,
            'total_amount' => 23000.00,
            'zatca_status' => 'verified_mock',
            'tax_category' => 'S',
            'created_by' => $this->sales->id,
        ]);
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

    public function test_only_admin_office_can_access_admin_reports(): void
    {
        $this->getJson('/api/v1/reports/admin')->assertStatus(401);

        foreach (['construction', 'workshop', 'sales'] as $section) {
            $headers = $this->authHeaders($section);
            $this->asActor($headers)->getJson('/api/v1/reports/admin')->assertStatus(403);
        }
    }

    public function test_admin_reports_returns_accurate_po_inventory_sales_and_project_analytics(): void
    {
        $adminHeaders = $this->authHeaders('admin_office');

        $res = $this->asActor($adminHeaders)->getJson('/api/v1/reports/admin');
        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.po_analytics.overall.total_count', 3)
            ->assertJsonPath('data.po_analytics.overall.statuses.approved.count', 1)
            ->assertJsonPath('data.po_analytics.overall.statuses.approved.total_sar', 10000)
            ->assertJsonPath('data.po_analytics.overall.statuses.pending_approval.count', 1)
            ->assertJsonPath('data.po_analytics.overall.statuses.cancelled.count', 1)
            ->assertJsonPath('data.inventory_valuation.total_valuation_sar', 2600) // (30 + 100) * 20
            ->assertJsonPath('data.inventory_valuation.low_stock_count', 1)
            ->assertJsonPath('data.sales_vs_purchasing.approved_po_spend_sar', 10000)
            ->assertJsonPath('data.sales_vs_purchasing.sales_revenue_incl_vat_sar', 23000)
            ->assertJsonPath('data.sales_vs_purchasing.net_position_sar', 13000)
            ->assertJsonPath('data.project_material_costs.0.approved_po_spend_sar', 10000)
            ->assertJsonPath('data.project_material_costs.0.budget_utilization_pct', 10);
    }
}
