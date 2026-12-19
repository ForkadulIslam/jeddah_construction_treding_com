<?php

namespace Database\Seeders;

use App\Contracts\ZatcaProcessorInterface;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\SalesInvoice;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@demo.sa'],
            [
                'name' => 'Tariq Al-Ghamdi',
                'section' => 'admin_office',
                'phone' => '+966 50 411 2200',
                'title_en' => 'Operations & Finance Director',
                'title_ar' => 'مدير العمليات والمالية',
                'password' => Hash::make('password123'),
            ]
        );

        $constructionUser = User::updateOrCreate(
            ['email' => 'construction@demo.sa'],
            [
                'name' => 'Eng. Khalid Al-Harbi',
                'section' => 'construction',
                'phone' => '+966 55 301 4411',
                'title_en' => 'Senior Site Engineer',
                'title_ar' => 'مهندس موقع أول',
                'password' => Hash::make('password123'),
            ]
        );

        $workshopUser = User::updateOrCreate(
            ['email' => 'workshop@demo.sa'],
            [
                'name' => 'Faisal Al-Zahrani',
                'section' => 'workshop',
                'phone' => '+966 54 782 1900',
                'title_en' => 'Fabrication Workshop Supervisor',
                'title_ar' => 'مشرف ورشة التصنيع',
                'password' => Hash::make('password123'),
            ]
        );

        $salesUser = User::updateOrCreate(
            ['email' => 'sales@demo.sa'],
            [
                'name' => 'Nasser Al-Otaibi',
                'section' => 'sales',
                'phone' => '+966 56 909 3312',
                'title_en' => 'Sales Counter Manager',
                'title_ar' => 'مدير معرض المبيعات',
                'password' => Hash::make('password123'),
            ]
        );

        $projects = [
            [
                'slug' => 'al-shati-seafront-villa',
                'name_en' => 'Al-Shati Contemporary Seafront Villa',
                'name_ar' => 'فيلا الشاطئ السكنية الحديثة',
                'category' => 'residential',
                'location' => 'Jeddah',
                'district' => 'Al-Shati District',
                'status' => 'completed',
                'completion_year' => '2026',
                'area_sqm' => 920,
                'budget' => 3450000.00,
                'summary_en' => 'Turnkey luxury 3-story residence featuring thermal-break glazing, limestone cladding, MEP integration, and bespoke laser-cut steel perimeter gates fabricated in-house.',
                'summary_ar' => 'تنفيذ متكامل لفيلا سكنية فاخرة من 3 طوابق مع واجهات حجرية وعزل حراري وبوابات حديدية مصنعة في ورشتنا.',
                'image_url' => '/images/project-alshati-villa.jpg',
                'highlights' => ['Turnkey Structural & MEP', 'Custom Mashrabiya Steelwork', 'SASO Thermal Envelope'],
                'is_featured' => true,
            ],
            [
                'slug' => 'obhur-coastal-plaza',
                'name_en' => 'Obhur North Commercial Plaza',
                'name_ar' => 'بلازا أبحر الشمالية التجاري',
                'category' => 'commercial',
                'location' => 'Jeddah',
                'district' => 'Obhur Al-Shamaliyah',
                'status' => 'ongoing',
                'completion_year' => '2027',
                'area_sqm' => 4200,
                'budget' => 11800000.00,
                'summary_en' => 'Mixed-use retail and office boulevard plaza with cantilevered concrete canopies, structural curtain walls, and integrated architectural metalwork.',
                'summary_ar' => 'مجمع تجاري ومكتبي حديث في أبحر الشمالية يضم واجهات زجاجية ومظلات خرسانية وأعمال معدنية متخصصة.',
                'image_url' => '/images/project-obhur-plaza.jpg',
                'highlights' => ['Post-Tension Concrete', 'Alupco Curtain Walls', '68% Construction Complete'],
                'is_featured' => true,
            ],
            [
                'slug' => 'al-rawdah-executive-villas',
                'name_en' => 'Al-Rawdah Twin Executive Villas',
                'name_ar' => 'فلل الروضة التوأم التنفيذية',
                'category' => 'residential',
                'location' => 'Jeddah',
                'district' => 'Al-Rawdah District',
                'status' => 'ongoing',
                'completion_year' => '2027',
                'area_sqm' => 1450,
                'budget' => 4900000.00,
                'summary_en' => 'Dual contemporary villas currently in finishing stages with Saudi Ceramics porcelain installations, Jotun architectural coatings, and custom workshop doors.',
                'summary_ar' => 'مشروع فيلتين متصلتين في مرحلة التشطيبات النهائية باستخدام بورسلان الخزف السعودي ودهانات جوتن وأبواب الورشة.',
                'image_url' => '/images/hero-jeddah.jpg',
                'highlights' => ['In Finishing Stage', 'In-House Aluminum Joinery', 'Smart Irrigation & MEP'],
                'is_featured' => true,
            ],
            [
                'slug' => 'al-khamrah-fabrication-hub',
                'name_en' => 'Al-Khamrah Industrial Steel Hangar',
                'name_ar' => 'هنجر الخمرة الصناعي للحديد',
                'category' => 'industrial',
                'location' => 'Jeddah',
                'district' => 'Al-Khamrah Industrial',
                'status' => 'completed',
                'completion_year' => '2025',
                'area_sqm' => 3500,
                'budget' => 5200000.00,
                'summary_en' => 'High-bay structural steel warehouse and fabrication facility built for heavy CNC machinery, overhead crane rails, and industrial epoxy flooring.',
                'summary_ar' => 'مستودع وورشة تصنيع هياكل حديدية متكاملة مجهزة للرافعات الجسرية وأرضيات الإيبوكسي الصناعية.',
                'image_url' => '/images/workshop-fabrication.jpg',
                'highlights' => ['Heavy Structural Steel', 'Industrial Epoxy Slab', 'Fire-Rated Cladding'],
                'is_featured' => false,
            ],
            [
                'slug' => 'al-hamra-showroom-fitout',
                'name_en' => 'Al-Hamra Architectural Showroom Fit-Out',
                'name_ar' => 'تجهيز معرض الحمراء لمواد البناء',
                'category' => 'renovation',
                'location' => 'Jeddah',
                'district' => 'Al-Hamra District',
                'status' => 'completed',
                'completion_year' => '2026',
                'area_sqm' => 680,
                'budget' => 1150000.00,
                'summary_en' => 'Complete commercial interior renovation featuring custom steel display racks, travertine stone reception counters, and acoustic ceiling systems.',
                'summary_ar' => 'تجديد داخلي كامل لمعرض تجاري مع حوامل عرض معدنية مخصصة وتكسية حجرية وأسقف عازلة للصوت.',
                'image_url' => '/images/materials-showroom.jpg',
                'highlights' => ['60-Day Fast Track', 'Custom Steel Racking', 'Bespoke Lighting'],
                'is_featured' => false,
            ],
            [
                'slug' => 'al-mohammadiyyah-boutique-apartments',
                'name_en' => 'Al-Mohammadiyyah Boutique Residences',
                'name_ar' => 'شقق المحمدية السكنية',
                'category' => 'residential',
                'location' => 'Jeddah',
                'district' => 'Al-Mohammadiyyah',
                'status' => 'ongoing',
                'completion_year' => '2027',
                'area_sqm' => 2800,
                'budget' => 7600000.00,
                'summary_en' => '12-unit boutique residential building designed for energy efficiency with insulated concrete masonry, PPR thermal piping, and aluminum Mashrabiya screens.',
                'summary_ar' => 'مبنى سكني يضم 12 وحدة مصممة بكفاءة عالية للطاقة باستخدام البلوك المعزول والسباكة الحرارية وواجهات الألمنيوم.',
                'image_url' => '/images/project-alshati-villa.jpg',
                'highlights' => ['12 Luxury Units', 'Insulated Masonry', 'Custom Balcony Railings'],
                'is_featured' => false,
            ],
        ];

        foreach ($projects as $projectData) {
            Project::updateOrCreate(['slug' => $projectData['slug']], $projectData);
        }

        $sampleJsonPath = base_path('sample_product_structure.json');
        $json = json_decode(file_get_contents($sampleJsonPath), true, 512, JSON_THROW_ON_ERROR);

        $imageMap = [
            'Cement & Concrete' => '/images/materials-showroom.jpg',
            'Masonry' => '/images/materials-showroom.jpg',
            'Paints & Coatings' => '/images/materials-showroom.jpg',
            'Tiles & Flooring' => '/images/materials-showroom.jpg',
            'Plumbing & MEP' => '/images/materials-showroom.jpg',
            'Workshop Consumables' => '/images/workshop-fabrication.jpg',
            'Finished Metalwork' => '/images/workshop-fabrication.jpg',
            'Steel & Rebar' => '/images/workshop-fabrication.jpg',
            'Aluminum & Glass' => '/images/workshop-fabrication.jpg',
            'Metal Fabrication' => '/images/workshop-fabrication.jpg',
        ];

        $sectionMap = [
            'construction' => 'construction_site',
            'workshop' => 'workshop',
            'sales' => 'sales_store',
        ];

        foreach ($json['products'] as $item) {
            $product = Product::updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'barcode' => $item['barcode'] ?? null,
                    'name_en' => $item['name_en'],
                    'name_ar' => $item['name_ar'],
                    'category' => $item['category'],
                    'brand' => $item['brand'] ?? null,
                    'item_type' => $item['item_type'],
                    'unit' => $item['unit_of_measure'],
                    'purchase_price' => $item['purchase_price'],
                    'selling_price' => $item['selling_price'],
                    'tax_rate' => $item['tax_rate'],
                    'tax_category' => $item['tax_category'],
                    'is_purchasable' => $item['is_purchasable'],
                    'is_sellable' => $item['is_sellable'],
                    'allowed_sections' => $item['allowed_sections'],
                    'reorder_level' => $item['reorder_level'],
                    'specifications' => $item['specifications'] ?? [],
                    'image_url' => $imageMap[$item['category']] ?? '/images/materials-showroom.jpg',
                ]
            );

            foreach ($item['initial_stock'] as $rawSection => $qty) {
                $dbSection = $sectionMap[$rawSection] ?? null;
                if ($dbSection === null) {
                    continue;
                }

                $inventory = Inventory::updateOrCreate(
                    ['product_id' => $product->id, 'section' => $dbSection],
                    ['quantity' => $qty]
                );

                if ((float) $qty > 0 && StockMovement::where('product_id', $product->id)->where('section', $dbSection)->count() === 0) {
                    StockMovement::create([
                        'product_id' => $product->id,
                        'section' => $dbSection,
                        'type' => 'in',
                        'quantity' => $qty,
                        'reference_type' => 'initial_seed',
                        'reference_id' => $inventory->id,
                        'notes' => 'Initial warehouse stock balance',
                        'created_by' => $admin->id,
                    ]);
                }
            }
        }

        if (PurchaseOrder::count() === 0) {
            $obhurProject = Project::where('slug', 'obhur-coastal-plaza')->first();
            $rawdahProject = Project::where('slug', 'al-rawdah-executive-villas')->first();

            $cement = Product::where('sku', 'CON-CEM-001')->first();
            $rebar = Product::where('sku', 'CON-STL-012')->first();
            $aluProfile = Product::where('sku', 'WRK-ALU-001')->first();
            $steelTube = Product::where('sku', 'WRK-STL-040')->first();
            $paint = Product::where('sku', 'SLS-PNT-001')->first();
            $tile = Product::where('sku', 'SLS-TIL-060')->first();

            if ($obhurProject && $cement && $rebar) {
                $po1Total = (120 * (float) $cement->purchase_price) + (4 * (float) $rebar->purchase_price);
                $po1 = PurchaseOrder::create([
                    'po_number' => 'PO-2026-0001',
                    'section' => 'construction',
                    'project_id' => $obhurProject->id,
                    'supplier_name' => 'Red Sea Building Supply Co.',
                    'status' => 'pending_approval',
                    'total_amount' => $po1Total,
                    'notes' => 'Phase 2 structural concrete & rebar delivery for Obhur Plaza.',
                    'created_by' => $constructionUser->id,
                ]);
                $po1->items()->createMany([
                    [
                        'product_id' => $cement->id,
                        'quantity' => 120,
                        'unit_price' => $cement->purchase_price,
                        'total_price' => 120 * (float) $cement->purchase_price,
                    ],
                    [
                        'product_id' => $rebar->id,
                        'quantity' => 4,
                        'unit_price' => $rebar->purchase_price,
                        'total_price' => 4 * (float) $rebar->purchase_price,
                    ],
                ]);
            }

            if ($aluProfile && $steelTube) {
                $po2Total = (25 * (float) $aluProfile->purchase_price) + (30 * (float) $steelTube->purchase_price);
                $po2 = PurchaseOrder::create([
                    'po_number' => 'PO-2026-0002',
                    'section' => 'workshop',
                    'job_reference' => 'JOB-2026-014 (Al-Rawdah Villa Gates & Windows)',
                    'supplier_name' => 'Jeddah Metal & Extrusions Trading',
                    'status' => 'approved',
                    'total_amount' => $po2Total,
                    'notes' => 'Thermal-break aluminum & square hollow tubes for gate fabrication.',
                    'admin_remarks' => 'Approved by Finance. Proceed with supplier dispatch to Al-Khamrah workshop.',
                    'created_by' => $workshopUser->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now()->subHours(5),
                ]);
                $po2->items()->createMany([
                    [
                        'product_id' => $aluProfile->id,
                        'quantity' => 25,
                        'unit_price' => $aluProfile->purchase_price,
                        'total_price' => 25 * (float) $aluProfile->purchase_price,
                    ],
                    [
                        'product_id' => $steelTube->id,
                        'quantity' => 30,
                        'unit_price' => $steelTube->purchase_price,
                        'total_price' => 30 * (float) $steelTube->purchase_price,
                    ],
                ]);
            }

            if ($paint && $tile) {
                $po3Total = (20 * (float) $paint->purchase_price) + (80 * (float) $tile->purchase_price);
                $po3 = PurchaseOrder::create([
                    'po_number' => 'PO-2026-0003',
                    'section' => 'sales',
                    'job_reference' => 'restock',
                    'supplier_name' => 'Western Region Finishes Distributors',
                    'status' => 'received',
                    'total_amount' => $po3Total,
                    'notes' => 'Monthly showroom restock for Jotun matte paint and porcelain tiles.',
                    'admin_remarks' => 'Approved for Q4 showroom inventory buffer.',
                    'created_by' => $salesUser->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now()->subDays(2),
                ]);
                $po3->items()->createMany([
                    [
                        'product_id' => $paint->id,
                        'quantity' => 20,
                        'unit_price' => $paint->purchase_price,
                        'total_price' => 20 * (float) $paint->purchase_price,
                    ],
                    [
                        'product_id' => $tile->id,
                        'quantity' => 80,
                        'unit_price' => $tile->purchase_price,
                        'total_price' => 80 * (float) $tile->purchase_price,
                    ],
                ]);
            }

            if ($rawdahProject && $cement) {
                $po4Total = 400 * (float) $cement->purchase_price;
                $po4 = PurchaseOrder::create([
                    'po_number' => 'PO-2026-0004',
                    'section' => 'construction',
                    'project_id' => $rawdahProject->id,
                    'supplier_name' => 'Al-Madinah Bulk Cement Logistics',
                    'status' => 'cancelled',
                    'total_amount' => $po4Total,
                    'notes' => 'Duplicate cement order requested before site slab inspection.',
                    'admin_remarks' => 'Rejected: Al-Rawdah site already has 250 bags on hand; resubmit after slab pour schedule.',
                    'created_by' => $constructionUser->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now()->subDay(),
                ]);
                $po4->items()->create([
                    'product_id' => $cement->id,
                    'quantity' => 400,
                    'unit_price' => $cement->purchase_price,
                    'total_price' => $po4Total,
                ]);
            }
        }

        // Seed central main_warehouse reserve stock
        $mainReserve = [
            'CON-CEM-001' => 300,
            'CON-STL-012' => 12,
            'SLS-TIL-060' => 220,
        ];
        foreach ($mainReserve as $sku => $qty) {
            $prod = Product::where('sku', $sku)->first();
            if ($prod) {
                $inv = Inventory::firstOrCreate(
                    ['product_id' => $prod->id, 'section' => 'main_warehouse'],
                    ['quantity' => $qty]
                );
                if (StockMovement::where('product_id', $prod->id)->where('section', 'main_warehouse')->count() === 0) {
                    StockMovement::create([
                        'product_id' => $prod->id,
                        'section' => 'main_warehouse',
                        'type' => 'in',
                        'quantity' => $qty,
                        'reference_type' => 'initial_seed',
                        'reference_id' => $inv->id,
                        'notes' => 'Main warehouse strategic reserve stock',
                        'created_by' => $admin->id,
                    ]);
                }
            }
        }

        // Seed 2 realistic sales invoices (Simplified B2C & Standard B2B)
        if (SalesInvoice::count() === 0) {
            $zatca = app(ZatcaProcessorInterface::class);
            $paint = Product::where('sku', 'SLS-PNT-001')->first();
            $tile = Product::where('sku', 'SLS-TIL-060')->first();
            $gate = Product::where('sku', 'FIN-GAT-001')->first();

            if ($paint && $tile) {
                $net1 = round((4 * (float) $paint->selling_price) + (25 * (float) $tile->selling_price), 2);
                $vat1 = round($net1 * 0.15, 2);
                $inv1 = SalesInvoice::create([
                    'invoice_number' => 'INV-2026-0001',
                    'customer_name' => 'Walk-in Homeowner (Al-Rawdah)',
                    'customer_vat_number' => null,
                    'invoice_type' => 'simplified_b2c',
                    'subtotal' => $net1,
                    'vat_amount' => $vat1,
                    'total_amount' => round($net1 + $vat1, 2),
                    'zatca_status' => 'pending_integration',
                    'tax_category' => 'S',
                    'created_by' => $salesUser->id,
                ]);
                $inv1->items()->createMany([
                    [
                        'product_id' => $paint->id,
                        'quantity' => 4,
                        'unit_price' => $paint->selling_price,
                        'vat_amount' => round(4 * (float) $paint->selling_price * 0.15, 2),
                        'line_total' => round(4 * (float) $paint->selling_price * 1.15, 2),
                    ],
                    [
                        'product_id' => $tile->id,
                        'quantity' => 25,
                        'unit_price' => $tile->selling_price,
                        'vat_amount' => round(25 * (float) $tile->selling_price * 0.15, 2),
                        'line_total' => round(25 * (float) $tile->selling_price * 1.15, 2),
                    ],
                ]);
                $inv1->update($zatca->verifyInvoice($inv1));
            }

            if ($gate) {
                $net2 = round(1 * (float) $gate->selling_price, 2);
                $vat2 = round($net2 * 0.15, 2);
                $inv2 = SalesInvoice::create([
                    'invoice_number' => 'INV-2026-0002',
                    'customer_name' => 'Al-Hijaz Urban Contracting LLC',
                    'customer_vat_number' => '310987654300003',
                    'invoice_type' => 'standard_b2b',
                    'subtotal' => $net2,
                    'vat_amount' => $vat2,
                    'total_amount' => round($net2 + $vat2, 2),
                    'zatca_status' => 'pending_integration',
                    'tax_category' => 'S',
                    'created_by' => $salesUser->id,
                ]);
                $inv2->items()->create([
                    'product_id' => $gate->id,
                    'quantity' => 1,
                    'unit_price' => $gate->selling_price,
                    'vat_amount' => $vat2,
                    'line_total' => round($net2 + $vat2, 2),
                ]);
                $inv2->update($zatca->verifyInvoice($inv2));
            }
        }
    }
}
