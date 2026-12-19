<script setup>
import { computed, onMounted, ref } from 'vue'
import { Receipt, Eye, Plus, ShieldCheck, RefreshCw } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'
import { useSalesStore } from '@/stores/sales'
import InvoicePreviewModal from '@/components/erp/InvoicePreviewModal.vue'

const authStore = useAuthStore()
const localeStore = useLocaleStore()
const salesStore = useSalesStore()

const typeFilter = ref('all')
const activeInvoice = ref(null)
const reverifyingId = ref(null)

onMounted(() => {
  salesStore.fetchInvoices()
})

const filteredInvoices = computed(() => {
  if (typeFilter.value === 'all') return salesStore.invoices
  return salesStore.invoices.filter((inv) => inv.invoice_type === typeFilter.value)
})

async function handleReverify(inv) {
  reverifyingId.value = inv.id
  try {
    const res = await salesStore.reverifyZatca(inv.id)
    if (activeInvoice.value?.id === inv.id) {
      activeInvoice.value = res.data
    }
  } finally {
    reverifyingId.value = null
  }
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
          <Receipt class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'الفواتير الضريبية • 15% VAT + ZATCA' : 'Tax Invoices • 15% VAT & ZATCA Metadata' }}</span>
        </div>
        <h1 class="mt-2 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'سجل فواتير المبيعات' : 'Sales Invoices Register' }}
        </h1>
      </div>

      <RouterLink
        v-if="authStore.section === 'sales'"
        to="/erp/sales/pos"
        class="inline-flex items-center gap-2 rounded-xl bg-[#C28E3B] px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#A5752A]"
      >
        <Plus class="h-4 w-4" />
        <span>{{ localeStore.isRtl ? 'فاتورة جديدة (POS)' : 'New POS Invoice' }}</span>
      </RouterLink>
    </div>

    <!-- Summary Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Total Invoices</div>
        <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ salesStore.summary.total_invoices }}</div>
      </div>
      <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Net Sales (Excl. VAT)</div>
        <div class="mt-2 font-display text-2xl font-bold text-slate-900">
          {{ localeStore.formatSar(salesStore.summary.total_subtotal) }} <span class="text-xs text-slate-500">SAR</span>
        </div>
      </div>
      <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Collected VAT (15%)</div>
        <div class="mt-2 font-display text-2xl font-bold text-emerald-700">
          {{ localeStore.formatSar(salesStore.summary.total_vat) }} <span class="text-xs text-slate-500">SAR</span>
        </div>
      </div>
      <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Gross Revenue (Incl. VAT)</div>
        <div class="mt-2 font-display text-2xl font-bold text-[#A5752A]">
          {{ localeStore.formatSar(salesStore.summary.total_revenue) }} <span class="text-xs text-slate-500">SAR</span>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-3">
      <button
        type="button"
        @click="typeFilter = 'all'"
        class="rounded-xl px-3.5 py-2 text-xs font-bold transition"
        :class="typeFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
      >
        All Invoices
      </button>
      <button
        type="button"
        @click="typeFilter = 'simplified_b2c'"
        class="rounded-xl px-3.5 py-2 text-xs font-bold transition"
        :class="typeFilter === 'simplified_b2c' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
      >
        Simplified B2C
      </button>
      <button
        type="button"
        @click="typeFilter = 'standard_b2b'"
        class="rounded-xl px-3.5 py-2 text-xs font-bold transition"
        :class="typeFilter === 'standard_b2b' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
      >
        Standard B2B
      </button>
    </div>

    <!-- Invoices Table -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
      <div v-if="salesStore.loadingInvoices" class="p-8 text-center text-sm text-slate-500">Loading invoices...</div>
      <div v-else-if="!filteredInvoices.length" class="p-10 text-center text-sm text-slate-500">
        No invoices found.
      </div>
      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-[#F8F6F2] text-xs uppercase text-slate-500">
            <tr>
              <th class="px-4 py-3 text-start font-semibold">Invoice #</th>
              <th class="px-4 py-3 text-start font-semibold">Type</th>
              <th class="px-4 py-3 text-start font-semibold">Customer</th>
              <th class="px-4 py-3 text-end font-semibold">Subtotal</th>
              <th class="px-4 py-3 text-end font-semibold">15% VAT</th>
              <th class="px-4 py-3 text-end font-semibold">Total (SAR)</th>
              <th class="px-4 py-3 text-start font-semibold">ZATCA Status</th>
              <th class="px-4 py-3 text-end font-semibold">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="inv in filteredInvoices" :key="inv.id" class="hover:bg-slate-50/70">
              <td class="px-4 py-3.5 font-mono text-xs font-bold text-slate-900">{{ inv.invoice_number }}</td>
              <td class="px-4 py-3.5">
                <span
                  class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                  :class="
                    inv.invoice_type === 'standard_b2b'
                      ? 'bg-sky-50 text-sky-800'
                      : 'bg-slate-100 text-slate-700'
                  "
                >
                  {{ inv.invoice_type === 'standard_b2b' ? 'B2B' : 'B2C' }}
                </span>
              </td>
              <td class="px-4 py-3.5">
                <div class="font-semibold text-slate-900">{{ inv.customer_name }}</div>
                <div v-if="inv.customer_vat_number" class="font-mono text-[11px] text-slate-500">
                  VAT: {{ inv.customer_vat_number }}
                </div>
              </td>
              <td class="px-4 py-3.5 text-end text-xs text-slate-600">{{ localeStore.formatSar(inv.subtotal) }}</td>
              <td class="px-4 py-3.5 text-end text-xs text-emerald-700 font-semibold">{{ localeStore.formatSar(inv.vat_amount) }}</td>
              <td class="px-4 py-3.5 text-end font-bold text-slate-900">{{ localeStore.formatSar(inv.total_amount) }}</td>
              <td class="px-4 py-3.5">
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 font-mono text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">
                  <ShieldCheck class="h-3 w-3" />
                  <span>{{ inv.zatca_status }}</span>
                </span>
              </td>
              <td class="px-4 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    @click="handleReverify(inv)"
                    :disabled="reverifyingId === inv.id"
                    title="Re-run ZATCA Processor"
                    class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-100"
                  >
                    <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': reverifyingId === inv.id }" />
                  </button>
                  <button
                    type="button"
                    @click="activeInvoice = inv"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                  >
                    <Eye class="h-3.5 w-3.5" />
                    <span>Preview</span>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <InvoicePreviewModal :invoice="activeInvoice" @close="activeInvoice = null" />
  </div>
</template>
