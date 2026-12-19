<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PurchaseOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $construction;

    private User $workshop;

    private Project $project;

    private Product $cement;

    private Product $aluProfile;

    private Product $finishedGate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Demo',
            'email' => 'admin@demo.sa',
            'section' => 'admin_office',
            'password' => Hash::make('password123'),
        ]);

        $this->construction = User::create([
            'name' => 'Construction Demo',
            'email' => 'construction@demo.sa',
            'section' => 'construction',
            'password' => Hash::make('password123'),
        ]);

        $this->workshop = User::create([
            'name' => 'Workshop Demo',
            'email' => 'workshop@demo.sa',
            'section' => 'workshop',
            'password' => Hash::make('password123'),
        ]);

        $this->project = Project::create([
            'slug' => 'test-jeddah-villa',
            'name_en' => 'Test Jeddah Villa',
            'name_ar' => 'فيلا جدة',
            'category' => 'residential',
            'location' => 'Jeddah',
            'status' => 'ongoing',
            'budget' => 1500000,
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
            'name_en' => 'Aluminum Profile Bar',
            'name_ar' => 'قطاع ألمنيوم',
            'category' => 'Aluminum & Glass',
            'item_type' => 'raw_material',
            'unit' => 'bar',
            'purchase_price' => 145.00,
            'selling_price' => null,
            'is_purchasable' => true,
            'is_sellable' => false,
            'allowed_sections' => ['workshop'],
            'reorder_level' => 30,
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

        Inventory::create([
            'product_id' => $this->cement->id,
            'section' => 'construction_site',
            'quantity' => 50,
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

    public function test_construction_user_creates_po_and_is_blocked_from_disallowed_items(): void
    {
        $headers = $this->authHeaders('construction');

        // Catalog only returns purchasable products allowed for construction
        $catalogRes = $this->withHeaders($headers)->getJson('/api/v1/purchase-orders/catalog');
        $catalogRes->assertOk()->assertJsonCount(1, 'data.products');

        // Workshop-only item must fail validation
        $this->withHeaders($headers)->postJson('/api/v1/purchase-orders', [
            'project_id' => $this->project->id,
            'supplier_name' => 'Jeddah Supplier',
            'items' => [
                ['product_id' => $this->aluProfile->id, 'quantity' => 5],
            ],
        ])->assertStatus(422);

        // Non-purchasable finished good must fail validation
        $this->withHeaders($headers)->postJson('/api/v1/purchase-orders', [
            'project_id' => $this->project->id,
            'supplier_name' => 'Jeddah Supplier',
            'items' => [
                ['product_id' => $this->finishedGate->id, 'quantity' => 1],
            ],
        ])->assertStatus(422);

        // Valid construction PO succeeds
        $createRes = $this->withHeaders($headers)->postJson('/api/v1/purchase-orders', [
            'project_id' => $this->project->id,
            'supplier_name' => 'Red Sea Cement Co.',
            'notes' => 'Deliver to Al-Shati site.',
            'items' => [
                ['product_id' => $this->cement->id, 'quantity' => 100],
            ],
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.section', 'construction')
            ->assertJsonPath('data.status', 'pending_approval')
            ->assertJsonPath('data.total_amount', '1450.00');
    }

    public function test_admin_approval_grn_inventory_increment_and_strict_transitions(): void
    {
        $constructionHeaders = $this->authHeaders('construction');
        $adminHeaders = $this->authHeaders('admin_office');
        $workshopHeaders = $this->authHeaders('workshop');

        $createRes = $this->asActor($constructionHeaders)->postJson('/api/v1/purchase-orders', [
            'project_id' => $this->project->id,
            'supplier_name' => 'Red Sea Cement Co.',
            'items' => [
                ['product_id' => $this->cement->id, 'quantity' => 40],
            ],
        ]);
        $createRes->assertStatus(201);
        $poId = $createRes->json('data.id');

        // Cannot receive before approval
        $this->asActor($adminHeaders)
            ->postJson("/api/v1/purchase-orders/{$poId}/receive")
            ->assertStatus(422);

        // Construction user cannot approve or receive
        $this->asActor($constructionHeaders)
            ->putJson("/api/v1/purchase-orders/{$poId}/review", ['status' => 'approved'])
            ->assertStatus(403);

        // Workshop cannot view construction PO
        $this->asActor($workshopHeaders)
            ->getJson("/api/v1/purchase-orders/{$poId}")
            ->assertStatus(403);

        // Admin approves PO
        $this->asActor($adminHeaders)
            ->putJson("/api/v1/purchase-orders/{$poId}/review", [
                'status' => 'approved',
                'admin_remarks' => 'Approved for immediate dispatch.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.reviewed_by', $this->admin->id);

        // Admin marks as received (GRN)
        $this->asActor($adminHeaders)
            ->postJson("/api/v1/purchase-orders/{$poId}/receive")
            ->assertOk()
            ->assertJsonPath('data.status', 'received');

        // Verify inventory incremented from 50 to 90 in construction_site
        $inv = Inventory::where('product_id', $this->cement->id)
            ->where('section', 'construction_site')
            ->first();
        $this->assertEquals(90.00, (float) $inv->quantity);

        // Verify stock movement logged
        $movement = StockMovement::where('reference_type', 'purchase_order')
            ->where('reference_id', $poId)
            ->first();
        $this->assertNotNull($movement);
        $this->assertEquals('in', $movement->type);
        $this->assertEquals(40.00, (float) $movement->quantity);

        // Cannot receive twice
        $this->asActor($adminHeaders)
            ->postJson("/api/v1/purchase-orders/{$poId}/receive")
            ->assertStatus(422);
    }

    public function test_cancellation_requires_remarks_and_blocks_subsequent_approval(): void
    {
        $workshopHeaders = $this->authHeaders('workshop');
        $adminHeaders = $this->authHeaders('admin_office');

        $createRes = $this->asActor($workshopHeaders)->postJson('/api/v1/purchase-orders', [
            'job_order' => 'JOB-2026-088',
            'supplier_name' => 'Alupco Partner',
            'items' => [
                ['product_id' => $this->aluProfile->id, 'quantity' => 10],
            ],
        ]);
        $createRes->assertStatus(201);
        $poId = $createRes->json('data.id');

        // Cancelling without remarks fails validation
        $this->asActor($adminHeaders)
            ->putJson("/api/v1/purchase-orders/{$poId}/review", [
                'status' => 'cancelled',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['admin_remarks']);

        // Cancelling with remarks succeeds
        $this->asActor($adminHeaders)
            ->putJson("/api/v1/purchase-orders/{$poId}/review", [
                'status' => 'cancelled',
                'admin_remarks' => 'Use existing workshop buffer stock first.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        // Cannot approve an already cancelled PO
        $this->asActor($adminHeaders)
            ->putJson("/api/v1/purchase-orders/{$poId}/review", [
                'status' => 'approved',
                'admin_remarks' => 'Trying to override.',
            ])
            ->assertStatus(422);

        $this->assertSame('cancelled', PurchaseOrder::find($poId)->status);
    }
}
