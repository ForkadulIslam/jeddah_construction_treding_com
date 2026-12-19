<script setup>
import { computed, onMounted, ref } from 'vue'
import { ClipboardCheck, CheckCircle2, Eye, PackageCheck, Building2 } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { usePurchaseOrderStore } from '@/stores/purchaseOrders'
import PoStatusBadge from '@/components/erp/PoStatusBadge.vue'
import PurchaseOrderDetailModal from '@/components/erp/PurchaseOrderDetailModal.vue'

const localeStore = useLocaleStore()
const poStore = usePurchaseOrderStore()

const sectionFilter = ref('all')
const statusFilter = ref('all')
const selectedOrder = ref(null)
const bannerMessage = ref('')

onMounted(() => {
  poStore.fetchOrders()
})

const filteredOrders = computed(() => {
  return poStore.orders.filter((po) => {
    const matchSection = sectionFilter.value === 'all' || po.section === sectionFilter.value
    const matchStatus = statusFilter.value === 'all' || po.status === statusFilter.value
    return matchSection && matchStatus
  })
})

const statusTabs = [
  { key: 'all', label_en: 'All POs', label_ar: 'الكل' },
  { key: 'pending_approval', label_en: 'Pending Review', label_ar: 'بانتظار الاعتماد' },
  { key: 'approved', label_en: 'Approved (GRN Ready)', label_ar: 'معتمد (للاستلام)' },
  { key: 'received', label_en: 'Received', label_ar: 'مستلم' },
  { key: 'cancelled', label_en: 'Cancelled', label_ar: 'ملغي' },
]

const sectionOptions = [
  { key: 'all', label_en: 'All Sections', label_ar: 'كل الأقسام' },
  { key: 'construction', label_en: 'Construction', label_ar: 'المقاولات' },
  { key: 'workshop', label_en: 'Workshop', label_ar: 'الورشة' },
  { key: 'sales', label_en: 'Sales', label_ar: 'المبيعات' },
]

function onUpdated(msg) {
  bannerMessage.value = msg || 'Purchase Order updated.'
}

async function quickReceive(po) {
  const res = await poStore.receiveOrder(po.id)
  bannerMessage.value = res.message
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full bg-sky-100 px-3 py-1 text-xs font-bold text-sky-800">
          <ClipboardCheck class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'الموافقة المركزية واستلام البضائع (GRN)' : 'Admin Office • PO Approval & GRN Queue' }}</span>
        </div>
        <h1 class="mt-2 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'مراجعة واعتماد أوامر الشراء' : 'Purchase Order Review Queue' }}
        </h1>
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

    <!-- Filters -->
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex flex-wrap gap-2">
        <button
          v-for="tab in statusTabs"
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

      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="sec in sectionOptions"
          :key="sec.key"
          type="button"
          @click="sectionFilter = sec.key"
          class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
          :class="
            sectionFilter === sec.key
              ? 'border-[#C28E3B] bg-[#C28E3B]/15 text-[#A5752A]'
              : 'border-slate-200 text-slate-600 hover:border-slate-300'
          "
        >
          {{ localeStore.pick(sec, 'label') }}
        </button>
      </div>
    </div>

    <!-- Queue Table -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
      <div v-if="poStore.loading" class="p-8 text-center text-sm text-slate-500">
        Loading approval queue...
      </div>
      <div v-else-if="!filteredOrders.length" class="p-10 text-center text-sm text-slate-500">
        {{ localeStore.isRtl ? 'لا توجد أوامر شراء مطابقة للتصفية.' : 'No purchase orders match the selected filters.' }}
      </div>
      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-[#F8F6F2] text-xs uppercase text-slate-500">
            <tr>
              <th class="px-4 py-3 text-start font-semibold">PO #</th>
              <th class="px-4 py-3 text-start font-semibold">Section</th>
              <th class="px-4 py-3 text-start font-semibold">Supplier & Creator</th>
              <th class="px-4 py-3 text-start font-semibold">Project / Reference</th>
              <th class="px-4 py-3 text-end font-semibold">Total (SAR)</th>
              <th class="px-4 py-3 text-start font-semibold">Status</th>
              <th class="px-4 py-3 text-end font-semibold">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="po in filteredOrders" :key="po.id" class="hover:bg-slate-50/80">
              <td class="px-4 py-3.5 font-mono text-xs font-bold text-slate-900">{{ po.po_number }}</td>
              <td class="px-4 py-3.5">
                <span class="rounded-md bg-slate-100 px-2 py-1 font-mono text-[11px] font-bold uppercase text-slate-700">
                  {{ po.section }}
                </span>
              </td>
              <td class="px-4 py-3.5">
                <div class="font-semibold text-slate-900">{{ po.supplier_name }}</div>
                <div class="text-xs text-slate-500">{{ po.creator?.name }}</div>
              </td>
              <td class="px-4 py-3.5 text-xs text-slate-600">
                <span v-if="po.project" class="inline-flex items-center gap-1 font-medium text-slate-800">
                  <Building2 class="h-3.5 w-3.5 text-[#C28E3B]" />
                  {{ localeStore.pick(po.project, 'name') }}
                </span>
                <span v-else>{{ po.job_reference || '—' }}</span>
              </td>
              <td class="px-4 py-3.5 text-end font-bold text-slate-900">{{ localeStore.formatSar(po.total_amount) }}</td>
              <td class="px-4 py-3.5">
                <PoStatusBadge :status="po.status" />
              </td>
              <td class="px-4 py-3.5 text-end">
                <div class="inline-flex items-center gap-2">
                  <button
                    v-if="po.status === 'approved'"
                    type="button"
                    :disabled="poStore.submitting"
                    @click="quickReceive(po)"
                    class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:opacity-50"
                  >
                    <PackageCheck class="h-3.5 w-3.5" />
                    <span>GRN</span>
                  </button>
                  <button
                    type="button"
                    @click="selectedOrder = po"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                  >
                    <Eye class="h-3.5 w-3.5" />
                    <span>
                      {{
                        po.status === 'pending_approval'
                          ? localeStore.isRtl ? 'مراجعة' : 'Review'
                          : localeStore.isRtl ? 'عرض' : 'View'
                      }}
                    </span>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <PurchaseOrderDetailModal :order="selectedOrder" @close="selectedOrder = null" @updated="onUpdated" />
  </div>
</template>
