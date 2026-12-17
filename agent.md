# Project Specification: Al-Binaa Construction & Trading Management System (Prototype)

## 1. Project Story & Business Context
The client operates a **Complete Building Construction** company based in **Jeddah, Saudi Arabia**. Alongside contracting and building projects, the business runs an internal fabrication workshop and a small building-materials/finished-goods sales counter.

Currently, material requests, purchasing, inventory tracking, and sales are handled manually. The goal of this project is to build a **clean, intuitive digital prototype** (Web Portal + Public Company Website) to demonstrate how all operations connect under one system.

### Operational Structure (4 Core Sections)
The system is strictly divided into 4 operational levels/sections:
1. **Construction Section:** Site engineers/supervisors managing active building sites, requesting raw/structural materials, and logging site material usage.
2. **Workshop Section:** Fabrication staff (steel, aluminum, carpentry) requesting raw materials, manufacturing custom items (gates, windows, doors), and logging finished goods.
3. **Sales Section:** Retail/B2B counter selling trading materials (cement, tiles, paints) and workshop-finished products to walk-in or commercial customers, plus requesting stock replenishment.
4. **Admin Office Section:** Central management reviewing and approving/cancelling Purchase Orders (POs) from all 3 sections, overseeing multi-section inventory, and viewing operational/financial reports.

---

## 2. Tech Stack & Architecture
- **Frontend:** Vue.js 3 (Composition API), Vite, Vue Router, Pinia (State Management), Tailwind CSS, Axios.
- **Backend:** Laravel latest (RESTful API), JWT (Authentication), MySQL.
- **Localization & Regional Standards:**
  - Currency: **SAR** (Saudi Riyal)
  - Timezone: `Asia/Riyadh`
  - Standard VAT: **15%**
  - Bilingual Readiness: Database and JSON structures support `en` and `ar` fields (RTL support planned for UI).
- **Existing External Module (To Be Integrated Later):**
  - The project owner already has a **custom PHP Engine for ZATCA Phase 1 & Phase 2 invoice verification**.
  - **Agent Instruction:** Do **NOT** build ZATCA XML signing, QR generation, or Fatoora API logic from scratch. Instead, create a clean Laravel Service Interface (`App\Contracts\ZatcaProcessorInterface`) and store ZATCA-required metadata fields (`zatca_status`, `zatca_uuid`, `zatca_hash`, `zatca_qr_payload`, `tax_category`) on the `sales_invoices` table so the existing PHP engine can be plugged in seamlessly later.

---

## 3. Core Functional Requirements

### Module A: Public Company Website (Vue Frontend)
A modern, responsive landing site representing the Jeddah construction company:
- **Home:** Company overview, key stats, CTA.
- **Services:** Turnkey Building Construction, Renovation, Custom Workshop Fabrication.
- **Projects Showcase:** Grid of completed/ongoing residential & commercial projects in Jeddah.
- **Product Catalog:** Public view of sellable items from the Sales Section (`is_sellable: true`) with an "Inquiry / Request Quote" form.
- **Contact Page:** Jeddah location info, WhatsApp quick link, inquiry submission.

### Module B: Authentication & Role-Based Access (RBAC)
- Users belong to one of 4 roles/sections: `admin_office`, `construction`, `workshop`, `sales`.
- *Prototype Feature:* Include a quick **"Demo Role Switcher"** or pre-seeded demo login buttons on the login screen so the client can test all 4 perspectives effortlessly during the demo.

### Module C: Purchase Order (PO) & Approval Workflow (Core Feature)
1. **Create PO:** Users in `construction`, `workshop`, or `sales` can create a PO:
   - Auto-tagged with the creator's `section`.
   - Links to a `project_id` (if Construction), `job_order` (if Workshop), or `restock` (if Sales).
   - Line items selected from the Product catalog (filtered by `allowed_sections`).
   - Initial Status: `pending_approval`.
2. **Admin Review:** `admin_office` views a queue of all incoming POs across sections.
   - **Approve:** Changes status to `approved`, saves `admin_remarks`, `reviewed_by`, `reviewed_at`.
   - **Cancel / Reject:** Changes status to `cancelled`, **requires** `admin_remarks` explaining why.
3. **Receive Goods (GRN):** Once an `approved` PO arrives from the supplier, `admin_office` (or authorized storekeeper) marks it as `received`, which automatically increments `inventory` stock for that section and logs a `stock_movement`.

### Module D: Inventory & Consumption
- Stock is tracked **per section/warehouse** (`construction_site`, `workshop`, `sales_store`, `main_warehouse`).
- **Construction / Workshop:** Can log "Material Issued / Consumed" against a project or job, decrementing stock.
- **Workshop Transfer (Optional/Prototype Bonus):** Workshop can convert raw materials into a finished product and transfer stock to the `sales` section.
- **Low Stock Alerts:** Flag items where `current_qty <= reorder_level`.

### Module E: Sales & Invoicing (Sales Section)
- Simple POS / Invoice builder for `sales` users.
- Select sellable items (`is_sellable = true`), enter customer details (B2C Walk-in or B2B with VAT Number), apply **15% VAT**.
- Generating an invoice decrements `sales` inventory and creates an invoice record with `zatca_status = 'pending_integration'`.
- Triggers `ZatcaProcessorInterface` stub (mocked response in prototype, ready for real PHP engine).

### Module F: Admin Reports Dashboard
- **PO Analytics:** Counts & total SAR value of Pending vs. Approved vs. Cancelled POs grouped by section.
- **Inventory Valuation:** Current stock levels and total value per section, plus Low-Stock alerts.
- **Sales vs. Purchasing Summary:** Total PO spend vs. Total Sales revenue.
- **Project Material Cost:** Total approved PO spend grouped by Construction Project.

---

## 4. High-Level Database Schema (Laravel Migrations)
- `users` (`id`, `name`, `email`, `password`, `section` [enum: admin_office, construction, workshop, sales])
- `projects` (`id`, `name_en`, `name_ar`, `location`, `status`, `budget`)
- `products` (`id`, `sku`, `name_en`, `name_ar`, `category`, `item_type`, `unit`, `purchase_price`, `selling_price`, `tax_rate`, `tax_category`, `is_purchasable`, `is_sellable`, `allowed_sections` [json], `reorder_level`, `specifications` [json])
- `inventories` (`id`, `product_id`, `section`, `quantity`)
- `stock_movements` (`id`, `product_id`, `section`, `type` [in, out, adjustment], `quantity`, `reference_type`, `reference_id`, `created_by`)
- `purchase_orders` (`id`, `po_number`, `section`, `project_id` [nullable], `supplier_name`, `status` [pending_approval, approved, cancelled, received], `total_amount`, `notes`, `admin_remarks`, `created_by`, `reviewed_by`, `reviewed_at`)
- `purchase_order_items` (`id`, `purchase_order_id`, `product_id`, `quantity`, `unit_price`, `total_price`)
- `sales_invoices` (`id`, `invoice_number`, `customer_name`, `customer_vat_number` [nullable], `invoice_type` [simplified_b2c, standard_b2b], `subtotal`, `vat_amount`, `total_amount`, `zatca_status`, `zatca_uuid`, `zatca_hash`, `created_by`)
- `sales_invoice_items` (`id`, `sales_invoice_id`, `product_id`, `quantity`, `unit_price`, `vat_amount`, `line_total`)

---

## 5. Development Guidelines for AI Agents
1. **API Convention:** Prefix all API routes with `/api/v1/`. Return consistent JSON responses (`{ success: boolean, message: string, data: mixed }`).
2. **State Transitions:** Enforce strict status checks on POs (cannot approve an already cancelled PO; cannot mark a `pending_approval` PO as `received`).
3. **Validation:** Use Laravel FormRequest classes for all POST/PUT endpoints. Require `admin_remarks` when status is set to `cancelled`.
4. **Vue Structure:** Organize by feature/module (`src/views/admin/`, `src/views/construction/`, `src/views/workshop/`, `src/views/sales/`, `src/views/public/`). Use Pinia stores for auth, cart/invoice, and PO state.
5. **ZATCA Stubbing:** Keep `ZatcaService` decoupled using an interface. In the prototype, return a simulated `verified_mock` status so UI invoice previews work cleanly until the client's PHP ZATCA Phase 1 & 2 Engine is dropped in.