<script setup>
import { reactive, ref } from 'vue'
import { MapPin, Phone, Mail, Clock, MessageCircle, CheckCircle2, Send } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { usePublicCatalogStore } from '@/stores/publicCatalog'

const localeStore = useLocaleStore()
const catalogStore = usePublicCatalogStore()
const company = window.__COMPANY_CONFIG__ || {}
const email = company.email || 'projects@demo-jeddah.sa'
const phone = company.phone || '+966 12 664 8920'
const whatsapp = company.whatsapp || '966558420190'
const brandShort = company.short_en || 'DEMO'

const submitting = ref(false)
const submittedRef = ref(null)
const errorMessage = ref('')

const form = reactive({
  inquiry_type: 'contact',
  full_name: '',
  company_name: '',
  phone: '',
  email: '',
  service_interest: 'Turnkey Construction',
  message: '',
})

async function handleSubmit() {
  submitting.value = true
  errorMessage.value = ''
  try {
    const res = await catalogStore.submitInquiry({
      ...form,
      company_name: form.company_name || null,
      email: form.email || null,
    })
    submittedRef.value = res.data
    form.full_name = ''
    form.company_name = ''
    form.phone = ''
    form.email = ''
    form.message = ''
  } catch (err) {
    const errors = err.response?.data?.errors
    if (errors) {
      errorMessage.value = Object.values(errors).flat().join(' ')
    } else {
      errorMessage.value = err.response?.data?.message || 'Unable to submit inquiry.'
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div>
    <section class="bg-[#090E1A] py-16 text-white arch-grid-dark">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <span class="text-xs font-bold uppercase tracking-widest text-[#D4A14B]">
          {{ localeStore.t.contactPage.eyebrow }}
        </span>
        <h1 class="mt-2 font-display text-3xl font-bold tracking-tight sm:text-5xl">
          {{ localeStore.t.contactPage.title }}
        </h1>
        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
          {{ localeStore.t.contactPage.subtitle }}
        </p>
      </div>
    </section>

    <section class="py-14 sm:py-20">
      <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
        <div class="space-y-6 lg:col-span-5">
          <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="font-display text-xl font-bold text-slate-900">
              {{ localeStore.isRtl ? 'مكاتبنا ومعرض المبيعات في جدة' : 'Jeddah Offices & Showroom' }}
            </h2>

            <div class="mt-5 space-y-4 text-sm text-slate-600">
              <div class="flex items-start gap-3">
                <div class="rounded-lg bg-[#C28E3B]/15 p-2 text-[#A5752A]">
                  <MapPin class="h-4 w-4" />
                </div>
                <div>
                  <div class="font-semibold text-slate-900">
                    {{ localeStore.isRtl ? 'المقر الرئيسي ومعرض المبيعات' : 'Headquarters & Sales Counter' }}
                  </div>
                  <div class="mt-0.5">
                    {{
                      localeStore.isRtl
                        ? company.address_ar || 'طريق الملك عبدالعزيز، حي الروضة، جدة 23434، المملكة العربية السعودية'
                        : company.address_en || 'King Abdulaziz Road, Al-Rawdah District, Jeddah 23434, Saudi Arabia'
                    }}
                  </div>
                </div>
              </div>

              <div class="flex items-start gap-3">
                <div class="rounded-lg bg-[#C28E3B]/15 p-2 text-[#A5752A]">
                  <Phone class="h-4 w-4" />
                </div>
                <div>
                  <div class="font-semibold text-slate-900">
                    {{ localeStore.isRtl ? 'الهاتف المباشر' : 'Direct Phone' }}
                  </div>
                  <a :href="`tel:${phone.replace(/\s+/g, '')}`" class="mt-0.5 block hover:text-[#A5752A]" dir="ltr">{{ phone }}</a>
                </div>
              </div>

              <div class="flex items-start gap-3">
                <div class="rounded-lg bg-[#C28E3B]/15 p-2 text-[#A5752A]">
                  <Mail class="h-4 w-4" />
                </div>
                <div>
                  <div class="font-semibold text-slate-900">
                    {{ localeStore.isRtl ? 'البريد الإلكتروني' : 'Email Desk' }}
                  </div>
                  <a :href="`mailto:${email}`" class="mt-0.5 block hover:text-[#A5752A]">
                    {{ email }}
                  </a>
                </div>
              </div>

              <div class="flex items-start gap-3">
                <div class="rounded-lg bg-[#C28E3B]/15 p-2 text-[#A5752A]">
                  <Clock class="h-4 w-4" />
                </div>
                <div>
                  <div class="font-semibold text-slate-900">
                    {{ localeStore.isRtl ? 'ساعات العمل' : 'Business Hours (Asia/Riyadh)' }}
                  </div>
                  <div class="mt-0.5">
                    {{ localeStore.isRtl ? 'السبت – الخميس: 8:00 ص – 6:00 م' : 'Saturday – Thursday: 8:00 AM – 6:00 PM' }}
                  </div>
                </div>
              </div>
            </div>

            <a
              :href="`https://wa.me/${whatsapp}?text=${encodeURIComponent(`Hello ${brandShort} Jeddah, I would like to inquire about a project or materials.`)}`"
              target="_blank"
              rel="noopener noreferrer"
              class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-500"
            >
              <MessageCircle class="h-4 w-4" />
              <span>{{ localeStore.t.contactPage.whatsappCta }} (+966 55 842 0190)</span>
            </a>
          </div>

          <div class="rounded-2xl bg-[#0F172A] p-6 text-white">
            <div class="text-xs font-bold uppercase tracking-wider text-[#D4A14B]">
              {{ localeStore.isRtl ? 'ورشة التصنيع والمستودعات' : 'Fabrication Workshop & Yard' }}
            </div>
            <div class="mt-2 font-display text-lg font-bold">
              {{ localeStore.isRtl ? 'المنطقة الصناعية بالخمرة – جنوب جدة' : 'Al-Khamrah Industrial Zone, South Jeddah' }}
            </div>
            <p class="mt-2 text-xs leading-relaxed text-slate-300">
              {{
                localeStore.isRtl
                  ? 'مخصصة لأعمال الحديد والليزر، تجميع الألمنيوم، واستلام طلبات المشاريع الكبيرة.'
                  : 'Dedicated to structural steel fabrication, CNC laser gate cutting, Alupco aluminum assembly, and bulk logistics.'
              }}
            </p>
          </div>
        </div>

        <div class="lg:col-span-7">
          <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
            <div v-if="submittedRef" class="py-10 text-center">
              <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                <CheckCircle2 class="h-8 w-8" />
              </div>
              <h3 class="mt-4 font-display text-2xl font-bold text-slate-900">
                {{ localeStore.isRtl ? 'شكراً لتواصلك معنا' : 'Thank You for Reaching Out' }}
              </h3>
              <p class="mt-2 text-sm text-slate-600">
                {{
                  localeStore.isRtl
                    ? `تم تسجيل طلبك بنجاح برقم مرجعي #${submittedRef.id}. سيتواصل معك مهندس المبيعات في جدة قريباً.`
                    : `Your inquiry (#${submittedRef.id}) has been logged with our Jeddah team. We will respond within one business day.`
                }}
              </p>
              <button
                type="button"
                @click="submittedRef = null"
                class="mt-6 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white hover:bg-slate-800"
              >
                {{ localeStore.isRtl ? 'إرسال رسالة أخرى' : 'Send Another Inquiry' }}
              </button>
            </div>

            <form v-else @submit.prevent="handleSubmit" class="space-y-5">
              <div>
                <h2 class="font-display text-2xl font-bold text-slate-900">
                  {{ localeStore.isRtl ? 'أرسل استفسارك أو طلب التسعيرة' : 'Send an Inquiry or Consultation Request' }}
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                  {{
                    localeStore.isRtl
                      ? 'تُحفظ الطلبات مباشرة في نظام الشركة لمتابعة فورية.'
                      : 'All inquiries route directly into our operations database for rapid estimating.'
                  }}
                </p>
              </div>

              <div v-if="errorMessage" class="rounded-xl bg-red-50 p-3.5 text-xs font-medium text-red-700 ring-1 ring-red-200">
                {{ errorMessage }}
              </div>

              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                    {{ localeStore.isRtl ? 'الاسم الكامل *' : 'Full Name *' }}
                  </label>
                  <input
                    v-model="form.full_name"
                    type="text"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                  />
                </div>
                <div>
                  <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                    {{ localeStore.isRtl ? 'رقم الجوال *' : 'Phone / WhatsApp *' }}
                  </label>
                  <input
                    v-model="form.phone"
                    type="tel"
                    required
                    dir="ltr"
                    placeholder="+966 5X XXX XXXX"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                  />
                </div>
              </div>

              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                    {{ localeStore.isRtl ? 'الشركة أو الجهة' : 'Company / Organization' }}
                  </label>
                  <input
                    v-model="form.company_name"
                    type="text"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                  />
                </div>
                <div>
                  <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                    {{ localeStore.isRtl ? 'البريد الإلكتروني' : 'Email Address' }}
                  </label>
                  <input
                    v-model="form.email"
                    type="email"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                  />
                </div>
              </div>

              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                    {{ localeStore.isRtl ? 'نوع الطلب' : 'Inquiry Type' }}
                  </label>
                  <select
                    v-model="form.inquiry_type"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                  >
                    <option value="contact">General Inquiry</option>
                    <option value="quote">Material / Fabrication Quote</option>
                    <option value="consultation">Site Engineering Consultation</option>
                  </select>
                </div>
                <div>
                  <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                    {{ localeStore.isRtl ? 'القسم المختص' : 'Division Interest' }}
                  </label>
                  <select
                    v-model="form.service_interest"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                  >
                    <option value="Turnkey Construction">Turnkey Building Construction</option>
                    <option value="Renovation & Fit-Out">Renovation & Commercial Fit-Out</option>
                    <option value="Custom Workshop Fabrication">Custom Steel & Aluminum Fabrication</option>
                    <option value="Building Materials Supply">Building Materials Supply</option>
                  </select>
                </div>
              </div>

              <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                  {{ localeStore.isRtl ? 'تفاصيل المشروع أو المواد المطلوبة *' : 'Project Scope or Material List *' }}
                </label>
                <textarea
                  v-model="form.message"
                  rows="4"
                  required
                  placeholder="Tell us about your Jeddah site location, project timeline, or quantities needed..."
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#C28E3B] focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
                ></textarea>
              </div>

              <button
                type="submit"
                :disabled="submitting"
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#C28E3B] px-6 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#A5752A] disabled:opacity-60 sm:w-auto"
              >
                <Send class="h-4 w-4" />
                <span>{{ submitting ? localeStore.t.contactPage.sending : localeStore.t.contactPage.submitBtn }}</span>
              </button>
            </form>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
