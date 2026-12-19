<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\Project;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private Product $cement;

    private Product $aluProfile;

    private Product $steelTube;

    private Product $finishedGate;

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

        $this->project = Project::create([
            'slug' => 'inv-test-villa',
            'name_en' => 'Al-Shati Villa',
            'name_ar' => 'فيلا الشاطئ',
            'category' => 'residential',
            'location' => 'Jeddah',
            'status' => 'ongoing',
            'budget' => 2000000,
        ]);

        $this->cement = Product::create([
            'sku' => 'CON-CEM-001',
            'name_en' => 'Portland Cement',
            'name_ar' => 'أسمنت',
            'category' => 'Cement & Concrete',
            'item_type' => 'raw_material',
            'unit' => 'bag',
            'purchase_price' => 14.50,
            'selling_price' => 18.00,
            'is_purchasable' => true,
            'is_sellable' => true,
            'allowed_sections' => ['construction', 'sales'],
            'reorder_level' => 100,
        ]);

        $this->aluProfile = Product::create([
            'sku' => 'WRK-ALU-001',
            'name_en' => 'Aluminum Profile',
            'name_ar' => 'ألمنيوم',
            'category' => 'Aluminum & Glass',
            'item_type' => 'raw_material',
            'unit' => 'bar',
            'purchase_price' => 145.00,
            'is_purchasable' => true,
            'is_sellable' => false,
            'allowed_sections' => ['workshop'],
            'reorder_level' => 30,
        ]);

        $this->steelTube = Product::create([
            'sku' => 'WRK-STL-040',
            'name_en' => 'Steel Tube',
            'name_ar' => 'تيوب حديد',
            'category' => 'Metal Fabrication',
            'item_type' => 'raw_material',
            'unit' => 'piece',
            'purchase_price' => 68.00,
            'is_purchasable' => true,
            'is_sellable' => false,
            'allowed_sections' => ['workshop'],
            'reorder_level' => 25,
        ]);

        $this->finishedGate = Product::create([
            'sku' => 'FIN-GAT-001',
            'name_en' => 'Custom Steel Gate',
            'name_ar' => 'بوابة حديد',
            'category' => 'Finished Metalwork',
            'item_type' => 'finished_good',
            'unit' => 'piece',
            'purchase_price' => 2200.00,
            'selling_price' => 3800.00,
            'is_purchasable' => false,
            'is_sellable' => true,
            'allowed_sections' => ['workshop', 'sales'],
            'reorder_level' => 2,
        ]);

        Inventory::create(['product_id' => $this->cement->id, 'section' => 'construction_site', 'quantity' => 120]);
        Inventory::create(['product_id' => $this->cement->id, 'section' => 'main_warehouse', 'quantity' => 300]);
        Inventory::create(['product_id' => $this->aluProfile->id, 'section' => 'workshop', 'quantity' => 50]);
        Inventory::create(['product_id' => $this->steelTube->id, 'section' => 'workshop', 'quantity' => 40]);
        Inventory::create(['product_id' => $this->finishedGate->id, 'section' => 'sales_store', 'quantity' => 2]);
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

    public function test_inventory_listing_is_section_scoped_and_flags_low_stock(): void
    {
        $conHeaders = $this->authHeaders('construction');
        $adminHeaders = $this->authHeaders('admin_office');

        $conRes = $this->asActor($conHeaders)->getJson('/api/v1/inventory');
        $conRes->assertOk()
            ->assertJsonPath('data.warehouse', 'construction_site')
            ->assertJsonCount(1, 'data.inventories')
            ->assertJsonPath('data.inventories.0.is_low_stock', false);

        $adminRes = $this->asActor($adminHeaders)->getJson('/api/v1/inventory');
        $adminRes->assertOk()
            ->assertJsonPath('data.warehouse', 'all')
            ->assertJsonPath('data.summary.low_stock_count', 1); // finishedGate at sales_store qty 2 <= reorder_level 2
    }

    public function test_construction_consumes_material_against_project_and_blocks_overdraw(): void
    {
        $conHeaders = $this->authHeaders('construction');
        $salesHeaders = $this->authHeaders('sales');

        // Sales user cannot log consumption
        $this->asActor($salesHeaders)->postJson('/api/v1/inventory/consume', [
            'product_id' => $this->cement->id,
            'quantity' => 10,
            'project_id' => $this->project->id,
        ])->assertStatus(403);

        // Overdrawing beyond 120 bags fails
        $this->asActor($conHeaders)->postJson('/api/v1/inventory/consume', [
            'product_id' => $this->cement->id,
            'quantity' => 200,
            'project_id' => $this->project->id,
        ])->assertStatus(422);

        // Consuming 30 bags succeeds and drops stock to 90 (which triggers low_stock <= 100!)
        $res = $this->asActor($conHeaders)->postJson('/api/v1/inventory/consume', [
            'product_id' => $this->cement->id,
            'quantity' => 30,
            'project_id' => $this->project->id,
            'notes' => 'Slab pour batch 1',
        ]);

        $res->assertOk();
        $inv = Inventory::where('product_id', $this->cement->id)->where('section', 'construction_site')->first();
        $this->assertEquals(90.00, (float) $inv->quantity);

        $movement = StockMovement::where('reference_type', 'project_consumption')->first();
        $this->assertNotNull($movement);
        $this->assertEquals('out', $movement->type);
        $this->assertEquals(30.00, (float) $movement->quantity);
    }

    public function test_workshop_converts_raw_materials_to_finished_good_and_transfers_to_sales(): void
    {
        $workshopHeaders = $this->authHeaders('workshop');
        $conHeaders = $this->authHeaders('construction');

        // Construction cannot trigger workshop transfer
        $this->asActor($conHeaders)->postJson('/api/v1/inventory/workshop-transfer', [
            'finished_product_id' => $this->finishedGate->id,
            'finished_quantity' => 1,
            'job_order' => 'JOB-999',
            'raw_materials' => [
                ['product_id' => $this->aluProfile->id, 'quantity' => 4],
            ],
        ])->assertStatus(403);

        // Valid workshop conversion & transfer
        $res = $this->asActor($workshopHeaders)->postJson('/api/v1/inventory/workshop-transfer', [
            'finished_product_id' => $this->finishedGate->id,
            'finished_quantity' => 2,
            'job_order' => 'JOB-2026-GATE-07',
            'notes' => 'Powder coated matte black',
            'raw_materials' => [
                ['product_id' => $this->aluProfile->id, 'quantity' => 6],
                ['product_id' => $this->steelTube->id, 'quantity' => 10],
            ],
        ]);

        $res->assertOk();

        // Workshop raw materials decremented
        $this->assertEquals(
            44.00,
            (float) Inventory::where('product_id', $this->aluProfile->id)->where('section', 'workshop')->value('quantity')
        );
        $this->assertEquals(
            30.00,
            (float) Inventory::where('product_id', $this->steelTube->id)->where('section', 'workshop')->value('quantity')
        );

        // Sales store finished gate incremented from 2 to 4
        $this->assertEquals(
            4.00,
            (float) Inventory::where('product_id', $this->finishedGate->id)->where('section', 'sales_store')->value('quantity')
        );

        $this->assertEquals(2, StockMovement::where('reference_type', 'workshop_production')->count());
        $this->assertEquals(1, StockMovement::where('reference_type', 'workshop_transfer')->count());
    }

    public function test_admin_can_adjust_inventory_across_warehouses(): void
    {
        $adminHeaders = $this->authHeaders('admin_office');
        $workshopHeaders = $this->authHeaders('workshop');

        $this->asActor($workshopHeaders)->postJson('/api/v1/inventory/adjust', [
            'product_id' => $this->cement->id,
            'section' => 'main_warehouse',
            'type' => 'in',
            'quantity' => 50,
            'notes' => 'Unauthorized attempt',
        ])->assertStatus(403);

        $this->asActor($adminHeaders)->postJson('/api/v1/inventory/adjust', [
            'product_id' => $this->cement->id,
            'section' => 'main_warehouse',
            'type' => 'in',
            'quantity' => 50,
            'notes' => 'Buffer restock from Yanbu plant',
        ])->assertOk();

        $this->assertEquals(
            350.00,
            (float) Inventory::where('product_id', $this->cement->id)->where('section', 'main_warehouse')->value('quantity')
        );
    }
}
