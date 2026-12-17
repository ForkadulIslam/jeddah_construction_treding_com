<script setup>
import { MapPin, Phone, Mail, MessageCircle, Building2 } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'

const localeStore = useLocaleStore()
const company = window.__COMPANY_CONFIG__ || {}
const email = company.email || 'projects@demo-jeddah.sa'
const phone = company.phone || '+966 12 664 8920'
const whatsapp = company.whatsapp || '966558420190'
const crNumber = company.cr_number || '4030482910'
const vatNumber = company.vat_number || '310123456700003'
</script>

<template>
  <footer class="bg-[#090E1A] text-slate-300 arch-grid-dark border-t border-slate-800">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
      <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">
        <!-- Brand Column -->
        <div class="lg:col-span-1">
          <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#C28E3B]/15 text-[#D4A14B] ring-1 ring-[#C28E3B]/40">
              <Building2 class="h-5 w-5" />
            </div>
            <div>
              <div class="font-display text-lg font-bold text-white">
                {{ localeStore.t.brand }}
              </div>
              <div class="text-xs text-slate-400">{{ localeStore.t.brandSub }}</div>
            </div>
          </div>
          <p class="mt-4 text-sm leading-relaxed text-slate-400">
            {{ localeStore.t.footer.tagline }}
          </p>
          <div class="mt-4 inline-flex items-center gap-2 rounded-lg bg-white/5 px-3 py-1.5 text-xs text-slate-300 ring-1 ring-white/10">
            <span>CR: {{ crNumber }}</span>
            <span class="text-slate-600">|</span>
            <span>VAT: {{ vatNumber }}</span>
          </div>
        </div>

        <!-- Navigation -->
        <div>
          <h3 class="text-xs font-bold uppercase tracking-wider text-[#D4A14B]">
            {{ localeStore.t.footer.quickLinks }}
          </h3>
          <ul class="mt-4 space-y-2.5 text-sm">
            <li><RouterLink to="/" class="hover:text-white transition">{{ localeStore.t.nav.home }}</RouterLink></li>
            <li><RouterLink to="/services" class="hover:text-white transition">{{ localeStore.t.nav.services }}</RouterLink></li>
            <li><RouterLink to="/projects" class="hover:text-white transition">{{ localeStore.t.nav.projects }}</RouterLink></li>
            <li><RouterLink to="/catalog" class="hover:text-white transition">{{ localeStore.t.nav.catalog }}</RouterLink></li>
            <li><RouterLink to="/contact" class="hover:text-white transition">{{ localeStore.t.nav.contact }}</RouterLink></li>
          </ul>
        </div>

        <!-- Divisions -->
        <div>
          <h3 class="text-xs font-bold uppercase tracking-wider text-[#D4A14B]">
            {{ localeStore.t.footer.divisions }}
          </h3>
          <ul class="mt-4 space-y-2.5 text-sm text-slate-400">
            <li>{{ localeStore.isRtl ? 'قسم المقاولات والمواقع' : 'Construction & Site Engineering' }}</li>
            <li>{{ localeStore.isRtl ? 'ورشة تصنيع الحديد والألمنيوم' : 'Steel & Aluminum Workshop' }}</li>
            <li>{{ localeStore.isRtl ? 'معرض ومبيعات مواد البناء' : 'Building Materials Sales Counter' }}</li>
            <li>{{ localeStore.isRtl ? 'الإدارة المركزية والمشتريات' : 'Central Procurement & Admin Office' }}</li>
          </ul>
        </div>

        <!-- Jeddah Contact -->
        <div>
          <h3 class="text-xs font-bold uppercase tracking-wider text-[#D4A14B]">
            {{ localeStore.t.footer.headquarters }}
          </h3>
          <ul class="mt-4 space-y-3 text-sm">
            <li class="flex items-start gap-2.5">
              <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-[#D4A14B]" />
              <span>
                {{
                  localeStore.isRtl
                    ? company.address_ar || 'طريق الملك عبدالعزيز، حي الروضة، جدة 23434'
                    : company.address_en || 'King Abdulaziz Rd, Al-Rawdah District, Jeddah 23434'
                }}
              </span>
            </li>
            <li class="flex items-center gap-2.5">
              <Phone class="h-4 w-4 shrink-0 text-[#D4A14B]" />
              <a :href="`tel:${phone.replace(/\s+/g, '')}`" class="hover:text-white" dir="ltr">{{ phone }}</a>
            </li>
            <li class="flex items-center gap-2.5">
              <Mail class="h-4 w-4 shrink-0 text-[#D4A14B]" />
              <a :href="`mailto:${email}`" class="hover:text-white">{{ email }}</a>
            </li>
          </ul>
          <a
            :href="`https://wa.me/${whatsapp}`"
            target="_blank"
            rel="noopener noreferrer"
            class="mt-4 inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-500"
          >
            <MessageCircle class="h-4 w-4" />
            <span>{{ localeStore.t.contactPage.whatsappCta }}</span>
          </a>
        </div>
      </div>

      <div class="mt-12 flex flex-col items-center justify-between gap-4 border-t border-slate-800 pt-6 text-xs text-slate-500 sm:flex-row">
        <p>© {{ new Date().getFullYear() }} {{ localeStore.t.footer.rights }}</p>
        <p>Asia/Riyadh • SAR (15% VAT)</p>
      </div>
    </div>
  </footer>
</template>
