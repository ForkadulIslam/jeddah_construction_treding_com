<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import PublicNavbar from '@/components/public/PublicNavbar.vue'
import PublicFooter from '@/components/public/PublicFooter.vue'
import QuoteRequestModal from '@/components/public/QuoteRequestModal.vue'
import ErpLayout from '@/layouts/ErpLayout.vue'

const route = useRoute()
const layout = computed(() => route.meta?.layout || 'public')
</script>

<template>
  <ErpLayout v-if="layout === 'erp'">
    <RouterView />
  </ErpLayout>

  <div v-else-if="layout === 'auth'" class="min-h-screen bg-[#090E1A]">
    <RouterView />
  </div>

  <div v-else class="min-h-screen flex flex-col bg-[#F8F6F2] text-slate-900">
    <PublicNavbar />
    <main class="flex-1">
      <RouterView />
    </main>
    <PublicFooter />
    <QuoteRequestModal />
  </div>
</template>
