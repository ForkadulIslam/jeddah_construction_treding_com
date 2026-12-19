import { createRouter, createWebHistory } from 'vue-router'

import HomeView from '@/views/public/HomeView.vue'
import ServicesView from '@/views/public/ServicesView.vue'
import ProjectsView from '@/views/public/ProjectsView.vue'
import CatalogView from '@/views/public/CatalogView.vue'
import ContactView from '@/views/public/ContactView.vue'
import PortalPreviewView from '@/views/public/PortalPreviewView.vue'

const companyShort = window.__COMPANY_CONFIG__?.short_en || 'DEMO'

const routes = [
  {
    path: '/',
    name: 'home',
    component: HomeView,
    meta: { title: `${companyShort} Construction & Trading | Jeddah` },
  },
  {
    path: '/services',
    name: 'services',
    component: ServicesView,
    meta: { title: `Services | ${companyShort} Construction & Trading` },
  },
  {
    path: '/projects',
    name: 'projects',
    component: ProjectsView,
    meta: { title: `Projects Showcase | ${companyShort} Construction & Trading` },
  },
  {
    path: '/catalog',
    name: 'catalog',
    component: CatalogView,
    meta: { title: `Material Catalog | ${companyShort} Construction & Trading` },
  },
  {
    path: '/contact',
    name: 'contact',
    component: ContactView,
    meta: { title: `Contact Us | ${companyShort} Construction & Trading` },
  },
  {
    path: '/portal',
    name: 'portal',
    component: PortalPreviewView,
    meta: { title: `Operations ERP Portal | ${companyShort}` },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    return { top: 0, behavior: 'smooth' }
  },
})

router.afterEach((to) => {
  if (to.meta?.title) {
    document.title = to.meta.title
  }
})

export default router
