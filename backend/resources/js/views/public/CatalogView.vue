<script setup>
import { computed, onMounted, ref } from 'vue'
import { Search, Package, Tag, CheckCircle2, AlertCircle, ArrowUpRight } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { usePublicCatalogStore } from '@/stores/publicCatalog'

const localeStore = useLocaleStore()
const catalogStore = usePublicCatalogStore()

const searchTerm = ref('')
const selectedCategory = ref('all')

onMounted(() => {
  if (!catalogStore.products.length) {
    catalogStore.fetchCatalog()
  }
})

const filteredProducts = computed(() => {
  const q = searchTerm.value.trim().toLowerCase()
  return catalogStore.products.filter((product) => {
    const matchCategory = selectedCategory.value === 'all' || product.category === selectedCategory.value
    if (!matchCategory) return false
    if (!q) return true
    return (
      product.name_en?.toLowerCase().includes(q) ||
      product.name_ar?.toLowerCase().includes(q) ||
      product.sku?.toLowerCase().includes(q) ||
      product.brand?.toLowerCase().includes(q) ||
      product.category?.toLowerCase().includes(q)
    )
  })
})

function formatSpecKey(key) {
  return key.replace(/_/g, ' ')
}
</script>

<template>
  <div>
    <section class="bg-[#090E1A] py-16 text-white arch-grid-dark">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <span class="text-xs font-bold uppercase tracking-widest text-[#D4A14B]">
          {{ localeStore.t.catalogPage.eyebrow }}
        </span>
        <h1 class="mt-2 font-display text-3xl font-bold tracking-tight sm:text-5xl">
          {{ localeStore.t.catalogPage.title }}
        </h1>
        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
          {{ localeStore.t.catalogPage.subtitle }}
        </p>
      </div>
    </section>

    <section class="py-12 sm:py-16">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 lg:flex-row lg:items-center lg:justify-between">
          <div class="relative w-full lg:max-w-sm">
            <Search class="pointer-events-none absolute top-1/2 start-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input
              v-model="searchTerm"
              type="search"
              :placeholder="localeStore.t.catalogPage.searchPlaceholder"
              class="w-full rounded-xl border border-slate-300 bg-[#F8F6F2] py-2.5 ps-10 pe-4 text-sm text-slate-900 focus:border-[#C28E3B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C28E3B]/20"
            />
          </div>

          <div class="flex flex-wrap gap-2">
            <button
              type="button"
              @click="selectedCategory = 'all'"
              class="rounded-lg px-3 py-1.5 text-xs font-bold transition"
              :class="
                selectedCategory === 'all'
                  ? 'bg-slate-900 text-white'
                  : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
              "
            >
              {{ localeStore.t.catalogPage.allCategories }}
            </button>
            <button
              v-for="cat in catalogStore.categories"
              :key="cat"
              type="button"
              @click="selectedCategory = cat"
              class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
              :class="
                selectedCategory === cat
                  ? 'bg-[#C28E3B] text-white'
                  : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
              "
            >
              {{ cat }}
            </button>
          </div>
        </div>

        <div v-if="catalogStore.loadingCatalog" class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <div v-for="n in 6" :key="n" class="h-96 animate-pulse rounded-2xl bg-slate-200"></div>
        </div>

        <div
          v-else-if="filteredProducts.length === 0"
          class="mt-10 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center"
        >
          <Package class="mx-auto h-10 w-10 text-slate-400" />
          <h3 class="mt-3 font-display text-lg font-bold text-slate-900">
            {{ localeStore.isRtl ? 'لم يتم العثور على منتجات مطابقة' : 'No Matching Products Found' }}
          </h3>
          <p class="mt-1 text-sm text-slate-500">
            {{ localeStore.isRtl ? 'جرب البحث بكلمات أخرى أو تصفح جميع الفئات.' : 'Try adjusting your search query or clearing the category filter.' }}
          </p>
        </div>

        <div v-else class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <article
            v-for="product in filteredProducts"
            :key="product.id"
            class="flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition duration-200 hover:-translate-y-0.5 hover:shadow-lg"
          >
            <div>
              <div class="relative h-44 overflow-hidden bg-slate-100">
                <img
                  :src="product.image_url || '/images/materials-showroom.jpg'"
                  :alt="localeStore.pick(product, 'name')"
                  class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent"></div>
                <div class="absolute top-3 start-3 flex items-center gap-2">
                  <span class="rounded-md bg-slate-950/80 px-2.5 py-1 font-mono text-[11px] font-semibold text-white">
                    {{ product.sku }}
                  </span>
                  <span
                    v-if="product.item_type === 'finished_good'"
                    class="rounded-md bg-[#C28E3B] px-2.5 py-1 text-[11px] font-bold text-white"
                  >
                    {{ localeStore.isRtl ? 'تصنيع الورشة' : 'Workshop Made' }}
                  </span>
                </div>
                <div class="absolute bottom-3 start-3 flex items-center gap-1.5 text-xs font-semibold text-white">
                  <Tag class="h-3.5 w-3.5 text-[#D4A14B]" />
                  <span>{{ product.category }}</span>
                </div>
              </div>

              <div class="p-5">
                <div class="flex items-center justify-between gap-2 text-xs">
                  <span class="font-semibold text-slate-500">{{ product.brand || `${localeStore.t.brand} Supply` }}</span>
                  <span
                    class="inline-flex items-center gap-1 font-semibold"
                    :class="product.in_stock ? 'text-emerald-700' : 'text-amber-700'"
                  >
                    <CheckCircle2 v-if="product.in_stock" class="h-3.5 w-3.5" />
                    <AlertCircle v-else class="h-3.5 w-3.5" />
                    <span>
                      {{ product.sales_stock }} {{ product.unit }} {{ localeStore.isRtl ? 'متوفر' : 'available' }}
                    </span>
                  </span>
                </div>

                <h2 class="mt-2 font-display text-lg font-bold text-slate-900">
                  {{ localeStore.pick(product, 'name') }}
                </h2>

                <div v-if="product.specifications" class="mt-3 flex flex-wrap gap-1.5">
                  <span
                    v-for="(val, key) in product.specifications"
                    :key="key"
                    class="rounded-md bg-[#F8F6F2] px-2 py-1 text-[11px] font-medium text-slate-700 ring-1 ring-slate-200/80"
                  >
                    <span class="text-slate-400 capitalize">{{ formatSpecKey(key) }}:</span>
                    {{ val }}
                  </span>
                </div>
              </div>
            </div>

            <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-4">
              <div class="flex items-end justify-between gap-3">
                <div>
                  <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    {{ localeStore.t.catalogPage.exclVat }}
                  </div>
                  <div class="font-display text-2xl font-bold text-slate-900">
                    {{ localeStore.formatSar(product.selling_price) }}
                    <span class="text-xs font-semibold text-slate-500">SAR / {{ product.unit }}</span>
                  </div>
                  <div class="text-xs font-medium text-emerald-700">
                    {{ localeStore.t.catalogPage.inclVat }}: {{ localeStore.formatSar(product.price_with_vat) }} SAR
                  </div>
                </div>

                <button
                  type="button"
                  @click="catalogStore.openQuoteModal(product)"
                  class="inline-flex items-center gap-1.5 rounded-xl bg-[#C28E3B] px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#A5752A]"
                >
                  <span>{{ localeStore.t.catalogPage.requestQuote }}</span>
                  <ArrowUpRight class="h-3.5 w-3.5" />
                </button>
              </div>
            </div>
          </article>
        </div>
      </div>
    </section>
  </div>
</template>
