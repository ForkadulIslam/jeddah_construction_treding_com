<script setup>
import PublicNavbar from '@/components/public/PublicNavbar.vue'
import PublicFooter from '@/components/public/PublicFooter.vue'
import QuoteRequestModal from '@/components/public/QuoteRequestModal.vue'
</script>

<template>
  <div class="min-h-screen flex flex-col bg-[#F8F6F2] text-slate-900">
    <PublicNavbar />
    <main class="flex-1">
      <RouterView />
    </main>
    <PublicFooter />
    <QuoteRequestModal />
  </div>
</template>
