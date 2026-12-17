<script setup>
import { Building2, Hammer, Paintbrush, PackageCheck, CheckCircle2, ArrowUpRight } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { usePublicCatalogStore } from '@/stores/publicCatalog'

const localeStore = useLocaleStore()
const catalogStore = usePublicCatalogStore()

const services = [
  {
    icon: Building2,
    tag_en: 'Construction Division',
    tag_ar: 'قسم المقاولات الإنشائية',
    title_en: 'Turnkey Building Construction',
    title_ar: 'تنفيذ المشاريع الإنشائية تسليم مفتاح',
    desc_en:
      'Complete structural, civil, MEP, and architectural execution for residential villas, apartment complexes, and commercial plazas across Jeddah.',
    desc_ar:
      'تنفيذ متكامل للأعمال الإنشائية والخرسانية والكهروميكانيكية والتشطيبات للفلل والمباني السكنية والتجارية في جدة.',
    image: '/images/hero-jeddah.jpg',
    bullets_en: [
      'Excavation, reinforced concrete & SABIC Hadeed structural steel',
      'Insulated concrete masonry & SASO thermal building envelopes',
      'Full MEP plumbing, electrical & HVAC coordination',
      'Dedicated site engineer & real-time PO material tracking',
    ],
    bullets_ar: [
      'أعمال الحفر والخرسانة المسلحة وحديد التسليح المعتمد',
      'البلوك المعزول والعزل الحراري المطابق للمواصفات السعودية',
      'تنفيذ كامل لأعمال السباكة الحرارية والكهرباء والتكييف',
      'مهندس موقع مخصص ومتابعة رقمية لتوريد المواد',
    ],
  },
  {
    icon: Paintbrush,
    tag_en: 'Renovation & Fit-Out',
    tag_ar: 'الترميم والتجهيز الداخلي',
    title_en: 'Architectural Renovation & Commercial Fit-Out',
    title_ar: 'ترميم المباني وتجهيز المعارض والمكاتب',
    desc_en:
      'Fast-track structural remodeling, facade modernization, porcelain flooring, interior coatings, and retail showroom build-outs.',
    desc_ar:
      'إعادة تأهيل وتحديث الواجهات، تركيب البورسلان، الدهانات المعمارية، وتجهيز المكاتب والمعارض التجارية.',
    image: '/images/project-alshati-villa.jpg',
    bullets_en: [
      'Structural modifications & facade limestone/sandstone cladding',
      'Saudi Ceramics porcelain tile & stone installation',
      'Jotun Fenomastic interior & weather-shield exterior finishes',
      'Minimal disruption scheduling for active Jeddah properties',
    ],
    bullets_ar: [
      'تعديلات إنشائية وتكسية واجهات بالحجر الطبيعي',
      'تركيب بلاط البورسلان والرخام بدقة عالية',
      'دهانات جوتن الداخلية والخارجية المقاومة للمناخ الساحلي',
      'جداول تنفيذ سريعة تحفظ استمرارية الأعمال',
    ],
  },
  {
    icon: Hammer,
    tag_en: 'In-House Workshop',
    tag_ar: 'ورشة التصنيع الخاصة',
    title_en: 'Custom Steel, Aluminum & Carpentry Fabrication',
    title_ar: 'تصنيع الحديد والألمنيوم والأعمال الخشبية المخصصة',
    desc_en:
      'Engineered in our 3,500 m² Jeddah workshop — from CNC laser-cut villa gates and Mashrabiya screens to thermal-break aluminum windows and doors.',
    desc_ar:
      'تصنيع مباشر في ورشتنا بجدة بمساحة 3,500 م² للبوابات الحديدية بقص الليزر وقطاعات الألمنيوم العازلة والأبواب.',
    image: '/images/workshop-fabrication.jpg',
    bullets_en: [
      'CNC laser-cut steel villa gates with epoxy anti-rust finish',
      'Alupco thermal-break aluminum profiles & double-glazed windows',
      'Heavy mild-steel pergolas, handrails, and warehouse structures',
      'Custom interior wood doors & architectural joinery',
    ],
    bullets_ar: [
      'بوابات فلل حديد قص ليزر بطلاء إيبوكسي مقاوم للرطوبة',
      'قطاعات ألمنيوم عازلة للحرارة وزجاج مزدوج',
      'مظلات وهياكل حديدية ودرابزين بتصاميم حديثة',
      'أبواب خشبية وتفاصيل ديكورية مخصصة',
    ],
  },
  {
    icon: PackageCheck,
    tag_en: 'Sales & Trading Counter',
    tag_ar: 'معرض ومبيعات المواد',
    title_en: 'B2B & Retail Building Materials Supply',
    title_ar: 'توريد مواد البناء والمنتجات المصنعة',
    desc_en:
      'Direct sales counter for contractors and homeowners stocking cement, masonry blocks, PPR piping, paints, tiles, and ready-to-install workshop gates.',
    desc_ar:
      'توفير مباشر لمواد البناء الأساسية والتشطيبات والمنتجات المصنعة مع فواتير ضريبية 15% فورية.',
    image: '/images/materials-showroom.jpg',
    bullets_en: [
      'Yanbu Cement, Saudi Ceramics, Jotun & Al-Koblan Thermopipe',
      'Walk-in B2C & corporate B2B invoicing with 15% VAT compliance',
      'Same-day Jeddah dispatch from our sales store warehouse',
      'Bulk contractor pricing & scheduled site replenishment',
    ],
    bullets_ar: [
      'أسمنت ينبع، الخزف السعودي، دهانات جوتن، ومواسير القبلان',
      'فواتير ضريبية للأفراد والشركات متوافقة مع الزكاة والدخل',
      'تجهيز وتوصيل سريع داخل جدة من مستودع المعرض',
      'أسعار خاصة للمقاولين وتوريد مجدول للمشاريع',
    ],
  },
]
</script>

<template>
  <div>
    <section class="bg-[#090E1A] py-16 text-white arch-grid-dark">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <span class="text-xs font-bold uppercase tracking-widest text-[#D4A14B]">
          {{ localeStore.t.servicesPage.eyebrow }}
        </span>
        <h1 class="mt-2 font-display text-3xl font-bold tracking-tight sm:text-5xl">
          {{ localeStore.t.servicesPage.title }}
        </h1>
        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
          {{ localeStore.t.servicesPage.subtitle }}
        </p>
      </div>
    </section>

    <section class="py-16 sm:py-20">
      <div class="mx-auto max-w-7xl space-y-12 px-4 sm:px-6 lg:px-8">
        <div
          v-for="(service, idx) in services"
          :key="service.title_en"
          class="grid items-center gap-8 overflow-hidden rounded-3xl border border-slate-200 bg-white p-6 shadow-xs lg:grid-cols-12 lg:p-8"
        >
          <div class="lg:col-span-5" :class="idx % 2 === 1 ? 'lg:order-2' : ''">
            <div class="overflow-hidden rounded-2xl bg-slate-100">
              <img
                :src="service.image"
                :alt="localeStore.pick(service, 'title')"
                class="h-64 w-full object-cover sm:h-80"
              />
            </div>
          </div>

          <div class="lg:col-span-7" :class="idx % 2 === 1 ? 'lg:order-1' : ''">
            <div class="inline-flex items-center gap-2 rounded-full bg-[#C28E3B]/10 px-3 py-1 text-xs font-bold text-[#A5752A]">
              <component :is="service.icon" class="h-3.5 w-3.5" />
              <span>{{ localeStore.pick(service, 'tag') }}</span>
            </div>

            <h2 class="mt-3 font-display text-2xl font-bold text-slate-900 sm:text-3xl">
              {{ localeStore.pick(service, 'title') }}
            </h2>

            <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
              {{ localeStore.pick(service, 'desc') }}
            </p>

            <ul class="mt-5 grid gap-2.5 sm:grid-cols-2">
              <li
                v-for="bullet in localeStore.isRtl ? service.bullets_ar : service.bullets_en"
                :key="bullet"
                class="flex items-start gap-2 text-sm text-slate-700"
              >
                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                <span>{{ bullet }}</span>
              </li>
            </ul>

            <div class="mt-7">
              <button
                type="button"
                @click="catalogStore.openQuoteModal(null)"
                class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#C28E3B]"
              >
                <span>{{ localeStore.t.nav.requestQuote }}</span>
                <ArrowUpRight class="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
