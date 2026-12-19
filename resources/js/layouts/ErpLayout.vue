<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  Building2,
  Hammer,
  Store,
  ShieldCheck,
  LayoutDashboard,
  ClipboardList,
  Boxes,
  Receipt,
  ShoppingCart,
  BarChart3,
  LogOut,
  Languages,
  ExternalLink,
  RefreshCw,
  Menu,
  X,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const localeStore = useLocaleStore()

const switchingRole = ref(false)
const mobileSidebarOpen = ref(false)

onMounted(() => {
  if (!authStore.demoRoles.length) {
    authStore.fetchDemoRoles()
  }
})

const roleOptions = [
  { section: 'admin_office', label_en: 'Admin Office', label_ar: 'الإدارة', icon: ShieldCheck },
  { section: 'construction', label_en: 'Construction', label_ar: 'المقاولات', icon: Building2 },
  { section: 'workshop', label_en: 'Workshop', label_ar: 'الورشة', icon: Hammer },
  { section: 'sales', label_en: 'Sales Counter', label_ar: 'المبيعات', icon: Store },
]

const currentRoleMeta = computed(
  () => roleOptions.find((r) => r.section === authStore.section) || roleOptions[0],
)

const navLinks = computed(() => {
  const sec = authStore.section
  if (sec === 'admin_office') {
    return [
      { label_en: 'Admin Overview', label_ar: 'لوحة الإدارة', to: '/erp/admin', icon: LayoutDashboard },
      { label_en: 'Executive Reports', label_ar: 'التقارير التنفيذية', to: '/erp/admin/reports', icon: BarChart3 },
      { label_en: 'PO Approvals & GRN', label_ar: 'اعتماد المشتريات والاستلام', to: '/erp/admin/purchase-orders', icon: ClipboardList },
      { label_en: 'All Warehouses', label_ar: 'المخزون الشامل', to: '/erp/admin/inventory', icon: Boxes },
      { label_en: 'Sales & ZATCA Invoices', label_ar: 'فواتير المبيعات والزكاة', to: '/erp/admin/invoices', icon: Receipt },
    ]
  }
  if (sec === 'construction') {
    return [
      { label_en: 'Site Dashboard', label_ar: 'لوحة المواقع', to: '/erp/construction', icon: Building2 },
      { label_en: 'Site Purchase Orders', label_ar: 'أوامر شراء المواقع', to: '/erp/construction/purchase-orders', icon: ClipboardList },
      { label_en: 'Site Stock & Issue', label_ar: 'مخزون وصرف المواقع', to: '/erp/construction/inventory', icon: Boxes },
    ]
  }
  if (sec === 'workshop') {
    return [
      { label_en: 'Workshop Floor', label_ar: 'لوحة الورشة', to: '/erp/workshop', icon: Hammer },
      { label_en: 'Workshop POs', label_ar: 'أوامر شراء الورشة', to: '/erp/workshop/purchase-orders', icon: ClipboardList },
      { label_en: 'Stock & Transfer', label_ar: 'المخزون والتحويل للمبيعات', to: '/erp/workshop/inventory', icon: Boxes },
    ]
  }
  if (sec === 'sales') {
    return [
      { label_en: 'Sales Desk', label_ar: 'لوحة المبيعات', to: '/erp/sales', icon: Store },
      { label_en: 'POS & Invoicing', label_ar: 'نقطة البيع والفواتير', to: '/erp/sales/pos', icon: ShoppingCart },
      { label_en: 'Issued Invoices', label_ar: 'سجل الفواتير', to: '/erp/sales/invoices', icon: Receipt },
      { label_en: 'Restock POs', label_ar: 'أوامر تزويد المخزون', to: '/erp/sales/purchase-orders', icon: ClipboardList },
      { label_en: 'Store Inventory', label_ar: 'مخزون المعرض', to: '/erp/sales/inventory', icon: Boxes },
    ]
  }
  return []
})

async function switchRole(targetSection) {
  if (targetSection === authStore.section || switchingRole.value) return
  switchingRole.value = true
  try {
    const user = await authStore.demoLogin(targetSection)
    router.push(authStore.dashboardRouteFor(user.section))
  } finally {
    switchingRole.value = false
    mobileSidebarOpen.value = false
  }
}

async function handleLogout() {
  await authStore.logout()
  router.push('/login')
}
</script>

<template>
  <div class="min-h-screen bg-[#F8F6F2] text-slate-900 flex">
    <!-- Sidebar -->
    <aside
      class="fixed inset-y-0 start-0 z-40 w-64 transform bg-[#0F172A] text-white transition-transform duration-200 lg:static lg:translate-x-0 flex flex-col justify-between"
      :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full lg:rtl:translate-x-0'"
    >
      <div>
        <!-- Brand Header -->
        <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
          <RouterLink to="/" class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#C28E3B] text-white font-display font-bold">
              {{ localeStore.t.brand.slice(0, 1) }}
            </div>
            <div>
              <div class="font-display text-sm font-bold text-white">{{ localeStore.t.brand }} ERP</div>
              <div class="text-[11px] text-slate-400">Jeddah • Asia/Riyadh</div>
            </div>
          </RouterLink>
          <button
            type="button"
            @click="mobileSidebarOpen = false"
            class="rounded-lg p-1 text-slate-400 hover:text-white lg:hidden"
          >
            <X class="h-5 w-5" />
          </button>
        </div>

        <!-- Active Section Pill -->
        <div class="px-4 pt-5">
          <div class="rounded-xl border border-white/10 bg-white/5 p-3">
            <div class="text-[10px] font-bold uppercase tracking-wider text-[#D4A14B]">
              {{ localeStore.isRtl ? 'القسم النشط' : 'Active Section' }}
            </div>
            <div class="mt-1 flex items-center gap-2 font-display text-sm font-bold text-white">
              <component :is="currentRoleMeta.icon" class="h-4 w-4 text-[#D4A14B]" />
              <span>{{ localeStore.pick(currentRoleMeta, 'label') }}</span>
            </div>
            <div class="mt-1 truncate text-xs text-slate-400">{{ authStore.user?.email }}</div>
          </div>
        </div>

        <!-- Navigation -->
        <nav class="mt-5 space-y-1 px-3">
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            @click="mobileSidebarOpen = false"
            class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition"
            :class="
              route.path === link.to
                ? 'bg-[#C28E3B] text-white shadow-sm'
                : 'text-slate-300 hover:bg-white/5 hover:text-white'
            "
          >
            <component :is="link.icon" class="h-4 w-4" />
            <span>{{ localeStore.pick(link, 'label') }}</span>
          </RouterLink>
        </nav>

        <!-- RBAC Note -->
        <div class="mx-4 mt-6 rounded-xl border border-dashed border-white/15 p-3 text-[11px] leading-relaxed text-slate-400">
          <div class="font-semibold text-slate-200">
            {{ localeStore.isRtl ? 'صلاحيات الدور (RBAC)' : 'Role Permissions Active' }}
          </div>
          <div class="mt-1.5 flex flex-wrap gap-1">
            <span
              v-for="perm in authStore.permissions"
              :key="perm"
              class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-[10px] text-slate-200"
            >
              {{ perm }}
            </span>
          </div>
        </div>
      </div>

      <!-- Bottom Actions -->
      <div class="border-t border-white/10 p-4 space-y-2">
        <RouterLink
          to="/"
          class="flex items-center justify-between rounded-xl border border-white/15 px-3.5 py-2 text-xs font-semibold text-slate-200 transition hover:bg-white/5"
        >
          <span>{{ localeStore.isRtl ? 'الموقع العام' : 'Public Website' }}</span>
          <ExternalLink class="h-3.5 w-3.5 text-[#D4A14B]" />
        </RouterLink>
        <button
          type="button"
          @click="handleLogout"
          class="flex w-full items-center justify-center gap-2 rounded-xl bg-red-500/15 px-3.5 py-2 text-xs font-semibold text-red-300 transition hover:bg-red-500/25"
        >
          <LogOut class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'تسجيل الخروج' : 'Sign Out' }}</span>
        </button>
      </div>
    </aside>

    <!-- Main Area -->
    <div class="flex flex-1 flex-col min-w-0">
      <!-- Top Header with Demo Role Switcher -->
      <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
          <div class="flex items-center gap-3">
            <button
              type="button"
              @click="mobileSidebarOpen = true"
              class="rounded-lg border border-slate-200 p-2 text-slate-700 lg:hidden"
            >
              <Menu class="h-5 w-5" />
            </button>
            <div>
              <div class="text-sm font-bold text-slate-900">{{ authStore.user?.name }}</div>
              <div class="text-xs text-slate-500">{{ localeStore.pick(authStore.user, 'title') }}</div>
            </div>
          </div>

          <!-- Demo Role Switcher -->
          <div class="flex flex-wrap items-center gap-2">
            <div class="hidden items-center gap-1.5 rounded-xl border border-slate-200 bg-[#F8F6F2] p-1 md:flex">
              <span class="flex items-center gap-1 px-2 text-[11px] font-bold text-slate-500">
                <RefreshCw class="h-3 w-3 text-[#C28E3B]" :class="{ 'animate-spin': switchingRole }" />
                <span>{{ localeStore.isRtl ? 'تبديل الدور:' : 'Demo Switcher:' }}</span>
              </span>
              <button
                v-for="opt in roleOptions"
                :key="opt.section"
                type="button"
                :disabled="switchingRole"
                @click="switchRole(opt.section)"
                class="rounded-lg px-2.5 py-1 text-xs font-semibold transition"
                :class="
                  authStore.section === opt.section
                    ? 'bg-slate-900 text-white shadow-xs'
                    : 'text-slate-600 hover:bg-white hover:text-slate-900'
                "
              >
                {{ localeStore.pick(opt, 'label') }}
              </button>
            </div>

            <!-- Mobile Switcher Select -->
            <select
              :value="authStore.section"
              @change="switchRole($event.target.value)"
              class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800 md:hidden"
            >
              <option v-for="opt in roleOptions" :key="opt.section" :value="opt.section">
                {{ localeStore.pick(opt, 'label') }}
              </option>
            </select>

            <button
              type="button"
              @click="localeStore.toggleLocale"
              class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
            >
              <Languages class="h-3.5 w-3.5 text-[#C28E3B]" />
              <span>{{ localeStore.locale === 'en' ? 'عربي' : 'EN' }}</span>
            </button>
          </div>
        </div>
      </header>

      <!-- Page Content -->
      <main class="flex-1 p-4 sm:p-6 lg:p-8">
        <slot />
      </main>
    </div>
  </div>
</template>
