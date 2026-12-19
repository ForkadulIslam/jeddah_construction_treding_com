<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_only_admin_office_can_manage_inventory_items(): void
    {
        $this->getJson('/api/v1/products')->assertStatus(401);

        foreach (['construction', 'workshop', 'sales'] as $section) {
            $headers = $this->authHeaders($section);
            $this->asActor($headers)->getJson('/api/v1/products')->assertStatus(403);
            $this->asActor($headers)->postJson('/api/v1/products', [])->assertStatus(403);
        }
    }

    public function test_admin_can_create_and_update_inventory_items_with_initial_stock(): void
    {
        $adminHeaders = $this->authHeaders('admin_office');

        // Validation: sellable item without selling_price fails
        $this->asActor($adminHeaders)->postJson('/api/v1/products', [
            'sku' => 'CON-SND-001',
            'name_en' => 'Washed White Silica Sand',
            'name_ar' => 'رمل سيليكا أبيض مغسول',
            'category' => 'Cement & Concrete',
            'item_type' => 'raw_material',
            'unit' => 'ton',
            'purchase_price' => 55.00,
            'is_purchasable' => true,
            'is_sellable' => true,
            'allowed_sections' => ['construction', 'sales'],
            'reorder_level' => 10,
        ])->assertStatus(422)->assertJsonValidationErrors(['selling_price']);

        // Create succeeds with opening stock
        $createRes = $this->asActor($adminHeaders)->postJson('/api/v1/products', [
            'sku' => 'con-snd-001',
            'barcode' => '6281009990011',
            'name_en' => 'Washed White Silica Sand',
            'name_ar' => 'رمل سيليكا أبيض مغسول',
            'category' => 'Cement & Concrete',
            'brand' => 'Jeddah Quarries',
            'item_type' => 'raw_material',
            'unit' => 'ton',
            'purchase_price' => 55.00,
            'selling_price' => 80.00,
            'tax_rate' => 15.00,
            'is_purchasable' => true,
            'is_sellable' => true,
            'allowed_sections' => ['construction', 'sales'],
            'reorder_level' => 10,
            'specifications' => ['grade' => 'Fine Plastering'],
            'initial_stock' => [
                'construction_site' => 25,
                'sales_store' => 12,
            ],
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.sku', 'CON-SND-001')
            ->assertJsonPath('data.total_stock', 37);

        $productId = $createRes->json('data.id');
        $this->assertEquals(25.00, (float) Inventory::where('product_id', $productId)->where('section', 'construction_site')->value('quantity'));
        $this->assertEquals(12.00, (float) Inventory::where('product_id', $productId)->where('section', 'sales_store')->value('quantity'));
        $this->assertEquals(2, StockMovement::where('product_id', $productId)->where('reference_type', 'opening_balance')->count());

        // Update item
        $updateRes = $this->asActor($adminHeaders)->putJson("/api/v1/products/{$productId}", [
            'sku' => 'CON-SND-001',
            'barcode' => '6281009990011',
            'name_en' => 'Washed White Silica Sand (Premium)',
            'name_ar' => 'رمل سيليكا أبيض ممتاز',
            'category' => 'Cement & Concrete',
            'brand' => 'Jeddah Quarries',
            'item_type' => 'raw_material',
            'unit' => 'ton',
            'purchase_price' => 60.00,
            'selling_price' => 85.00,
            'tax_rate' => 15.00,
            'is_purchasable' => true,
            'is_sellable' => true,
            'allowed_sections' => ['construction', 'sales', 'workshop'],
            'reorder_level' => 15,
            'specifications' => ['grade' => 'Super Fine'],
        ]);

        $updateRes->assertOk()
            ->assertJsonPath('data.name_en', 'Washed White Silica Sand (Premium)')
            ->assertJsonPath('data.selling_price', 85)
            ->assertJsonPath('data.reorder_level', 15);

        $this->assertSame('Washed White Silica Sand (Premium)', Product::find($productId)->name_en);
    }
}
