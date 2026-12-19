<script setup>
import { computed, onMounted, ref } from 'vue'
import { Plus, Eye, CheckCircle2, Building2 } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'
import { usePurchaseOrderStore } from '@/stores/purchaseOrders'
import PoStatusBadge from '@/components/erp/PoStatusBadge.vue'
import CreatePurchaseOrderModal from '@/components/erp/CreatePurchaseOrderModal.vue'
import PurchaseOrderDetailModal from '@/components/erp/PurchaseOrderDetailModal.vue'

const authStore = useAuthStore()
const localeStore = useLocaleStore()
const poStore = usePurchaseOrderStore()

const statusFilter = ref('all')
const createOpen = ref(false)
const selectedOrder = ref(null)
const bannerMessage = ref('')

onMounted(() => {
  poStore.fetchOrders()
})

const filteredOrders = computed(() => {
  if (statusFilter.value === 'all') return poStore.orders
  return poStore.orders.filter((po) => po.status === statusFilter.value)
})

const tabs = [
  { key: 'all', label_en: 'All', label_ar: 'الكل' },
  { key: 'pending_approval', label_en: 'Pending', label_ar: 'معلق' },
  { key: 'approved', label_en: 'Approved', label_ar: 'معتمد' },
  { key: 'received', label_en: 'Received', label_ar: 'مستلم' },
  { key: 'cancelled', label_en: 'Cancelled', label_ar: 'ملغي' },
]

function onCreated(res) {
  bannerMessage.value = res.message || 'Purchase Order created.'
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="text-xs font-bold uppercase tracking-wider text-[#A5752A]">
          {{ localeStore.isRtl ? `أوامر شراء قسم (${authStore.section})` : `${authStore.section} Purchase Orders` }}
        </div>
        <h1 class="mt-1 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'إدارة طلبات الشراء' : 'Section Purchase Orders' }}
        </h1>
      </div>

      <button
        type="button"
        @click="createOpen = true"
        class="inline-flex items-center gap-2 rounded-xl bg-[#C28E3B] px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#A5752A]"
      >
        <Plus class="h-4 w-4" />
        <span>{{ localeStore.isRtl ? 'أمر شراء جديد' : 'New Purchase Order' }}</span>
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

    <!-- Filter Tabs -->
    <div class="flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-3">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        type="button"
        @click="statusFilter = tab.key"
        class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition"
        :class="
          statusFilter === tab.key
            ? 'bg-slate-900 text-white'
            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
        "
      >
        <span>{{ localeStore.pick(tab, 'label') }}</span>
        <span class="rounded-full bg-white/20 px-1.5 py-0.5 text-[10px]">
          {{ poStore.counts[tab.key] ?? 0 }}
        </span>
      </button>
    </div>

    <!-- Table -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
      <div v-if="poStore.loading" class="p-8 text-center text-sm text-slate-500">
        Loading purchase orders...
      </div>
      <div v-else-if="!filteredOrders.length" class="p-10 text-center text-sm text-slate-500">
        {{ localeStore.isRtl ? 'لا توجد أوامر شراء في هذه الحالة.' : 'No purchase orders found for this filter.' }}
      </div>
      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-[#F8F6F2] text-xs uppercase text-slate-500">
            <tr>
              <th class="px-4 py-3 text-start font-semibold">PO #</th>
              <th class="px-4 py-3 text-start font-semibold">Supplier</th>
              <th class="px-4 py-3 text-start font-semibold">Project / Reference</th>
              <th class="px-4 py-3 text-end font-semibold">Items</th>
              <th class="px-4 py-3 text-end font-semibold">Total (SAR)</th>
              <th class="px-4 py-3 text-start font-semibold">Status</th>
              <th class="px-4 py-3 text-end font-semibold">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="po in filteredOrders" :key="po.id" class="hover:bg-slate-50/80">
              <td class="px-4 py-3.5 font-mono text-xs font-bold text-slate-900">{{ po.po_number }}</td>
              <td class="px-4 py-3.5 font-medium text-slate-800">{{ po.supplier_name }}</td>
              <td class="px-4 py-3.5 text-xs text-slate-600">
                <span v-if="po.project" class="inline-flex items-center gap-1 font-medium text-slate-800">
                  <Building2 class="h-3.5 w-3.5 text-[#C28E3B]" />
                  {{ localeStore.pick(po.project, 'name') }}
                </span>
                <span v-else>{{ po.job_reference || '—' }}</span>
              </td>
              <td class="px-4 py-3.5 text-end text-xs text-slate-600">{{ po.items?.length || 0 }}</td>
              <td class="px-4 py-3.5 text-end font-bold text-slate-900">{{ localeStore.formatSar(po.total_amount) }}</td>
              <td class="px-4 py-3.5">
                <PoStatusBadge :status="po.status" />
              </td>
              <td class="px-4 py-3.5 text-end">
                <button
                  type="button"
                  @click="selectedOrder = po"
                  class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                >
                  <Eye class="h-3.5 w-3.5" />
                  <span>{{ localeStore.isRtl ? 'عرض' : 'View' }}</span>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <CreatePurchaseOrderModal :open="createOpen" @close="createOpen = false" @created="onCreated" />
    <PurchaseOrderDetailModal :order="selectedOrder" @close="selectedOrder = null" />
  </div>
</template>
