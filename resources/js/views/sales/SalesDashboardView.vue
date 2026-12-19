<script setup>
import { onMounted, ref } from 'vue'
import { Store, Receipt, PackageCheck } from 'lucide-vue-next'
import api from '@/services/api'
import { useLocaleStore } from '@/stores/locale'

const localeStore = useLocaleStore()
const loading = ref(true)
const dashboard = ref(null)
const rbacProbe = ref('')

onMounted(async () => {
  try {
    const [dashRes, pingRes] = await Promise.all([
      api.get('/portal/dashboard'),
      api.get('/portal/sales/ping'),
    ])
    dashboard.value = dashRes.data.data
    rbacProbe.value = pingRes.data.message
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
          <Store class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'معرض المبيعات ونقطة البيع' : 'Sales Section • Retail & B2B Counter' }}</span>
        </div>
        <h1 class="mt-2 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'لوحة عمليات قسم المبيعات' : 'Sales Counter & POS Workspace' }}
        </h1>
      </div>
      <div v-if="rbacProbe" class="rounded-xl bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
        JWT RBAC: {{ rbacProbe }}
      </div>
    </div>

    <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div v-for="n in 4" :key="n" class="h-28 animate-pulse rounded-2xl bg-slate-200"></div>
    </div>

    <template v-else-if="dashboard">
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'أصناف متاحة للبيع' : 'Sellable SKUs' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ dashboard.kpis.sellable_skus }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'إجمالي وحدات المعرض' : 'Store Units Ready' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-emerald-700">{{ dashboard.kpis.store_units_ready }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'الفواتير الصادرة' : 'Invoices Issued' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ dashboard.kpis.invoices_issued }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'إجمالي المبيعات (ر.س)' : 'Sales Revenue (Incl. VAT)' }}</div>
          <div class="mt-2 font-display text-2xl font-bold text-[#A5752A]">
            {{ localeStore.formatSar(dashboard.kpis.total_revenue_sar) }} <span class="text-xs font-semibold text-slate-500">SAR</span>
          </div>
        </div>
      </div>

      <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="flex items-center gap-2 font-display text-lg font-bold text-slate-900">
          <PackageCheck class="h-5 w-5 text-[#C28E3B]" />
          <span>{{ localeStore.isRtl ? 'مخزون معرض المبيعات' : 'Sales Store Inventory' }}</span>
        </h2>
        <div class="mt-4 divide-y divide-slate-100">
          <div v-for="inv in dashboard.store_inventory" :key="inv.id" class="flex items-center justify-between py-3 text-sm">
            <div>
              <div class="font-semibold text-slate-900">{{ localeStore.pick(inv.product, 'name') }}</div>
              <div class="font-mono text-xs text-slate-500">
                {{ inv.product?.sku }} • {{ inv.product?.selling_price ? `${inv.product.selling_price} SAR` : 'Internal Only' }}
              </div>
            </div>
            <span class="font-bold text-slate-900">{{ inv.quantity }} {{ inv.product?.unit }}</span>
          </div>
        </div>
      </div>

      <div class="rounded-2xl border border-[#C28E3B]/30 bg-white p-5 text-xs text-slate-700 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <Receipt class="h-5 w-5 text-[#C28E3B] shrink-0" />
          <span>
            {{
              localeStore.isRtl
                ? `إصدار فواتير ضريبية 15% عبر نقطة البيع أو طلب تزويد المخزون (${dashboard.kpis.restock_pending_pos} طلبات معلقة).`
                : `Issue 15% VAT tax invoices in the POS Builder or request store stock replenishment (${dashboard.kpis.restock_pending_pos} pending Restock POs).`
            }}
          </span>
        </div>
        <div class="flex flex-wrap gap-2">
          <RouterLink
            to="/erp/sales/pos"
            class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-700"
          >
            {{ localeStore.isRtl ? 'فتح نقطة البيع (POS)' : 'Open POS Builder' }}
          </RouterLink>
          <RouterLink
            to="/erp/sales/purchase-orders"
            class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white transition hover:bg-[#C28E3B]"
          >
            {{ localeStore.isRtl ? 'أوامر تزويد المخزون' : 'Manage Restock POs' }}
          </RouterLink>
        </div>
      </div>
    </template>
  </div>
</template>
