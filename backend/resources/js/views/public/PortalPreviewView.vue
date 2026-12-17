<script setup>
import { Building2, Hammer, Store, ShieldCheck, Lock, ArrowLeft } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'

const localeStore = useLocaleStore()

const roles = [
  {
    section: 'construction',
    icon: Building2,
    title_en: 'Construction Section',
    title_ar: 'قسم المقاولات والمواقع',
    email: 'construction@demo.sa',
    desc_en: 'Site supervisors create project Purchase Orders & log site material usage.',
    desc_ar: 'إنشاء أوامر شراء للمشاريع وتسجيل استهلاك المواد بالمواقع.',
  },
  {
    section: 'workshop',
    icon: Hammer,
    title_en: 'Workshop Section',
    title_ar: 'قسم ورشة التصنيع',
    email: 'workshop@demo.sa',
    desc_en: 'Fabrication staff request raw steel/aluminum & transfer finished goods.',
    desc_ar: 'طلب خامات الحديد والألمنيوم وتحويل المنتجات الجاهزة.',
  },
  {
    section: 'sales',
    icon: Store,
    title_en: 'Sales & POS Counter',
    title_ar: 'قسم المبيعات والمعرض',
    email: 'sales@demo.sa',
    desc_en: 'B2C & B2B invoicing with 15% VAT and ZATCA Phase 1 & 2 integration hook.',
    desc_ar: 'إصدار فواتير ضريبية 15% متوافقة مع الربط المستقبلي لهيئة الزكاة.',
  },
  {
    section: 'admin_office',
    icon: ShieldCheck,
    title_en: 'Admin Office',
    title_ar: 'الإدارة المركزية',
    email: 'admin@demo.sa',
    desc_en: 'Approve/reject POs across all sections, receive GRN goods & view analytics.',
    desc_ar: 'اعتماد أو رفض أوامر الشراء واستلام البضائع وتقارير الأداء.',
  },
]
</script>

<template>
  <div class="mx-auto max-w-5xl px-4 py-16 sm:px-6 lg:px-8">
    <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-sm sm:p-10">
      <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-bold text-emerald-800">
        <Lock class="h-3.5 w-3.5" />
        <span>{{ localeStore.isRtl ? 'المرحلة القادمة: الوحدات B – F' : 'Next Phase Ready: Modules B – F' }}</span>
      </div>

      <h1 class="mt-4 font-display text-3xl font-bold text-slate-900">
        {{
          localeStore.isRtl
            ? 'بوابة العمليات الداخلية (نظام إدارة المقاولات والتجارة)'
            : 'Internal Operations ERP Portal'
        }}
      </h1>
      <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
        {{
          localeStore.isRtl
            ? 'تم تجهيز قاعدة البيانات، المصادقة عبر JWT، وواجهة ربط الفاتورة الإلكترونية (ZATCA) في الخلفية لربط الأقسام الأربعة في الخطوة التالية.'
            : 'The Laravel backend schema, JWT authentication configuration, ZATCA service interface, and 4 section seed accounts are live in MySQL and ready for Modules B–F implementation.'
        }}
      </p>

      <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <div
          v-for="role in roles"
          :key="role.section"
          class="rounded-2xl border border-slate-200 bg-[#F8F6F2] p-5"
        >
          <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-[#D4A14B]">
              <component :is="role.icon" class="h-5 w-5" />
            </div>
            <div>
              <div class="font-display text-base font-bold text-slate-900">
                {{ localeStore.pick(role, 'title') }}
              </div>
              <div class="font-mono text-xs text-slate-500">{{ role.email }}</div>
            </div>
          </div>
          <p class="mt-3 text-xs leading-relaxed text-slate-600">
            {{ localeStore.pick(role, 'desc') }}
          </p>
        </div>
      </div>

      <div class="mt-8">
        <RouterLink
          to="/"
          class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800"
        >
          <ArrowLeft class="h-4 w-4" />
          <span>{{ localeStore.isRtl ? 'العودة إلى الموقع العام' : 'Back to Public Website' }}</span>
        </RouterLink>
      </div>
    </div>
  </div>
</template>
