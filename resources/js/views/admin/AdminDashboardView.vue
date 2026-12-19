<script setup>
import { onMounted, ref } from 'vue'
import { ShieldCheck, ClipboardList, AlertTriangle, Banknote, Inbox, Boxes } from 'lucide-vue-next'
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
      api.get('/portal/admin/ping'),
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
        <div class="inline-flex items-center gap-2 rounded-full bg-sky-100 px-3 py-1 text-xs font-bold text-sky-800">
          <ShieldCheck class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'الإدارة المركزية • صلاحية كاملة' : 'Admin Office • Central Oversight' }}</span>
        </div>
        <h1 class="mt-2 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'لوحة تحكم الإدارة المركزية' : 'Admin Office Command Center' }}
        </h1>
      </div>
      <div v-if="rbacProbe" class="flex flex-wrap items-center gap-3">
        <RouterLink
          to="/erp/admin/reports"
          class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-slate-800"
        >
          <span>{{ localeStore.isRtl ? 'التقارير التنفيذية' : 'Executive Reports' }}</span>
        </RouterLink>
        <RouterLink
          to="/erp/admin/purchase-orders"
          class="inline-flex items-center gap-2 rounded-xl bg-[#C28E3B] px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#A5752A]"
        >
          <ClipboardList class="h-4 w-4" />
          <span>{{ localeStore.isRtl ? 'فتح قائمة اعتماد المشتريات' : 'Open PO Approval Queue' }}</span>
        </RouterLink>
        <div class="rounded-xl bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
          JWT RBAC: {{ rbacProbe }}
        </div>
      </div>
    </div>

    <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div v-for="n in 4" :key="n" class="h-28 animate-pulse rounded-2xl bg-slate-200"></div>
    </div>

    <template v-else-if="dashboard">
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
          <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
            <span>{{ localeStore.isRtl ? 'أوامر شراء معلقة' : 'Pending PO Approvals' }}</span>
            <ClipboardList class="h-4 w-4 text-amber-600" />
          </div>
          <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ dashboard.kpis.pending_pos }}</div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
          <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
            <span>{{ localeStore.isRtl ? 'تقييم المخزون (ر.س)' : 'Inventory Valuation' }}</span>
            <Banknote class="h-4 w-4 text-emerald-600" />
          </div>
          <div class="mt-2 font-display text-2xl font-bold text-slate-900">
            {{ localeStore.formatSar(dashboard.kpis.inventory_valuation_sar) }} <span class="text-xs font-semibold text-slate-500">SAR</span>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
          <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
            <span>{{ localeStore.isRtl ? 'تنبيهات انخفاض المخزون' : 'Low Stock Alerts' }}</span>
            <AlertTriangle class="h-4 w-4 text-red-600" />
          </div>
          <div class="mt-2 font-display text-3xl font-bold text-red-600">{{ dashboard.kpis.low_stock_alerts }}</div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
          <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
            <span>{{ localeStore.isRtl ? 'طلبات التسعير الواردة' : 'Website Inquiries' }}</span>
            <Inbox class="h-4 w-4 text-[#C28E3B]" />
          </div>
          <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ dashboard.kpis.public_inquiries }}</div>
        </div>
      </div>

      <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
          <h2 class="flex items-center gap-2 font-display text-lg font-bold text-slate-900">
            <Boxes class="h-5 w-5 text-[#C28E3B]" />
            <span>{{ localeStore.isRtl ? 'ملخص مخزون الأقسام' : 'Multi-Section Stock Snapshot' }}</span>
          </h2>
          <div class="mt-4 divide-y divide-slate-100">
            <div
              v-for="row in dashboard.section_stock_summary"
              :key="row.section"
              class="flex items-center justify-between py-3 text-sm"
            >
              <span class="font-mono font-semibold text-slate-700">{{ row.section }}</span>
              <span class="text-slate-600">{{ row.sku_count }} SKUs • <strong>{{ Number(row.total_units).toLocaleString() }}</strong> units</span>
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6">
          <h2 class="font-display text-lg font-bold text-slate-900">
            {{ localeStore.isRtl ? 'أحدث طلبات العملاء من الموقع' : 'Latest Website Inquiries' }}
          </h2>
          <div v-if="!dashboard.recent_inquiries?.length" class="mt-4 text-sm text-slate-500">
            {{ localeStore.isRtl ? 'لا توجد طلبات مسجلة بعد.' : 'No website inquiries submitted yet.' }}
          </div>
          <div v-else class="mt-4 divide-y divide-slate-100">
            <div v-for="inq in dashboard.recent_inquiries" :key="inq.id" class="py-3 text-sm">
              <div class="flex items-center justify-between">
                <span class="font-semibold text-slate-900">{{ inq.full_name }}</span>
                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">{{ inq.inquiry_type }}</span>
              </div>
              <div class="mt-1 text-xs text-slate-500">{{ inq.phone }} • {{ inq.message }}</div>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>
