<script setup>
import { onMounted, ref } from 'vue'
import {
  ArrowRight,
  ArrowUpRight,
  Building2,
  Hammer,
  Store,
  ShieldCheck,
  CheckCircle2,
  MapPin,
  Package,
  Sparkles,
} from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { usePublicCatalogStore } from '@/stores/publicCatalog'
import ProjectDetailModal from '@/components/public/ProjectDetailModal.vue'

const localeStore = useLocaleStore()
const catalogStore = usePublicCatalogStore()
const activeProject = ref(null)

onMounted(() => {
  if (!catalogStore.overview) {
    catalogStore.fetchOverview()
  }
})

const operationalPillars = [
  {
    key: 'construction',
    icon: Building2,
    badge: '01',
    title_en: 'Construction Section',
    title_ar: 'قسم المقاولات والمواقع',
    desc_en:
      'Turnkey villas, commercial plazas, and structural civil works across Jeddah with real-time site material requisitioning.',
    desc_ar:
      'تنفيذ الفلل السكنية والمباني التجارية تسليم مفتاح في جدة مع إدارة مباشرة لطلبات المواد بالمواقع.',
    accent: 'bg-slate-900 text-amber-400',
  },
  {
    key: 'workshop',
    icon: Hammer,
    badge: '02',
    title_en: 'Workshop Fabrication',
    title_ar: 'ورشة التصنيع والحدادة',
    desc_en:
      '3,500 m² in-house facility crafting custom laser-cut steel gates, thermal-break aluminum windows, and bespoke carpentry.',
    desc_ar:
      'ورشة متكاملة بمساحة 3,500 م² لتصنيع البوابات الحديدية، قطاعات الألمنيوم العازلة، والأعمال الخشبية المخصصة.',
    accent: 'bg-[#C28E3B] text-white',
  },
  {
    key: 'sales',
    icon: Store,
    badge: '03',
    title_en: 'Sales & Trading Counter',
    title_ar: 'معرض ومبيعات المواد',
    desc_en:
      'Retail & B2B building materials counter supplying cement, Saudi Ceramics tiles, Jotun paints, and finished workshop goods.',
    desc_ar:
      'توريد مواد البناء لقطاع الأفراد والشركات شاملة الأسمنت وبورسلان الخزف السعودي ودهانات جوتن ومنتجات الورشة.',
    accent: 'bg-emerald-800 text-emerald-100',
  },
  {
    key: 'admin',
    icon: ShieldCheck,
    badge: '04',
    title_en: 'Central Admin & ZATCA',
    title_ar: 'الإدارة المركزية والفوترة',
    desc_en:
      'Unified purchase order approvals, multi-warehouse inventory control, and 15% VAT invoicing ready for ZATCA Phase 2.',
    desc_ar:
      'اعتماد مركزي لأوامر الشراء، رقابة مخزون الأقسام، وفوترة ضريبية 15% جاهزة للربط مع هيئة الزكاة والضريبة.',
    accent: 'bg-slate-800 text-sky-300',
  },
]
</script>

<template>
  <div>
    <!-- Hero Section -->
    <section class="relative overflow-hidden bg-[#090E1A] text-white arch-grid-dark">
      <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8 lg:py-20">
        <div class="lg:col-span-6">
          <div
            class="inline-flex items-center gap-2 rounded-full border border-[#D4A14B]/40 bg-[#C28E3B]/10 px-3.5 py-1.5 text-xs font-semibold text-[#E5BC73]"
          >
            <Sparkles class="h-3.5 w-3.5" />
            <span>{{ localeStore.t.hero.eyebrow }}</span>
          </div>

          <h1 class="mt-6 font-display text-4xl font-bold leading-[1.12] tracking-tight sm:text-5xl lg:text-6xl">
            {{ localeStore.t.hero.titleStart }}
            <span class="block text-[#D4A14B]">{{ localeStore.t.hero.titleHighlight }}</span>
          </h1>

          <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">
            {{ localeStore.t.hero.subtitle }}
          </p>

          <div class="mt-8 flex flex-wrap items-center gap-3.5">
            <RouterLink
              to="/catalog"
              class="inline-flex items-center gap-2 rounded-xl bg-[#C28E3B] px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-[#C28E3B]/25 transition hover:bg-[#D4A14B]"
            >
              <span>{{ localeStore.t.hero.ctaPrimary }}</span>
              <ArrowRight class="h-4 w-4" />
            </RouterLink>
            <RouterLink
              to="/projects"
              class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/5 px-6 py-3.5 text-sm font-semibold text-white backdrop-blur-xs transition hover:bg-white/10"
            >
              <span>{{ localeStore.t.hero.ctaSecondary }}</span>
              <ArrowUpRight class="h-4 w-4 text-[#D4A14B]" />
            </RouterLink>
          </div>

          <div class="mt-9 flex flex-wrap items-center gap-4 border-t border-white/10 pt-6 text-xs text-slate-300">
            <div class="flex items-center gap-2">
              <CheckCircle2 class="h-4 w-4 text-emerald-400" />
              <span>{{ localeStore.t.hero.badgeOne }}</span>
            </div>
            <div class="flex items-center gap-2">
              <CheckCircle2 class="h-4 w-4 text-[#D4A14B]" />
              <span>{{ localeStore.t.hero.badgeTwo }}</span>
            </div>
          </div>
        </div>

        <div class="relative lg:col-span-6">
          <div class="relative overflow-hidden rounded-2xl border border-white/15 bg-slate-900 shadow-2xl">
            <img
              src="/images/hero-jeddah.jpg"
              :alt="`${localeStore.t.brand} Turnkey Luxury Villa in Jeddah`"
              class="h-[360px] w-full object-cover sm:h-[440px] lg:h-[500px]"
            />
            <div class="absolute inset-0 bg-gradient-to-t from-[#090E1A]/90 via-transparent to-transparent"></div>

            <div class="absolute bottom-4 start-4 end-4 rounded-xl border border-white/15 bg-slate-950/80 p-4 backdrop-blur-md sm:bottom-6 sm:start-6 sm:end-6">
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#D4A14B]">
                    <MapPin class="h-3.5 w-3.5" />
                    <span>{{ localeStore.isRtl ? 'جدة • حي الروضة والشاطئ' : 'Jeddah • Al-Rawdah & Al-Shati' }}</span>
                  </div>
                  <div class="mt-1 font-display text-base font-bold text-white">
                    {{
                      localeStore.isRtl
                        ? 'تسليم متكامل للفلل والمجمعات التجارية'
                        : 'Turnkey Villa & Commercial Delivery'
                    }}
                  </div>
                </div>
                <button
                  type="button"
                  @click="catalogStore.openQuoteModal(null)"
                  class="rounded-lg bg-white px-3.5 py-2 text-xs font-bold text-slate-900 transition hover:bg-[#D4A14B] hover:text-white"
                >
                  {{ localeStore.t.nav.requestQuote }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Key Metrics Bar -->
    <section class="border-b border-slate-200 bg-white">
      <div class="mx-auto grid max-w-7xl grid-cols-2 divide-x divide-slate-100 px-4 sm:px-6 lg:grid-cols-4 lg:px-8">
        <div class="px-4 py-7 text-center sm:px-6">
          <div class="font-display text-3xl font-bold text-slate-900 sm:text-4xl">
            {{ catalogStore.overview?.stats?.years_experience ?? 18 }}+
          </div>
          <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-slate-500">
            {{ localeStore.t.stats.experience }}
          </div>
        </div>
        <div class="px-4 py-7 text-center sm:px-6">
          <div class="font-display text-3xl font-bold text-[#A5752A] sm:text-4xl">
            {{ catalogStore.overview?.stats?.completed_projects ?? 42 }}+
          </div>
          <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-slate-500">
            {{ localeStore.t.stats.completed }}
          </div>
        </div>
        <div class="px-4 py-7 text-center sm:px-6">
          <div class="font-display text-3xl font-bold text-slate-900 sm:text-4xl">
            {{ catalogStore.overview?.stats?.active_sites ?? 7 }}
          </div>
          <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-slate-500">
            {{ localeStore.t.stats.activeSites }}
          </div>
        </div>
        <div class="px-4 py-7 text-center sm:px-6">
          <div class="font-display text-3xl font-bold text-emerald-700 sm:text-4xl">
            {{ catalogStore.overview?.stats?.catalog_items ?? 7 }}
          </div>
          <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-slate-500">
            {{ localeStore.t.stats.catalogItems }}
          </div>
        </div>
      </div>
    </section>

    <!-- 4 Integrated Operational Pillars -->
    <section class="arch-grid-bg py-16 sm:py-20">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
          <span class="text-xs font-bold uppercase tracking-widest text-[#A5752A]">
            {{ localeStore.t.pillars.eyebrow }}
          </span>
          <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
            {{ localeStore.t.pillars.title }}
          </h2>
          <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
            {{ localeStore.t.pillars.subtitle }}
          </p>
        </div>

        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          <div
            v-for="pillar in operationalPillars"
            :key="pillar.key"
            class="group relative rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs transition duration-200 hover:-translate-y-1 hover:border-[#C28E3B]/50 hover:shadow-lg"
          >
            <div class="flex items-center justify-between">
              <div class="flex h-12 w-12 items-center justify-center rounded-xl" :class="pillar.accent">
                <component :is="pillar.icon" class="h-6 w-6" />
              </div>
              <span class="font-display text-sm font-bold text-slate-300">{{ pillar.badge }}</span>
            </div>
            <h3 class="mt-5 font-display text-lg font-bold text-slate-900">
              {{ localeStore.pick(pillar, 'title') }}
            </h3>
            <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
              {{ localeStore.pick(pillar, 'desc') }}
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- Workshop Fabrication Spotlight -->
    <section class="bg-white py-16 sm:py-20 border-y border-slate-200/80">
      <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
        <div class="lg:col-span-6">
          <div class="relative overflow-hidden rounded-2xl shadow-xl">
            <img
              src="/images/workshop-fabrication.jpg"
              :alt="`${localeStore.t.brand} Custom Steel & Aluminum Fabrication Workshop`"
              class="h-[340px] w-full object-cover sm:h-[420px]"
            />
            <div
              class="absolute bottom-4 start-4 rounded-lg bg-slate-950/85 px-3.5 py-2 text-xs font-semibold text-white backdrop-blur-xs"
            >
              {{ localeStore.isRtl ? 'ورشة الخمرة الصناعية • جدة' : 'Al-Khamrah Fabrication Facility • Jeddah' }}
            </div>
          </div>
        </div>

        <div class="lg:col-span-6">
          <span class="text-xs font-bold uppercase tracking-widest text-[#A5752A]">
            {{ localeStore.isRtl ? 'تصنيع داخلي بدون وسطاء' : 'In-House Manufacturing Advantage' }}
          </span>
          <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
            {{
              localeStore.isRtl
                ? 'تصنيع البوابات الحديدية وقطاعات الألمنيوم بأعلى دقة'
                : 'Custom Laser-Cut Steel & Thermal Aluminum Workshop'
            }}
          </h2>
          <p class="mt-4 text-sm leading-relaxed text-slate-600 sm:text-base">
            {{
              localeStore.isRtl
                ? 'تدير ورشتنا خطوط قص الليزر، اللحام الصناعي، وتجميع قطاعات الألمنيوم العازل للحرارة لتغذية مواقعنا مباشرة وبيع المنتجات الجاهزة لعملاء التجزئة.'
                : 'Our dedicated workshop manufactures structural metalwork, CNC laser-cut villa gates, and Alupco thermal-break windows — serving both our active construction sites and direct showroom customers.'
            }}
          </p>

          <ul class="mt-6 space-y-3 text-sm text-slate-700">
            <li class="flex items-center gap-2.5">
              <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600" />
              <span>{{ localeStore.isRtl ? 'بوابات فلل قص ليزر بطلاء إيبوكسي مقاوم للصدأ' : 'Laser-cut steel villa gates with anti-rust epoxy coating' }}</span>
            </li>
            <li class="flex items-center gap-2.5">
              <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600" />
              <span>{{ localeStore.isRtl ? 'قطاعات ألمنيوم عازل للحرارة مطابق لمواصفات SASO' : 'SASO-compliant thermal-break aluminum doors & curtain walls' }}</span>
            </li>
            <li class="flex items-center gap-2.5">
              <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600" />
              <span>{{ localeStore.isRtl ? 'تحويل الخامات إلى منتجات جاهزة بضمان المصنع' : 'Direct workshop-to-site and showroom finished goods delivery' }}</span>
            </li>
          </ul>

          <div class="mt-8 flex flex-wrap gap-3">
            <RouterLink
              to="/services"
              class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800"
            >
              <span>{{ localeStore.isRtl ? 'استكشف جميع الخدمات' : 'Explore All Services' }}</span>
              <ArrowRight class="h-4 w-4" />
            </RouterLink>
            <button
              type="button"
              @click="catalogStore.openQuoteModal(null)"
              class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-800 transition hover:bg-slate-50"
            >
              <span>{{ localeStore.isRtl ? 'اطلب تفصيل خاص' : 'Request Custom Fabrication' }}</span>
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Jeddah Projects -->
    <section class="py-16 sm:py-20">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
          <div>
            <span class="text-xs font-bold uppercase tracking-widest text-[#A5752A]">
              {{ localeStore.t.projectsPage.eyebrow }}
            </span>
            <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
              {{ localeStore.t.projectsPage.title }}
            </h2>
          </div>
          <RouterLink
            to="/projects"
            class="inline-flex items-center gap-1.5 text-sm font-bold text-[#A5752A] hover:text-slate-900"
          >
            <span>{{ localeStore.isRtl ? 'عرض كافة المشاريع' : 'View All Jeddah Projects' }}</span>
            <ArrowUpRight class="h-4 w-4" />
          </RouterLink>
        </div>

        <div class="mt-10 grid gap-6 md:grid-cols-3">
          <article
            v-for="project in catalogStore.overview?.featured_projects || []"
            :key="project.id"
            @click="activeProject = project"
            class="group cursor-pointer overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition duration-200 hover:-translate-y-1 hover:shadow-xl"
          >
            <div class="relative h-56 overflow-hidden bg-slate-200">
              <img
                :src="project.image_url || '/images/project-obhur-plaza.jpg'"
                :alt="localeStore.pick(project, 'name')"
                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
              />
              <div class="absolute top-3 start-3">
                <span
                  class="rounded-full px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-white shadow-xs"
                  :class="project.status === 'completed' ? 'bg-emerald-600' : 'bg-[#C28E3B]'"
                >
                  {{ project.status === 'completed' ? localeStore.t.projectsPage.completed : localeStore.t.projectsPage.ongoing }}
                </span>
              </div>
            </div>
            <div class="p-5">
              <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                <MapPin class="h-3.5 w-3.5 text-[#C28E3B]" />
                <span>{{ project.district || project.location }}</span>
                <span>•</span>
                <span>{{ project.area_sqm?.toLocaleString() }} m²</span>
              </div>
              <h3 class="mt-2 font-display text-lg font-bold text-slate-900 group-hover:text-[#A5752A]">
                {{ localeStore.pick(project, 'name') }}
              </h3>
              <p class="mt-2 line-clamp-2 text-sm text-slate-600">
                {{ localeStore.pick(project, 'summary') }}
              </p>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- Featured Sellable Catalog Preview -->
    <section class="bg-[#EFECE6] py-16 sm:py-20 border-t border-slate-200/80">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
          <div>
            <span class="text-xs font-bold uppercase tracking-widest text-[#A5752A]">
              {{ localeStore.t.catalogPage.eyebrow }}
            </span>
            <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
              {{ localeStore.t.catalogPage.title }}
            </h2>
          </div>
          <RouterLink
            to="/catalog"
            class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800"
          >
            <Package class="h-4 w-4 text-[#D4A14B]" />
            <span>{{ localeStore.isRtl ? 'فتح الكتالوج الكامل' : 'Open Full Catalog' }}</span>
          </RouterLink>
        </div>

        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          <div
            v-for="item in catalogStore.overview?.featured_products || []"
            :key="item.id"
            class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:shadow-md"
          >
            <div>
              <div class="flex items-center justify-between gap-2">
                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600">
                  {{ item.sku }}
                </span>
                <span
                  class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                  :class="item.in_stock ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                >
                  {{ item.in_stock ? localeStore.t.catalogPage.inStock : localeStore.t.catalogPage.lowStock }}
                </span>
              </div>
              <h3 class="mt-3 font-display text-base font-bold text-slate-900">
                {{ localeStore.pick(item, 'name') }}
              </h3>
              <p class="mt-1 text-xs text-slate-500">{{ item.brand }} • {{ item.category }}</p>
            </div>

            <div class="mt-5 border-t border-slate-100 pt-4">
              <div class="flex items-baseline justify-between">
                <div>
                  <span class="font-display text-xl font-bold text-slate-900">
                    {{ localeStore.formatSar(item.selling_price) }}
                  </span>
                  <span class="ms-1 text-xs font-semibold text-slate-500">SAR / {{ item.unit }}</span>
                </div>
              </div>
              <div class="mt-0.5 text-[11px] text-slate-500">
                {{ localeStore.t.catalogPage.inclVat }}: {{ localeStore.formatSar(item.price_with_vat) }} SAR
              </div>
              <button
                type="button"
                @click="catalogStore.openQuoteModal(item)"
                class="mt-3.5 w-full rounded-lg border border-[#C28E3B] bg-[#C28E3B]/10 py-2 text-xs font-bold text-[#A5752A] transition hover:bg-[#C28E3B] hover:text-white"
              >
                {{ localeStore.t.catalogPage.requestQuote }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Bottom CTA Banner -->
    <section class="bg-[#0F172A] py-14 text-white">
      <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-6 px-4 sm:px-6 lg:flex-row lg:items-center lg:px-8">
        <div>
          <h2 class="font-display text-2xl font-bold sm:text-3xl">
            {{
              localeStore.isRtl
                ? 'هل تخطط لمشروع بناء أو تحتاج توريد مواد في جدة؟'
                : 'Planning a Build or Bulk Material Order in Jeddah?'
            }}
          </h2>
          <p class="mt-2 text-sm text-slate-300">
            {{
              localeStore.isRtl
                ? 'احصل على تسعيرة شفافة بالريال السعودي وضريبة 15% مباشرة من فريقنا الهندسي.'
                : 'Receive transparent SAR quotations with 15% VAT breakdown directly from our engineering & sales desk.'
            }}
          </p>
        </div>
        <div class="flex flex-wrap gap-3">
          <button
            type="button"
            @click="catalogStore.openQuoteModal(null)"
            class="rounded-xl bg-[#C28E3B] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#D4A14B]"
          >
            {{ localeStore.t.nav.requestQuote }}
          </button>
          <RouterLink
            to="/contact"
            class="rounded-xl border border-white/20 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10"
          >
            {{ localeStore.t.nav.contact }}
          </RouterLink>
        </div>
      </div>
    </section>

    <ProjectDetailModal :project="activeProject" @close="activeProject = null" />
  </div>
</template>
