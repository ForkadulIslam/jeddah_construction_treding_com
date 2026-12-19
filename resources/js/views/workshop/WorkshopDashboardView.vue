<script setup>
import { onMounted, ref } from 'vue'
import { Hammer, Boxes, Layers } from 'lucide-vue-next'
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
      api.get('/portal/workshop/ping'),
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
        <div class="inline-flex items-center gap-2 rounded-full bg-[#C28E3B]/15 px-3 py-1 text-xs font-bold text-[#A5752A]">
          <Hammer class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'ورشة التصنيع والحدادة' : 'Workshop Section • Fabrication Floor' }}</span>
        </div>
        <h1 class="mt-2 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'لوحة عمليات ورشة التصنيع' : 'Fabrication Workshop Workspace' }}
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
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'أصناف الورشة المتوفرة' : 'Active Workshop SKUs' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ dashboard.kpis.raw_skus_in_stock }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'إجمالي الوحدات بالورشة' : 'Total Units on Floor' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-[#A5752A]">{{ dashboard.kpis.total_units_on_floor }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'منتجات مصنعة جاهزة' : 'Finished Good Models' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-emerald-700">{{ dashboard.kpis.finished_good_models }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'طلبات شراء الورشة المعلقة' : 'Pending Workshop POs' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ dashboard.kpis.workshop_pending_pos }}</div>
        </div>
      </div>

      <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="flex items-center gap-2 font-display text-lg font-bold text-slate-900">
          <Boxes class="h-5 w-5 text-[#C28E3B]" />
          <span>{{ localeStore.isRtl ? 'مخزون الخامات والمنتجات الجاهزة بالورشة' : 'Workshop Raw Materials & Finished Stock' }}</span>
        </h2>
        <div class="mt-4 divide-y divide-slate-100">
          <div v-for="inv in dashboard.workshop_inventory" :key="inv.id" class="flex items-center justify-between py-3 text-sm">
            <div>
              <div class="font-semibold text-slate-900">{{ localeStore.pick(inv.product, 'name') }}</div>
              <div class="font-mono text-xs text-slate-500">{{ inv.product?.sku }} • {{ inv.product?.item_type }}</div>
            </div>
            <span class="font-bold text-slate-900">{{ inv.quantity }} {{ inv.product?.unit }}</span>
          </div>
        </div>
      </div>

      <div class="rounded-2xl border border-[#C28E3B]/30 bg-white p-5 text-xs text-slate-700 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <Layers class="h-5 w-5 text-[#C28E3B] shrink-0" />
          <span>
            {{
              localeStore.isRtl
                ? 'أنشئ أوامر شراء لخامات الورشة مرتبطة بأرقام أوامر التصنيع (Job Orders).'
                : 'Submit Workshop raw-material Purchase Orders linked to Job Orders and monitor Admin approval & GRN.'
            }}
          </span>
        </div>
        <RouterLink
          to="/erp/workshop/purchase-orders"
          class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white transition hover:bg-[#C28E3B]"
        >
          {{ localeStore.isRtl ? 'أوامر شراء الورشة' : 'Manage Workshop POs' }}
        </RouterLink>
      </div>
    </template>
  </div>
</template>
