import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

import HomeView from '@/views/public/HomeView.vue'
import ServicesView from '@/views/public/ServicesView.vue'
import ProjectsView from '@/views/public/ProjectsView.vue'
import CatalogView from '@/views/public/CatalogView.vue'
import ContactView from '@/views/public/ContactView.vue'
import LoginView from '@/views/auth/LoginView.vue'
import AdminDashboardView from '@/views/admin/AdminDashboardView.vue'
import AdminPurchaseOrdersView from '@/views/admin/AdminPurchaseOrdersView.vue'
import AdminInventoryView from '@/views/admin/AdminInventoryView.vue'
import AdminItemsView from '@/views/admin/AdminItemsView.vue'
import AdminReportsView from '@/views/admin/AdminReportsView.vue'
import ConstructionDashboardView from '@/views/construction/ConstructionDashboardView.vue'
import ConstructionPurchaseOrdersView from '@/views/construction/ConstructionPurchaseOrdersView.vue'
import ConstructionInventoryView from '@/views/construction/ConstructionInventoryView.vue'
import WorkshopDashboardView from '@/views/workshop/WorkshopDashboardView.vue'
import WorkshopPurchaseOrdersView from '@/views/workshop/WorkshopPurchaseOrdersView.vue'
import WorkshopInventoryView from '@/views/workshop/WorkshopInventoryView.vue'
import SalesDashboardView from '@/views/sales/SalesDashboardView.vue'
import SalesPurchaseOrdersView from '@/views/sales/SalesPurchaseOrdersView.vue'
import SalesInventoryView from '@/views/sales/SalesInventoryView.vue'
import SalesPosView from '@/views/sales/SalesPosView.vue'
import SalesInvoicesView from '@/views/sales/SalesInvoicesView.vue'
import UnauthorizedView from '@/views/erp/UnauthorizedView.vue'

const companyShort = window.__COMPANY_CONFIG__?.short_en || 'DEMO'

const routes = [
  {
    path: '/',
    name: 'home',
    component: HomeView,
    meta: { layout: 'public', title: `${companyShort} Construction & Trading | Jeddah` },
  },
  {
    path: '/services',
    name: 'services',
    component: ServicesView,
    meta: { layout: 'public', title: `Services | ${companyShort} Construction & Trading` },
  },
  {
    path: '/projects',
    name: 'projects',
    component: ProjectsView,
    meta: { layout: 'public', title: `Projects Showcase | ${companyShort} Construction & Trading` },
  },
  {
    path: '/catalog',
    name: 'catalog',
    component: CatalogView,
    meta: { layout: 'public', title: `Material Catalog | ${companyShort} Construction & Trading` },
  },
  {
    path: '/contact',
    name: 'contact',
    component: ContactView,
    meta: { layout: 'public', title: `Contact Us | ${companyShort} Construction & Trading` },
  },
  {
    path: '/portal',
    redirect: () => {
      const authStore = useAuthStore()
      return authStore.isAuthenticated ? authStore.dashboardRouteFor() : '/login'
    },
  },
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: { layout: 'auth', guestOnly: true, title: `Staff Portal Login | ${companyShort}` },
  },
  {
    path: '/erp',
    redirect: () => {
      const authStore = useAuthStore()
      return authStore.isAuthenticated ? authStore.dashboardRouteFor() : '/login'
    },
  },
  {
    path: '/erp/admin',
    name: 'erp.admin',
    component: AdminDashboardView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['admin_office'],
      title: `Admin Office | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/admin/purchase-orders',
    name: 'erp.admin.pos',
    component: AdminPurchaseOrdersView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['admin_office'],
      title: `PO Approval Queue | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/admin/inventory',
    name: 'erp.admin.inventory',
    component: AdminInventoryView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['admin_office'],
      title: `Multi-Section Inventory | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/admin/items',
    name: 'erp.admin.items',
    component: AdminItemsView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['admin_office'],
      title: `Manage Inventory Items | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/admin/invoices',
    name: 'erp.admin.invoices',
    component: SalesInvoicesView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['admin_office'],
      title: `Sales & ZATCA Invoices | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/admin/reports',
    name: 'erp.admin.reports',
    component: AdminReportsView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['admin_office'],
      title: `Admin Reports | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/construction',
    name: 'erp.construction',
    component: ConstructionDashboardView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['construction'],
      title: `Construction Section | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/construction/purchase-orders',
    name: 'erp.construction.pos',
    component: ConstructionPurchaseOrdersView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['construction'],
      title: `Site Purchase Orders | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/construction/inventory',
    name: 'erp.construction.inventory',
    component: ConstructionInventoryView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['construction'],
      title: `Site Inventory & Usage | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/workshop',
    name: 'erp.workshop',
    component: WorkshopDashboardView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['workshop'],
      title: `Workshop Section | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/workshop/purchase-orders',
    name: 'erp.workshop.pos',
    component: WorkshopPurchaseOrdersView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['workshop'],
      title: `Workshop Purchase Orders | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/workshop/inventory',
    name: 'erp.workshop.inventory',
    component: WorkshopInventoryView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['workshop'],
      title: `Workshop Inventory & Transfer | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/sales',
    name: 'erp.sales',
    component: SalesDashboardView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['sales'],
      title: `Sales & POS | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/sales/purchase-orders',
    name: 'erp.sales.purchase_orders',
    component: SalesPurchaseOrdersView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['sales'],
      title: `Restock Purchase Orders | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/sales/inventory',
    name: 'erp.sales.inventory',
    component: SalesInventoryView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['sales'],
      title: `Sales Store Inventory | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/sales/pos',
    name: 'erp.sales.pos',
    component: SalesPosView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['sales'],
      title: `POS & Tax Invoice Builder | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/sales/invoices',
    name: 'erp.sales.invoices',
    component: SalesInvoicesView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      allowedSections: ['sales'],
      title: `Issued Invoices | ${companyShort} ERP`,
    },
  },
  {
    path: '/erp/unauthorized',
    name: 'erp.unauthorized',
    component: UnauthorizedView,
    meta: {
      layout: 'erp',
      requiresAuth: true,
      title: `Access Restricted | ${companyShort} ERP`,
    },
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

router.beforeEach((to) => {
  const authStore = useAuthStore()

  if (to.meta?.requiresAuth && !authStore.isAuthenticated) {
    return { path: '/login', query: { redirect: to.fullPath } }
  }

  if (to.meta?.guestOnly && authStore.isAuthenticated) {
    return authStore.dashboardRouteFor()
  }

  if (to.meta?.allowedSections?.length && !authStore.hasSection(to.meta.allowedSections)) {
    return { path: '/erp/unauthorized', query: { attempted: to.fullPath } }
  }

  return true
})

router.afterEach((to) => {
  if (to.meta?.title) {
    document.title = to.meta.title
  }
})

export default router
