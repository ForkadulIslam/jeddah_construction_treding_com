<script setup>
import { ShieldAlert, ArrowLeft } from 'lucide-vue-next'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'

const route = useRoute()
const authStore = useAuthStore()
const localeStore = useLocaleStore()
</script>

<template>
  <div class="mx-auto max-w-xl py-12">
    <div class="rounded-3xl border border-red-200 bg-white p-8 text-center shadow-sm">
      <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-red-600">
        <ShieldAlert class="h-8 w-8" />
      </div>
      <h1 class="mt-4 font-display text-2xl font-bold text-slate-900">
        {{ localeStore.isRtl ? 'الوصول مقيّد حسب الصلاحية' : 'Section Access Restricted' }}
      </h1>
      <p class="mt-2 text-sm text-slate-600">
        {{
          localeStore.isRtl
            ? `أنت مسجل حالياً في قسم (${authStore.section}). لا يملك هذا الدور صلاحية فتح المسار المطلوب.`
            : `You are currently signed in under [${authStore.section}]. Your role does not have access to ${route.query.attempted || 'the requested section'}.`
        }}
      </p>
      <p class="mt-2 text-xs text-slate-500">
        {{
          localeStore.isRtl
            ? 'يمكنك استخدام مبدّل الأدوار في الأعلى لتجربة الأقسام الأخرى.'
            : 'Use the Demo Role Switcher in the top header to inspect another operational section.'
        }}
      </p>
      <RouterLink
        :to="authStore.dashboardRouteFor()"
        class="mt-6 inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800"
      >
        <ArrowLeft class="h-4 w-4" />
        <span>{{ localeStore.isRtl ? 'العودة للوحة قسمي' : 'Return to My Section Dashboard' }}</span>
      </RouterLink>
    </div>
  </div>
</template>
