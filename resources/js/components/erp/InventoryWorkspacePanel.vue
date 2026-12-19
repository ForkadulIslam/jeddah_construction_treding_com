<script setup>
import { computed, onMounted, ref } from 'vue'
import {
  Boxes,
  AlertTriangle,
  Search,
  ArrowDownRight,
  Repeat,
  SlidersHorizontal,
  CheckCircle2,
  History,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'
import { useInventoryStore } from '@/stores/inventory'
import ConsumeMaterialModal from '@/components/erp/ConsumeMaterialModal.vue'
import WorkshopTransferModal from '@/components/erp/WorkshopTransferModal.vue'
import AdjustInventoryModal from '@/components/erp/AdjustInventoryModal.vue'

const authStore = useAuthStore()
const localeStore = useLocaleStore()
const invStore = useInventoryStore()

const searchTerm = ref('')
const warehouseFilter = ref('all')
const lowStockOnly = ref(false)
const activeTab = ref('stock')

const consumeModalOpen = ref(false)
const preselectedProductId = ref(null)
const transferModalOpen = ref(false)
const adjustModalOpen = ref(false)
const bannerMessage = ref('')

onMounted(async () => {
  await Promise.all([invStore.fetchInventory(), invStore.fetchMovements()])
})

const canConsume = computed(() => ['construction', 'workshop'].includes(authStore.section))
const canTransfer = computed(() => authStore.section === 'workshop')
const canAdjust = computed(() => authStore.section === 'admin_office')

const warehouseTabs = [
  { key: 'all', label_en: 'All Warehouses', label_ar: 'كل المستودعات' },
  { key: 'construction_site', label_en: 'Construction Site', label_ar: 'مواقع البناء' },
  { key: 'workshop', label_en: 'Workshop', label_ar: 'الورشة' },
  { key: 'sales_store', label_en: 'Sales Store', label_ar: 'معرض المبيعات' },
  { key: 'main_warehouse', label_en: 'Main Warehouse', label_ar: 'المستودع الرئيسي' },
]

const filteredItems = computed(() => {
  const q = searchTerm.value.trim().toLowerCase()
  return invStore.items.filter((row) => {
    if (canAdjust.value && warehouseFilter.value !== 'all' && row.section !== warehouseFilter.value) {
      return false
    }
    if (lowStockOnly.value && !row.is_low_stock) {
      return false
    }
    if (!q) return true
    return (
      row.product.sku.toLowerCase().includes(q) ||
      row.product.name_en.toLowerCase().includes(q) ||
      row.product.name_ar.toLowerCase().includes(q) ||
      row.product.category.toLowerCase().includes(q)
    )
  })
})

const filteredMovements = computed(() => {
  if (!canAdjust.value || warehouseFilter.value === 'all') return invStore.movements
  return invStore.movements.filter((m) => m.section === warehouseFilter.value)
})

function openConsumeFor(productId = null) {
  preselectedProductId.value = productId
  consumeModalOpen.value = true
}

function onCompleted(msg) {
  bannerMessage.value = msg || 'Inventory updated.'
}

function movementBadge(type) {
  if (type === 'in') return 'bg-emerald-50 text-emerald-700 ring-emerald-200'
  if (type === 'out') return 'bg-amber-50 text-amber-800 ring-amber-200'
  return 'bg-sky-50 text-sky-800 ring-sky-200'
}
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="text-xs font-bold uppercase tracking-wider text-[#A5752A]">
          {{
            canAdjust
              ? localeStore.isRtl ? 'رقابة المخزون لكافة الأقسام' : 'Multi-Warehouse Inventory Control'
              : localeStore.isRtl ? `مستودع (${invStore.warehouse})` : `Warehouse: ${invStore.warehouse}`
          }}
        </div>
        <h1 class="mt-1 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'المخزون وحركة المواد' : 'Inventory & Consumption' }}
        </h1>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <button
          v-if="canConsume"
          type="button"
          @click="openConsumeFor(null)"
          class="inline-flex items-center gap-2 rounded-xl bg-[#C28E3B] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#A5752A]"
        >
          <ArrowDownRight class="h-4 w-4" />
          <span>{{ localeStore.isRtl ? 'تسجيل صرف مواد' : 'Log Material Consumed' }}</span>
        </button>

        <button
          v-if="canTransfer"
          type="button"
          @click="transferModalOpen = true"
          class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700"
        >
          <Repeat class="h-4 w-4" />
          <span>{{ localeStore.isRtl ? 'تحويل منتج جاهز للمبيعات' : 'Convert & Transfer to Sales' }}</span>
        </button>

        <button
          v-if="canAdjust"
          type="button"
          @click="adjustModalOpen = true"
          class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#C28E3B]"
        >
          <SlidersHorizontal class="h-4 w-4" />
          <span>{{ localeStore.isRtl ? 'تعديل مخزون' : 'Adjust Stock' }}</span>
        </button>
      </div>
    </div>

    <div
      v-if="bannerMessage"
      class="flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200"
    >
      <div class="flex items-center gap-2">
        <CheckCircle2 class="h-4 w-4" />
        <span>{{ bannerMessage }}</span>
      </div>
      <button type="button" @click="bannerMessage = ''" class="text-emerald-700 hover:underline">Dismiss</button>
    </div>

    <!-- KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'إجمالي الأصناف' : 'Tracked Stock Lines' }}</div>
        <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ invStore.summary.total_skus }}</div>
      </div>
      <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'إجمالي الوحدات' : 'Total Units on Hand' }}</div>
        <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ Number(invStore.summary.total_units).toLocaleString() }}</div>
      </div>
      <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'قيمة المخزون (ر.س)' : 'Stock Valuation (Cost)' }}</div>
        <div class="mt-2 font-display text-2xl font-bold text-[#A5752A]">
          {{ localeStore.formatSar(invStore.summary.total_valuation_sar) }} <span class="text-xs font-semibold text-slate-500">SAR</span>
        </div>
      </div>
      <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
          <span>{{ localeStore.isRtl ? 'تنبيهات إعادة الطلب' : 'Low Stock Alerts' }}</span>
          <AlertTriangle class="h-4 w-4 text-red-500" />
        </div>
        <div class="mt-2 font-display text-3xl font-bold" :class="invStore.summary.low_stock_count > 0 ? 'text-red-600' : 'text-emerald-700'">
          {{ invStore.summary.low_stock_count }}
        </div>
      </div>
    </div>

    <!-- Filter & View Switcher -->
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="activeTab = 'stock'"
            class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold transition"
            :class="activeTab === 'stock' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
          >
            <Boxes class="h-3.5 w-3.5" />
            <span>{{ localeStore.isRtl ? 'أرصدة المخزون' : 'Stock Levels' }}</span>
          </button>
          <button
            type="button"
            @click="activeTab = 'movements'"
            class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold transition"
            :class="activeTab === 'movements' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
          >
            <History class="h-3.5 w-3.5" />
            <span>{{ localeStore.isRtl ? 'سجل الحركات' : 'Stock Movements Log' }}</span>
          </button>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <label v-if="activeTab === 'stock'" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
            <input v-model="lowStockOnly" type="checkbox" class="rounded border-slate-300 text-[#C28E3B] focus:ring-[#C28E3B]" />
            <span>{{ localeStore.isRtl ? 'عرض المنخفض فقط' : 'Low Stock Only' }}</span>
          </label>

          <div v-if="activeTab === 'stock'" class="relative">
            <Search class="pointer-events-none absolute top-1/2 start-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
            <input
              v-model="searchTerm"
              type="search"
              placeholder="Search SKU or item..."
              class="rounded-xl border border-slate-300 bg-[#F8F6F2] py-1.5 ps-8 pe-3 text-xs focus:border-[#C28E3B] focus:bg-white focus:outline-none"
            />
          </div>
        </div>
      </div>

      <!-- Admin Warehouse Filter -->
      <div v-if="canAdjust" class="flex flex-wrap gap-1.5 border-t border-slate-100 pt-3">
        <button
          v-for="tab in warehouseTabs"
          :key="tab.key"
          type="button"
          @click="warehouseFilter = tab.key"
          class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
          :class="
            warehouseFilter === tab.key
              ? 'border-[#C28E3B] bg-[#C28E3B]/15 text-[#A5752A]'
              : 'border-slate-200 text-slate-600 hover:border-slate-300'
          "
        >
          {{ localeStore.pick(tab, 'label') }}
        </button>
      </div>
    </div>

    <!-- Stock Table -->
    <div v-if="activeTab === 'stock'" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
      <div v-if="invStore.loading" class="p-8 text-center text-sm text-slate-500">Loading inventory...</div>
      <div v-else-if="!filteredItems.length" class="p-10 text-center text-sm text-slate-500">
        No inventory records match the current filter.
      </div>
      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-[#F8F6F2] text-xs uppercase text-slate-500">
            <tr>
              <th class="px-4 py-3 text-start font-semibold">SKU & Item</th>
              <th v-if="canAdjust" class="px-4 py-3 text-start font-semibold">Warehouse</th>
              <th class="px-4 py-3 text-end font-semibold">On Hand</th>
              <th class="px-4 py-3 text-end font-semibold">Reorder Level</th>
              <th class="px-4 py-3 text-end font-semibold">Value (SAR)</th>
              <th class="px-4 py-3 text-start font-semibold">Alert</th>
              <th v-if="canConsume" class="px-4 py-3 text-end font-semibold">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="row in filteredItems"
              :key="row.id"
              class="hover:bg-slate-50/70"
              :class="row.is_low_stock ? 'bg-red-50/35' : ''"
            >
              <td class="px-4 py-3.5">
                <div class="font-semibold text-slate-900">{{ localeStore.pick(row.product, 'name') }}</div>
                <div class="font-mono text-[11px] text-slate-500">
                  {{ row.product.sku }} • {{ row.product.category }}
                </div>
              </td>
              <td v-if="canAdjust" class="px-4 py-3.5">
                <span class="rounded-md bg-slate-100 px-2 py-1 font-mono text-[11px] font-bold text-slate-700">
                  {{ row.section }}
                </span>
              </td>
              <td class="px-4 py-3.5 text-end font-display text-base font-bold text-slate-900">
                {{ row.quantity }} <span class="text-xs font-normal text-slate-500">{{ row.product.unit }}</span>
              </td>
              <td class="px-4 py-3.5 text-end text-xs text-slate-600">
                {{ row.reorder_level }} {{ row.product.unit }}
              </td>
              <td class="px-4 py-3.5 text-end font-semibold text-slate-800">
                {{ localeStore.formatSar(row.valuation_sar) }}
              </td>
              <td class="px-4 py-3.5">
                <span
                  v-if="row.is_low_stock"
                  class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-0.5 text-[11px] font-bold text-red-700"
                >
                  <AlertTriangle class="h-3 w-3" />
                  <span>{{ localeStore.isRtl ? 'منخفض' : 'Low Stock' }}</span>
                </span>
                <span
                  v-else
                  class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700"
                >
                  {{ localeStore.isRtl ? 'مستقر' : 'Healthy' }}
                </span>
              </td>
              <td v-if="canConsume" class="px-4 py-3.5 text-end">
                <button
                  type="button"
                  :disabled="row.quantity <= 0"
                  @click="openConsumeFor(row.product_id)"
                  class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-800 transition hover:border-[#C28E3B] hover:bg-[#C28E3B] hover:text-white disabled:opacity-40"
                >
                  {{ localeStore.isRtl ? 'صرف' : 'Issue' }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Stock Movements Log -->
    <div v-else class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
      <div v-if="invStore.loadingMovements" class="p-8 text-center text-sm text-slate-500">Loading stock movements...</div>
      <div v-else-if="!filteredMovements.length" class="p-10 text-center text-sm text-slate-500">
        No stock movements logged yet.
      </div>
      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
          <thead class="bg-[#F8F6F2] uppercase text-slate-500">
            <tr>
              <th class="px-4 py-3 text-start font-semibold">Date / Time</th>
              <th class="px-4 py-3 text-start font-semibold">Item</th>
              <th v-if="canAdjust" class="px-4 py-3 text-start font-semibold">Warehouse</th>
              <th class="px-4 py-3 text-start font-semibold">Type</th>
              <th class="px-4 py-3 text-end font-semibold">Qty</th>
              <th class="px-4 py-3 text-start font-semibold">Reference & Notes</th>
              <th class="px-4 py-3 text-start font-semibold">User</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="mov in filteredMovements" :key="mov.id">
              <td class="px-4 py-3 font-mono text-slate-500">
                {{ new Date(mov.created_at).toLocaleString() }}
              </td>
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900">{{ localeStore.pick(mov.product, 'name') }}</div>
                <div class="font-mono text-[11px] text-slate-500">{{ mov.product?.sku }}</div>
              </td>
              <td v-if="canAdjust" class="px-4 py-3 font-mono font-semibold text-slate-700">{{ mov.section }}</td>
              <td class="px-4 py-3">
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase ring-1" :class="movementBadge(mov.type)">
                  {{ mov.type }}
                </span>
              </td>
              <td class="px-4 py-3 text-end font-bold text-slate-900">
                {{ Number(mov.quantity) }} {{ mov.product?.unit }}
              </td>
              <td class="px-4 py-3 text-slate-700">
                <span class="font-mono text-[11px] text-slate-500">[{{ mov.reference_type }}]</span>
                {{ mov.notes }}
              </td>
              <td class="px-4 py-3 text-slate-600">{{ mov.creator?.name || 'System' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ConsumeMaterialModal
      :open="consumeModalOpen"
      :preselected-product-id="preselectedProductId"
      @close="consumeModalOpen = false"
      @completed="onCompleted"
    />
    <WorkshopTransferModal
      :open="transferModalOpen"
      @close="transferModalOpen = false"
      @completed="onCompleted"
    />
    <AdjustInventoryModal
      :open="adjustModalOpen"
      @close="adjustModalOpen = false"
      @completed="onCompleted"
    />
  </div>
</template>
