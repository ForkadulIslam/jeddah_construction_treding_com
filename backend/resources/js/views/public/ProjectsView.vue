<script setup>
import { computed, onMounted, ref } from 'vue'
import { MapPin, Maximize2, Calendar, ArrowUpRight } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { usePublicCatalogStore } from '@/stores/publicCatalog'
import ProjectDetailModal from '@/components/public/ProjectDetailModal.vue'

const localeStore = useLocaleStore()
const catalogStore = usePublicCatalogStore()

const selectedStatus = ref('all')
const selectedCategory = ref('all')
const activeProject = ref(null)

onMounted(() => {
  if (!catalogStore.projects.length) {
    catalogStore.fetchProjects()
  }
})

const filteredProjects = computed(() => {
  return catalogStore.projects.filter((project) => {
    const matchStatus = selectedStatus.value === 'all' || project.status === selectedStatus.value
    const matchCategory = selectedCategory.value === 'all' || project.category === selectedCategory.value
    return matchStatus && matchCategory
  })
})

const statusTabs = [
  { id: 'all', labelKey: 'all' },
  { id: 'completed', labelKey: 'completed' },
  { id: 'ongoing', labelKey: 'ongoing' },
]

const categoryTabs = [
  { id: 'all', labelKey: 'all' },
  { id: 'residential', labelKey: 'residential' },
  { id: 'commercial', labelKey: 'commercial' },
  { id: 'industrial', labelKey: 'industrial' },
  { id: 'renovation', labelKey: 'renovation' },
]
</script>

<template>
  <div>
    <section class="bg-[#090E1A] py-16 text-white arch-grid-dark">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <span class="text-xs font-bold uppercase tracking-widest text-[#D4A14B]">
          {{ localeStore.t.projectsPage.eyebrow }}
        </span>
        <h1 class="mt-2 font-display text-3xl font-bold tracking-tight sm:text-5xl">
          {{ localeStore.t.projectsPage.title }}
        </h1>
        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
          {{ localeStore.t.projectsPage.subtitle }}
        </p>
      </div>
    </section>

    <section class="py-12 sm:py-16">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
          <div class="flex flex-wrap gap-2">
            <button
              v-for="tab in categoryTabs"
              :key="tab.id"
              type="button"
              @click="selectedCategory = tab.id"
              class="rounded-lg px-3.5 py-2 text-xs font-bold transition"
              :class="
                selectedCategory === tab.id
                  ? 'bg-slate-900 text-white'
                  : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
              "
            >
              {{ localeStore.t.projectsPage[tab.labelKey] }}
            </button>
          </div>

          <div class="flex flex-wrap gap-2">
            <button
              v-for="st in statusTabs"
              :key="st.id"
              type="button"
              @click="selectedStatus = st.id"
              class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
              :class="
                selectedStatus === st.id
                  ? 'border-[#C28E3B] bg-[#C28E3B]/15 text-[#A5752A]'
                  : 'border-slate-200 text-slate-600 hover:border-slate-300'
              "
            >
              {{ localeStore.t.projectsPage[st.labelKey] }}
            </button>
          </div>
        </div>

        <div v-if="catalogStore.loadingProjects" class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
          <div v-for="n in 6" :key="n" class="h-80 animate-pulse rounded-2xl bg-slate-200"></div>
        </div>

        <div v-else class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
          <article
            v-for="project in filteredProjects"
            :key="project.id"
            @click="activeProject = project"
            class="group cursor-pointer overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition duration-200 hover:-translate-y-1 hover:shadow-xl"
          >
            <div class="relative h-56 overflow-hidden bg-slate-100">
              <img
                :src="project.image_url || '/images/project-obhur-plaza.jpg'"
                :alt="localeStore.pick(project, 'name')"
                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent"></div>
              <div class="absolute top-3 start-3 flex items-center gap-2">
                <span
                  class="rounded-full px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-white"
                  :class="project.status === 'completed' ? 'bg-emerald-600' : 'bg-[#C28E3B]'"
                >
                  {{ project.status === 'completed' ? localeStore.t.projectsPage.completed : localeStore.t.projectsPage.ongoing }}
                </span>
                <span class="rounded-full bg-slate-950/75 px-2.5 py-1 text-[11px] font-semibold capitalize text-white">
                  {{ localeStore.t.projectsPage[project.category] || project.category }}
                </span>
              </div>
              <div class="absolute bottom-3 start-4 flex items-center gap-1.5 text-xs font-medium text-white">
                <MapPin class="h-3.5 w-3.5 text-[#D4A14B]" />
                <span>{{ project.district || project.location }}</span>
              </div>
            </div>

            <div class="p-5">
              <h2 class="font-display text-lg font-bold text-slate-900 group-hover:text-[#A5752A]">
                {{ localeStore.pick(project, 'name') }}
              </h2>
              <p class="mt-2 line-clamp-2 text-sm text-slate-600">
                {{ localeStore.pick(project, 'summary') }}
              </p>

              <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                <div class="flex items-center gap-3">
                  <span class="inline-flex items-center gap-1">
                    <Maximize2 class="h-3.5 w-3.5 text-slate-400" />
                    {{ project.area_sqm?.toLocaleString() }} m²
                  </span>
                  <span class="inline-flex items-center gap-1">
                    <Calendar class="h-3.5 w-3.5 text-slate-400" />
                    {{ project.completion_year }}
                  </span>
                </div>
                <span class="inline-flex items-center gap-1 font-bold text-[#A5752A]">
                  <span>{{ localeStore.isRtl ? 'التفاصيل' : 'Details' }}</span>
                  <ArrowUpRight class="h-3.5 w-3.5" />
                </span>
              </div>
            </div>
          </article>
        </div>
      </div>
    </section>

    <ProjectDetailModal :project="activeProject" @close="activeProject = null" />
  </div>
</template>
