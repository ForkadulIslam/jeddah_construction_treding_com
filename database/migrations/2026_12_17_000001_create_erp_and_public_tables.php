<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_en');
            $table->string('name_ar');
            $table->enum('category', ['residential', 'commercial', 'industrial', 'renovation'])->default('residential');
            $table->string('location');
            $table->string('district')->nullable();
            $table->enum('status', ['planning', 'ongoing', 'completed'])->default('ongoing');
            $table->string('completion_year', 10)->nullable();
            $table->unsignedInteger('area_sqm')->nullable();
            $table->decimal('budget', 14, 2)->default(0);
            $table->text('summary_en')->nullable();
            $table->text('summary_ar')->nullable();
            $table->string('image_url')->nullable();
            $table->json('highlights')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('barcode')->nullable()->index();
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('category')->index();
            $table->string('brand')->nullable();
            $table->enum('item_type', ['raw_material', 'consumable', 'trading_item', 'finished_good'])->default('trading_item');
            $table->string('unit', 32);
            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->decimal('selling_price', 12, 2)->nullable();
            $table->decimal('tax_rate', 5, 2)->default(15.00);
            $table->string('tax_category', 8)->default('S');
            $table->boolean('is_purchasable')->default(true);
            $table->boolean('is_sellable')->default(false)->index();
            $table->json('allowed_sections');
            $table->unsignedInteger('reorder_level')->default(0);
            $table->json('specifications')->nullable();
            $table->string('image_url')->nullable();
            $table->timestamps();
        });

        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->enum('section', ['construction_site', 'workshop', 'sales_store', 'main_warehouse']);
            $table->decimal('quantity', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'section']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->enum('section', ['construction_site', 'workshop', 'sales_store', 'main_warehouse']);
            $table->enum('type', ['in', 'out', 'adjustment']);
            $table->decimal('quantity', 12, 2);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number')->unique();
            $table->enum('section', ['construction', 'workshop', 'sales']);
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('job_reference')->nullable();
            $table->string('supplier_name');
            $table->enum('status', ['pending_approval', 'approved', 'cancelled', 'received'])->default('pending_approval');
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->text('admin_remarks')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 14, 2);
            $table->timestamps();
        });

        Schema::create('sales_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->string('customer_name');
            $table->string('customer_vat_number', 32)->nullable();
            $table->enum('invoice_type', ['simplified_b2c', 'standard_b2b'])->default('simplified_b2c');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('vat_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('zatca_status')->default('pending_integration');
            $table->string('zatca_uuid')->nullable();
            $table->string('zatca_hash')->nullable();
            $table->text('zatca_qr_payload')->nullable();
            $table->string('tax_category', 8)->default('S');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('sales_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('vat_amount', 12, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('public_inquiries', function (Blueprint $table) {
            $table->id();
            $table->enum('inquiry_type', ['quote', 'contact', 'consultation'])->default('contact');
            $table->string('full_name');
            $table->string('company_name')->nullable();
            $table->string('phone', 40);
            $table->string('email')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->nullable();
            $table->string('service_interest')->nullable();
            $table->text('message');
            $table->enum('status', ['new', 'reviewed', 'quoted'])->default('new');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_inquiries');
        Schema::dropIfExists('sales_invoice_items');
        Schema::dropIfExists('sales_invoices');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventories');
        Schema::dropIfExists('products');
        Schema::dropIfExists('projects');
    }
};
