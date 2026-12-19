<script setup>
import { ref } from 'vue'
import { useRoute } from 'vue-router'
import { Languages, Menu, X, ArrowUpRight, ShieldCheck } from 'lucide-vue-next'
import { useLocaleStore } from '@/stores/locale'
import { usePublicCatalogStore } from '@/stores/publicCatalog'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const localeStore = useLocaleStore()
const catalogStore = usePublicCatalogStore()
const authStore = useAuthStore()
const mobileOpen = ref(false)

const navItems = [
  { name: 'home', path: '/' },
  { name: 'services', path: '/services' },
  { name: 'projects', path: '/projects' },
  { name: 'catalog', path: '/catalog' },
  { name: 'contact', path: '/contact' },
]

function isActive(path) {
  return route.path === path
}
</script>

<template>
  <header class="sticky top-0 z-40 border-b border-slate-900/10 bg-[#F8F6F2]/90 backdrop-blur-md">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
      <!-- Brand -->
      <RouterLink to="/" class="group flex items-center gap-3">
        <div
          class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#0F172A] text-[#D4A14B] shadow-sm transition-transform duration-200 group-hover:scale-105"
        >
          <svg viewBox="0 0 36 36" class="h-6 w-6 fill-none stroke-current" stroke-width="2.2">
            <path d="M6 29V11l12-6 12 6v18" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M12 29V17h12v12" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M18 5v24" stroke-linecap="round" />
          </svg>
        </div>
        <div class="leading-tight">
          <div class="font-display text-lg font-bold tracking-tight text-slate-900">
            {{ localeStore.t.brand }}
          </div>
          <div class="text-[11px] font-medium tracking-wide text-slate-500">
            {{ localeStore.t.brandSub }}
          </div>
        </div>
      </RouterLink>

      <!-- Desktop Navigation -->
      <nav class="hidden items-center gap-1 lg:flex">
        <RouterLink
          v-for="item in navItems"
          :key="item.name"
          :to="item.path"
          class="rounded-lg px-3.5 py-2 text-sm font-semibold transition-colors"
          :class="
            isActive(item.path)
              ? 'bg-slate-900 text-white'
              : 'text-slate-700 hover:bg-slate-900/5 hover:text-slate-900'
          "
        >
          {{ localeStore.t.nav[item.name] }}
        </RouterLink>
      </nav>

      <!-- Desktop Actions -->
      <div class="hidden items-center gap-2.5 lg:flex">
        <button
          type="button"
          @click="localeStore.toggleLocale"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-slate-400 hover:bg-slate-50"
          :aria-label="localeStore.locale === 'en' ? 'Switch to Arabic' : 'Switch to English'"
        >
          <Languages class="h-3.5 w-3.5 text-[#C28E3B]" />
          <span>{{ localeStore.locale === 'en' ? 'العربية' : 'EN' }}</span>
        </button>

        <RouterLink
          :to="authStore.isAuthenticated ? authStore.dashboardRouteFor() : '/login'"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-900/15 px-3 py-2 text-xs font-semibold text-slate-800 transition hover:bg-slate-900/5"
        >
          <ShieldCheck class="h-3.5 w-3.5 text-emerald-700" />
          <span>{{ authStore.isAuthenticated ? authStore.user.name.split(' ')[0] : localeStore.t.nav.portal }}</span>
        </RouterLink>

        <button
          type="button"
          @click="catalogStore.openQuoteModal(null)"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#C28E3B] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#A5752A]"
        >
          <span>{{ localeStore.t.nav.requestQuote }}</span>
          <ArrowUpRight class="h-4 w-4" />
        </button>
      </div>

      <!-- Mobile Controls -->
      <div class="flex items-center gap-2 lg:hidden">
        <button
          type="button"
          @click="localeStore.toggleLocale"
          class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700"
        >
          {{ localeStore.locale === 'en' ? 'عربي' : 'EN' }}
        </button>
        <button
          type="button"
          @click="mobileOpen = !mobileOpen"
          class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white p-2 text-slate-800"
          aria-label="Toggle Menu"
        >
          <X v-if="mobileOpen" class="h-5 w-5" />
          <Menu v-else class="h-5 w-5" />
        </button>
      </div>
    </div>

    <!-- Mobile Menu -->
    <div v-if="mobileOpen" class="border-t border-slate-200 bg-white px-4 py-4 lg:hidden">
      <div class="flex flex-col gap-1.5">
        <RouterLink
          v-for="item in navItems"
          :key="item.name"
          :to="item.path"
          @click="mobileOpen = false"
          class="rounded-lg px-3.5 py-2.5 text-sm font-semibold"
          :class="isActive(item.path) ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100'"
        >
          {{ localeStore.t.nav[item.name] }}
        </RouterLink>
        <RouterLink
          to="/portal"
          @click="mobileOpen = false"
          class="rounded-lg px-3.5 py-2.5 text-sm font-semibold text-emerald-800 hover:bg-emerald-50"
        >
          {{ localeStore.t.nav.portal }}
        </RouterLink>
        <button
          type="button"
          @click="mobileOpen = false; catalogStore.openQuoteModal(null)"
          class="mt-2 w-full rounded-lg bg-[#C28E3B] px-4 py-2.5 text-center text-sm font-semibold text-white"
        >
          {{ localeStore.t.nav.requestQuote }}
        </button>
      </div>
    </div>
  </header>
</template>
