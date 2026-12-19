<script setup>
import { computed, onMounted, ref } from 'vue'
import { Package, Plus, Pencil, Search, CheckCircle2 } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { useProductStore } from '@/stores/products'
import ProductFormModal from '@/components/erp/ProductFormModal.vue'

const localeStore = useLocaleStore()
const productStore = useProductStore()

const searchTerm = ref('')
const categoryFilter = ref('all')
const typeFilter = ref('all')

const modalOpen = ref(false)
const editingProduct = ref(null)
const bannerMessage = ref('')

onMounted(() => {
  productStore.fetchProducts()
})

const filteredProducts = computed(() => {
  const q = searchTerm.value.trim().toLowerCase()
  return productStore.products.filter((p) => {
    if (categoryFilter.value !== 'all' && p.category !== categoryFilter.value) return false
    if (typeFilter.value !== 'all' && p.item_type !== typeFilter.value) return false
    if (!q) return true
    return (
      p.sku.toLowerCase().includes(q) ||
      (p.barcode || '').toLowerCase().includes(q) ||
      p.name_en.toLowerCase().includes(q) ||
      p.name_ar.toLowerCase().includes(q) ||
      (p.brand || '').toLowerCase().includes(q)
    )
  })
})

function openCreate() {
  editingProduct.value = null
  modalOpen.value = true
}

function openEdit(item) {
  editingProduct.value = item
  modalOpen.value = true
}

function onSaved(msg) {
  bannerMessage.value = msg || 'Inventory item saved.'
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full bg-sky-100 px-3 py-1 text-xs font-bold text-sky-800">
          <Package class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'دليل الأصناف والمواد الرئيسي' : 'Admin Office • Master Item Catalog' }}</span>
        </div>
        <h1 class="mt-2 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'إدارة أصناف المخزون' : 'Manage Inventory Items' }}
        </h1>
      </div>

      <button
        type="button"
        @click="openCreate"
        class="inline-flex items-center gap-2 rounded-xl bg-[#C28E3B] px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#A5752A]"
      >
        <Plus class="h-4 w-4" />
        <span>{{ localeStore.isRtl ? 'إضافة صنف جديد' : 'New Inventory Item' }}</span>
      </button>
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

    <!-- Filters -->
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 lg:flex-row lg:items-center lg:justify-between">
      <div class="relative w-full lg:max-w-sm">
        <Search class="pointer-events-none absolute top-1/2 start-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input
          v-model="searchTerm"
          type="search"
          placeholder="Search SKU, barcode, name, or brand..."
          class="w-full rounded-xl border border-slate-300 bg-[#F8F6F2] py-2 ps-10 pe-3.5 text-sm focus:border-[#C28E3B] focus:bg-white focus:outline-none"
        />
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <select v-model="categoryFilter" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
          <option value="all">All Categories</option>
          <option v-for="cat in productStore.categories" :key="cat" :value="cat">{{ cat }}</option>
        </select>

        <select v-model="typeFilter" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
          <option value="all">All Types</option>
          <option value="raw_material">raw_material</option>
          <option value="consumable">consumable</option>
          <option value="trading_item">trading_item</option>
          <option value="finished_good">finished_good</option>
        </select>
      </div>
    </div>

    <!-- Items Table -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
      <div v-if="productStore.loading" class="p-8 text-center text-sm text-slate-500">Loading inventory items...</div>
      <div v-else-if="!filteredProducts.length" class="p-10 text-center text-sm text-slate-500">
        No inventory items match your filters.
      </div>
      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
          <thead class="bg-[#F8F6F2] uppercase text-slate-500">
            <tr>
              <th class="px-4 py-3 text-start font-semibold">SKU & Item</th>
              <th class="px-4 py-3 text-start font-semibold">Type & Sections</th>
              <th class="px-4 py-3 text-end font-semibold">Cost (SAR)</th>
              <th class="px-4 py-3 text-end font-semibold">Sell (SAR)</th>
              <th class="px-4 py-3 text-end font-semibold">Total Stock</th>
              <th class="px-4 py-3 text-end font-semibold">Reorder</th>
              <th class="px-4 py-3 text-end font-semibold">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="item in filteredProducts" :key="item.id" class="hover:bg-slate-50/70">
              <td class="px-4 py-3.5">
                <div class="font-semibold text-slate-900">{{ localeStore.pick(item, 'name') }}</div>
                <div class="font-mono text-[11px] text-slate-500">
                  {{ item.sku }} • {{ item.category }} <span v-if="item.brand">• {{ item.brand }}</span>
                </div>
              </td>
              <td class="px-4 py-3.5">
                <div class="font-mono text-[11px] font-semibold text-slate-700">{{ item.item_type }}</div>
                <div class="mt-1 flex flex-wrap gap-1">
                  <span
                    v-for="sec in item.allowed_sections"
                    :key="sec"
                    class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-600"
                  >
                    {{ sec }}
                  </span>
                </div>
              </td>
              <td class="px-4 py-3.5 text-end font-semibold text-slate-800">
                {{ localeStore.formatSar(item.purchase_price) }}
              </td>
              <td class="px-4 py-3.5 text-end">
                <span v-if="item.is_sellable && item.selling_price !== null" class="font-bold text-emerald-700">
                  {{ localeStore.formatSar(item.selling_price) }}
                </span>
                <span v-else class="text-slate-400">—</span>
              </td>
              <td class="px-4 py-3.5 text-end">
                <div class="font-display text-sm font-bold text-slate-900">
                  {{ item.total_stock }} <span class="text-[11px] font-normal text-slate-500">{{ item.unit }}</span>
                </div>
              </td>
              <td class="px-4 py-3.5 text-end font-mono text-slate-600">{{ item.reorder_level }}</td>
              <td class="px-4 py-3.5 text-end">
                <button
                  type="button"
                  @click="openEdit(item)"
                  class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-[#C28E3B] hover:bg-[#C28E3B] hover:text-white"
                >
                  <Pencil class="h-3.5 w-3.5" />
                  <span>{{ localeStore.isRtl ? 'تعديل' : 'Edit' }}</span>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ProductFormModal
      :open="modalOpen"
      :product="editingProduct"
      @close="modalOpen = false"
      @saved="onSaved"
    />
  </div>
</template>
