import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const useInventoryStore = defineStore('inventory', () => {
  const warehouse = ref('all')
  const items = ref([])
  const summary = ref({
    total_skus: 0,
    total_units: 0,
    total_valuation_sar: 0,
    low_stock_count: 0,
  })
  const projects = ref([])
  const finishedGoods = ref([])
  const allProducts = ref([])
  const movements = ref([])

  const loading = ref(false)
  const loadingMovements = ref(false)
  const submitting = ref(false)
  const error = ref(null)

  async function fetchInventory(filters = {}) {
    loading.value = true
    error.value = null
    try {
      const { data } = await api.get('/inventory', { params: filters })
      if (data.success) {
        warehouse.value = data.data.warehouse
        items.value = data.data.inventories || []
        summary.value = data.data.summary || summary.value
        projects.value = data.data.projects || []
        finishedGoods.value = data.data.finished_goods || []
        allProducts.value = data.data.all_products || []
      }
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load inventory.'
    } finally {
      loading.value = false
    }
  }

  async function fetchMovements(filters = {}) {
    loadingMovements.value = true
    try {
      const { data } = await api.get('/inventory/movements', { params: filters })
      if (data.success) {
        movements.value = data.data.movements || []
      }
    } finally {
      loadingMovements.value = false
    }
  }

  async function consumeMaterial(payload) {
    submitting.value = true
    error.value = null
    try {
      const { data } = await api.post('/inventory/consume', payload)
      await Promise.all([fetchInventory(), fetchMovements()])
      return data
    } catch (err) {
      const validationErrors = err.response?.data?.errors
      error.value = validationErrors
        ? Object.values(validationErrors).flat().join(' ')
        : err.response?.data?.message || 'Failed to log consumption.'
      throw err
    } finally {
      submitting.value = false
    }
  }

  async function transferWorkshopFinishedGoods(payload) {
    submitting.value = true
    error.value = null
    try {
      const { data } = await api.post('/inventory/workshop-transfer', payload)
      await Promise.all([fetchInventory(), fetchMovements()])
      return data
    } catch (err) {
      const validationErrors = err.response?.data?.errors
      error.value = validationErrors
        ? Object.values(validationErrors).flat().join(' ')
        : err.response?.data?.message || 'Failed to complete workshop transfer.'
      throw err
    } finally {
      submitting.value = false
    }
  }

  async function adjustInventory(payload) {
    submitting.value = true
    error.value = null
    try {
      const { data } = await api.post('/inventory/adjust', payload)
      await Promise.all([fetchInventory(), fetchMovements()])
      return data
    } catch (err) {
      const validationErrors = err.response?.data?.errors
      error.value = validationErrors
        ? Object.values(validationErrors).flat().join(' ')
        : err.response?.data?.message || 'Failed to adjust inventory.'
      throw err
    } finally {
      submitting.value = false
    }
  }

  return {
    warehouse,
    items,
    summary,
    projects,
    finishedGoods,
    allProducts,
    movements,
    loading,
    loadingMovements,
    submitting,
    error,
    fetchInventory,
    fetchMovements,
    consumeMaterial,
    transferWorkshopFinishedGoods,
    adjustInventory,
  }
})
