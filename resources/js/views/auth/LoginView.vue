<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  Building2,
  Hammer,
  Store,
  ShieldCheck,
  Lock,
  Mail,
  ArrowLeft,
  Sparkles,
  Languages,
  LogIn,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const localeStore = useLocaleStore()

const form = reactive({
  email: '',
  password: '',
})
const activeDemoSection = ref(null)

onMounted(() => {
  authStore.fetchDemoRoles()
})

const roleMeta = {
  admin_office: {
    icon: ShieldCheck,
    label_en: 'Admin Office',
    label_ar: 'الإدارة المركزية',
    badgeClass: 'bg-sky-500/15 text-sky-700 border-sky-200',
    iconBg: 'bg-slate-900 text-sky-300',
    scope_en: 'Approve/Cancel POs, GRN, All Inventory & Reports',
    scope_ar: 'اعتماد أوامر الشراء، استلام البضائع، التقارير',
  },
  construction: {
    icon: Building2,
    label_en: 'Construction',
    label_ar: 'المقاولات والمواقع',
    badgeClass: 'bg-amber-500/15 text-amber-800 border-amber-200',
    iconBg: 'bg-slate-900 text-amber-400',
    scope_en: 'Site POs, Project Materials & Usage Logs',
    scope_ar: 'أوامر شراء المشاريع واستهلاك مواد الموقع',
  },
  workshop: {
    icon: Hammer,
    label_en: 'Workshop',
    label_ar: 'ورشة التصنيع',
    badgeClass: 'bg-[#C28E3B]/15 text-[#A5752A] border-[#C28E3B]/30',
    iconBg: 'bg-[#C28E3B] text-white',
    scope_en: 'Raw Material POs & Finished Goods Transfer',
    scope_ar: 'طلبات خامات الورشة وتحويل المنتجات الجاهزة',
  },
  sales: {
    icon: Store,
    label_en: 'Sales Counter',
    label_ar: 'المبيعات والمعرض',
    badgeClass: 'bg-emerald-500/15 text-emerald-800 border-emerald-200',
    iconBg: 'bg-emerald-800 text-emerald-100',
    scope_en: '15% VAT POS Invoicing (ZATCA) & Restock POs',
    scope_ar: 'نقطة البيع وفواتير الضريبة 15% وطلبات التزويد',
  },
}

function redirectAfterAuth(user) {
  const redirectTarget = typeof route.query.redirect === 'string' ? route.query.redirect : null
  if (redirectTarget && redirectTarget.startsWith('/erp')) {
    router.push(redirectTarget)
    return
  }
  router.push(authStore.dashboardRouteFor(user.section))
}

async function handleStandardLogin() {
  try {
    const user = await authStore.login(form.email, form.password)
    redirectAfterAuth(user)
  } catch {
    // Error handled in store
  }
}

async function handleDemoLogin(section) {
  activeDemoSection.value = section
  try {
    const user = await authStore.demoLogin(section)
    redirectAfterAuth(user)
  } catch {
    // Error handled in store
  } finally {
    activeDemoSection.value = null
  }
}
</script>

<template>
  <div class="min-h-screen bg-[#090E1A] text-white arch-grid-dark flex flex-col">
    <!-- Top Bar -->
    <div class="mx-auto flex w-full max-w-6xl items-center justify-between px-4 py-5 sm:px-6">
      <RouterLink
        to="/"
        class="inline-flex items-center gap-2 rounded-lg border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-semibold text-slate-200 transition hover:bg-white/10"
      >
        <ArrowLeft class="h-3.5 w-3.5 text-[#D4A14B]" />
        <span>{{ localeStore.isRtl ? 'العودة للموقع العام' : 'Back to Public Website' }}</span>
      </RouterLink>

      <button
        type="button"
        @click="localeStore.toggleLocale"
        class="inline-flex items-center gap-1.5 rounded-lg border border-white/15 bg-white/5 px-3 py-2 text-xs font-semibold text-slate-200 transition hover:bg-white/10"
      >
        <Languages class="h-3.5 w-3.5 text-[#D4A14B]" />
        <span>{{ localeStore.locale === 'en' ? 'العربية' : 'EN' }}</span>
      </button>
    </div>

    <!-- Main Content -->
    <div class="mx-auto grid w-full max-w-6xl flex-1 items-center gap-10 px-4 py-6 sm:px-6 lg:grid-cols-12 lg:py-10">
      <!-- Left: Standard Login Card -->
      <div class="lg:col-span-5">
        <div class="rounded-3xl bg-white p-7 text-slate-900 shadow-2xl sm:p-8">
          <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#0F172A] text-[#D4A14B]">
              <Lock class="h-5 w-5" />
            </div>
            <div>
              <div class="text-xs font-bold uppercase tracking-wider text-[#A5752A]">
                {{ localeStore.t.brand }} • ERP Portal
              </div>
              <h1 class="font-display text-2xl font-bold text-slate-900">
                {{ localeStore.isRtl ? 'تسجيل دخول الموظفين' : 'Staff Portal Sign In' }}
              </h1>
            </div>
          </div>

          <p class="mt-3 text-xs leading-relaxed text-slate-500">
            {{
              localeStore.isRtl
                ? 'أدخل بيانات حسابك أو استخدم أزرار الدخول التجريبي السريع لاختبار صلاحيات الأقسام الأربعة.'
                : 'Sign in with your JWT credentials or use a one-click Demo Role button to inspect any operational section.'
            }}
          </p>

          <div
            v-if="authStore.error"
            class="mt-4 rounded-xl bg-red-50 p-3 text-xs font-medium text-red-700 ring-1 ring-red-200"
          >
            {{ authStore.error }}
          </div>

          <form @submit.prevent="handleStandardLogin" class="mt-6 space-y-4">
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'البريد الإلكتروني' : 'Work Email' }}
              </label>
              <div class="relative">
                <Mail class="pointer-events-none absolute top-1/2 start-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input
                  v-model="form.email"
                  type="email"
                  required
                  dir="ltr"
                  placeholder="admin@demo.sa"
                  class="w-full rounded-xl border border-slate-300 bg-[#F8F6F2] py-2.5 ps-10 pe-3.5 text-sm text-slate-900 focus:border-[#C28E3B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                />
              </div>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                {{ localeStore.isRtl ? 'كلمة المرور' : 'Password' }}
              </label>
              <div class="relative">
                <Lock class="pointer-events-none absolute top-1/2 start-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input
                  v-model="form.password"
                  type="password"
                  required
                  dir="ltr"
                  placeholder="••••••••"
                  class="w-full rounded-xl border border-slate-300 bg-[#F8F6F2] py-2.5 ps-10 pe-3.5 text-sm text-slate-900 focus:border-[#C28E3B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                />
              </div>
            </div>

            <button
              type="submit"
              :disabled="authStore.loading"
              class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#0F172A] px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-slate-800 disabled:opacity-60"
            >
              <LogIn class="h-4 w-4 text-[#D4A14B]" />
              <span>{{ authStore.loading && !activeDemoSection ? 'Signing in...' : localeStore.isRtl ? 'دخول النظام' : 'Sign In with JWT' }}</span>
            </button>
          </form>

          <div class="mt-5 rounded-xl bg-[#F8F6F2] p-3 text-[11px] text-slate-600">
            {{ localeStore.isRtl ? 'كلمة المرور الافتراضية للحسابات التجريبية:' : 'Default password for seeded demo emails:' }}
            <code class="ms-1 rounded bg-white px-1.5 py-0.5 font-mono font-semibold text-slate-900 ring-1 ring-slate-200">
              password123
            </code>
          </div>
        </div>
      </div>

      <!-- Right: Pre-Seeded Demo Role Switcher Panel -->
      <div class="lg:col-span-7">
        <div class="inline-flex items-center gap-2 rounded-full border border-[#D4A14B]/40 bg-[#C28E3B]/15 px-3.5 py-1.5 text-xs font-semibold text-[#E5BC73]">
          <Sparkles class="h-3.5 w-3.5" />
          <span>{{ localeStore.isRtl ? 'مبدّل الأدوار التجريبي السريع' : 'Prototype Feature • Instant Demo Role Login' }}</span>
        </div>

        <h2 class="mt-4 font-display text-3xl font-bold tracking-tight sm:text-4xl">
          {{
            localeStore.isRtl
              ? 'اختبر النظام من منظور الأقسام الأربعة بضغطة واحدة'
              : 'Test All 4 Operational Sections Effortlessly'
          }}
        </h2>
        <p class="mt-2.5 max-w-2xl text-sm leading-relaxed text-slate-300">
          {{
            localeStore.isRtl
              ? 'اختر أي قسم أدناه للحصول على رمز JWT فوري واستعراض الصلاحيات المخصصة له.'
              : 'Select any operational role below to authenticate with a live JWT token and inspect its role-restricted workspace.'
          }}
        </p>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
          <button
            v-for="role in authStore.demoRoles"
            :key="role.section"
            type="button"
            :disabled="authStore.loading"
            @click="handleDemoLogin(role.section)"
            class="group flex flex-col justify-between rounded-2xl border border-white/15 bg-white/5 p-5 text-start backdrop-blur-xs transition hover:-translate-y-0.5 hover:border-[#D4A14B] hover:bg-white/10 disabled:opacity-60"
          >
            <div>
              <div class="flex items-center justify-between gap-2">
                <div
                  class="flex h-10 w-10 items-center justify-center rounded-xl"
                  :class="roleMeta[role.section]?.iconBg"
                >
                  <component :is="roleMeta[role.section]?.icon" class="h-5 w-5" />
                </div>
                <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 font-mono text-[10px] font-semibold text-[#E5BC73]">
                  {{ role.section }}
                </span>
              </div>

              <div class="mt-4 font-display text-lg font-bold text-white group-hover:text-[#D4A14B]">
                {{ localeStore.isRtl ? roleMeta[role.section]?.label_ar : roleMeta[role.section]?.label_en }}
              </div>
              <div class="mt-0.5 text-xs font-medium text-slate-300">
                {{ role.name }} • {{ localeStore.pick(role, 'title') }}
              </div>
              <p class="mt-2 text-xs leading-relaxed text-slate-400">
                {{ localeStore.isRtl ? roleMeta[role.section]?.scope_ar : roleMeta[role.section]?.scope_en }}
              </p>
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-white/10 pt-3 text-xs">
              <span class="font-mono text-slate-400">{{ role.email }}</span>
              <span class="font-bold text-[#D4A14B]">
                {{
                  activeDemoSection === role.section
                    ? localeStore.isRtl ? 'جاري الدخول...' : 'Signing in...'
                    : localeStore.isRtl ? 'دخول سريع ←' : 'Enter Role →'
                }}
              </span>
            </div>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
