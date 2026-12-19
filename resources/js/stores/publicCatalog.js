import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const usePublicCatalogStore = defineStore('publicCatalog', () => {
  const overview = ref(null)
  const projects = ref([])
  const products = ref([])
  const categories = ref([])
  const loadingOverview = ref(false)
  const loadingProjects = ref(false)
  const loadingCatalog = ref(false)
  const error = ref(null)

  const quoteModalOpen = ref(false)
  const selectedProduct = ref(null)

  async function fetchOverview() {
    loadingOverview.value = true
    error.value = null
    try {
      const { data } = await api.get('/public/overview')
      if (data.success) {
        overview.value = data.data
      }
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load company overview.'
    } finally {
      loadingOverview.value = false
    }
  }

  async function fetchProjects(filters = {}) {
    loadingProjects.value = true
    error.value = null
    try {
      const { data } = await api.get('/public/projects', { params: filters })
      if (data.success) {
        projects.value = data.data.projects || []
      }
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load projects.'
    } finally {
      loadingProjects.value = false
    }
  }

  async function fetchCatalog(filters = {}) {
    loadingCatalog.value = true
    error.value = null
    try {
      const { data } = await api.get('/public/catalog', { params: filters })
      if (data.success) {
        products.value = data.data.products || []
        categories.value = data.data.categories || []
      }
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load product catalog.'
    } finally {
      loadingCatalog.value = false
    }
  }

  async function submitInquiry(payload) {
    const { data } = await api.post('/public/inquiries', payload)
    return data
  }

  function openQuoteModal(product = null) {
    selectedProduct.value = product
    quoteModalOpen.value = true
  }

  function closeQuoteModal() {
    quoteModalOpen.value = false
    selectedProduct.value = null
  }

  return {
    overview,
    projects,
    products,
    categories,
    loadingOverview,
    loadingProjects,
    loadingCatalog,
    error,
    quoteModalOpen,
    selectedProduct,
    fetchOverview,
    fetchProjects,
    fetchCatalog,
    submitInquiry,
    openQuoteModal,
    closeQuoteModal,
  }
})
