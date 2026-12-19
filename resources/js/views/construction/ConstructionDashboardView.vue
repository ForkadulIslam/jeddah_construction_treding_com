<script setup>
import { onMounted, ref } from 'vue'
import { Building2, MapPin, Package, ClipboardCheck } from 'lucide-vue-next'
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
      api.get('/portal/construction/ping'),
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
        <div class="inline-flex items-center gap-2 rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">
          <Building2 class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'قسم المقاولات والمواقع' : 'Construction Section • Site Operations' }}</span>
        </div>
        <h1 class="mt-2 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
          {{ localeStore.isRtl ? 'لوحة عمليات مواقع البناء' : 'Construction Site Operations' }}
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
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'مشاريع قيد التنفيذ' : 'Active Jeddah Sites' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ dashboard.kpis.active_projects }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'مواد متوفرة بالموقع' : 'Site SKUs in Stock' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-emerald-700">{{ dashboard.kpis.site_skus_in_stock }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'أصناف مسموح طلبها' : 'Allowed Catalog SKUs' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-[#A5752A]">{{ dashboard.kpis.allowed_catalog_items }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="text-xs font-semibold text-slate-500">{{ localeStore.isRtl ? 'طلبات شراء قيد الاعتماد' : 'Pending Site POs' }}</div>
          <div class="mt-2 font-display text-3xl font-bold text-slate-900">{{ dashboard.kpis.my_pending_pos }}</div>
        </div>
      </div>

      <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
          <h2 class="flex items-center gap-2 font-display text-lg font-bold text-slate-900">
            <MapPin class="h-5 w-5 text-[#C28E3B]" />
            <span>{{ localeStore.isRtl ? 'المشاريع النشطة في جدة' : 'Assigned Jeddah Projects' }}</span>
          </h2>
          <div class="mt-4 divide-y divide-slate-100">
            <div v-for="proj in dashboard.projects" :key="proj.id" class="flex items-center justify-between py-3 text-sm">
              <div>
                <div class="font-semibold text-slate-900">{{ localeStore.pick(proj, 'name') }}</div>
                <div class="text-xs text-slate-500">{{ proj.district }} • {{ proj.area_sqm }} m²</div>
              </div>
              <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">{{ proj.status }}</span>
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6">
          <h2 class="flex items-center gap-2 font-display text-lg font-bold text-slate-900">
            <Package class="h-5 w-5 text-[#C28E3B]" />
            <span>{{ localeStore.isRtl ? 'مخزون موقع البناء' : 'Construction Site Stock' }}</span>
          </h2>
          <div class="mt-4 divide-y divide-slate-100">
            <div v-for="inv in dashboard.site_inventory" :key="inv.id" class="flex items-center justify-between py-3 text-sm">
              <div>
                <div class="font-semibold text-slate-900">{{ localeStore.pick(inv.product, 'name') }}</div>
                <div class="font-mono text-xs text-slate-500">{{ inv.product?.sku }}</div>
              </div>
              <span class="font-bold text-slate-900">{{ inv.quantity }} {{ inv.product?.unit }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="rounded-2xl border border-[#C28E3B]/30 bg-white p-5 text-xs text-slate-700 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <ClipboardCheck class="h-5 w-5 text-[#C28E3B] shrink-0" />
          <span>
            {{
              localeStore.isRtl
                ? 'يمكنك إنشاء أوامر شراء مرتبطة بمشاريع جدة ومتابعة حالة اعتمادها من الإدارة.'
                : 'Create project-linked Purchase Orders for Jeddah construction sites and track Admin approval & GRN delivery.'
            }}
          </span>
        </div>
        <RouterLink
          to="/erp/construction/purchase-orders"
          class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white transition hover:bg-[#C28E3B]"
        >
          {{ localeStore.isRtl ? 'إدارة أوامر الشراء' : 'Manage Site POs' }}
        </RouterLink>
      </div>
    </template>
  </div>
</template>
