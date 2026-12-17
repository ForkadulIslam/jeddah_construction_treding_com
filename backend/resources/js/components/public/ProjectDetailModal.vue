<script setup>
import { X, MapPin, Calendar, Maximize2, CheckCircle2, ArrowUpRight } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { usePublicCatalogStore } from '@/stores/publicCatalog'

defineProps({
  project: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['close'])
const localeStore = useLocaleStore()
const catalogStore = usePublicCatalogStore()

function requestSimilar() {
  emit('close')
  catalogStore.openQuoteModal(null)
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="project"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4 backdrop-blur-xs"
      @click.self="emit('close')"
    >
      <div class="relative max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="relative h-64 w-full overflow-hidden bg-slate-900 sm:h-72">
          <img
            :src="project.image_url || '/images/hero-jeddah.jpg'"
            :alt="localeStore.pick(project, 'name')"
            class="h-full w-full object-cover"
          />
          <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/20 to-transparent"></div>
          <button
            type="button"
            @click="emit('close')"
            class="absolute top-4 end-4 rounded-full bg-slate-950/60 p-2 text-white backdrop-blur-xs transition hover:bg-slate-950"
          >
            <X class="h-5 w-5" />
          </button>
          <div class="absolute bottom-4 start-6 end-6">
            <span
              class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide"
              :class="
                project.status === 'completed'
                  ? 'bg-emerald-500/90 text-white'
                  : 'bg-[#C28E3B] text-white'
              "
            >
              {{ project.status === 'completed' ? localeStore.t.projectsPage.completed : localeStore.t.projectsPage.ongoing }}
            </span>
            <h2 class="mt-2 font-display text-2xl font-bold text-white">
              {{ localeStore.pick(project, 'name') }}
            </h2>
          </div>
        </div>

        <div class="p-6">
          <div class="grid grid-cols-3 gap-3 rounded-xl bg-[#F8F6F2] p-4 text-sm">
            <div>
              <div class="flex items-center gap-1.5 text-xs text-slate-500">
                <MapPin class="h-3.5 w-3.5 text-[#C28E3B]" />
                <span>{{ localeStore.isRtl ? 'الموقع' : 'District' }}</span>
              </div>
              <div class="mt-1 font-semibold text-slate-900">{{ project.district || project.location }}</div>
            </div>
            <div>
              <div class="flex items-center gap-1.5 text-xs text-slate-500">
                <Maximize2 class="h-3.5 w-3.5 text-[#C28E3B]" />
                <span>{{ localeStore.isRtl ? 'المساحة' : 'Built Area' }}</span>
              </div>
              <div class="mt-1 font-semibold text-slate-900">{{ project.area_sqm?.toLocaleString() || '—' }} m²</div>
            </div>
            <div>
              <div class="flex items-center gap-1.5 text-xs text-slate-500">
                <Calendar class="h-3.5 w-3.5 text-[#C28E3B]" />
                <span>{{ localeStore.isRtl ? 'سنة التسليم' : 'Target / Year' }}</span>
              </div>
              <div class="mt-1 font-semibold text-slate-900">{{ project.completion_year || '2027' }}</div>
            </div>
          </div>

          <p class="mt-5 text-sm leading-relaxed text-slate-600">
            {{ localeStore.pick(project, 'summary') }}
          </p>

          <div v-if="project.highlights?.length" class="mt-5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
              {{ localeStore.isRtl ? 'أبرز المواصفات الهندسية' : 'Engineering & Fabrication Highlights' }}
            </h3>
            <div class="mt-2.5 flex flex-wrap gap-2">
              <span
                v-for="tag in project.highlights"
                :key="tag"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-800"
              >
                <CheckCircle2 class="h-3.5 w-3.5 text-emerald-600" />
                {{ tag }}
              </span>
            </div>
          </div>

          <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
            <div class="text-xs text-slate-500">
              {{ localeStore.isRtl ? 'القيمة التعاقدية التقديرية:' : 'Estimated Project Value:' }}
              <span class="font-bold text-slate-900">{{ localeStore.formatSar(project.budget) }} SAR</span>
            </div>
            <button
              type="button"
              @click="requestSimilar"
              class="inline-flex items-center gap-1.5 rounded-lg bg-[#C28E3B] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#A5752A]"
            >
              <span>{{ localeStore.isRtl ? 'اطلب مشروعاً مشابهاً' : 'Inquire About Similar Project' }}</span>
              <ArrowUpRight class="h-4 w-4" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>
