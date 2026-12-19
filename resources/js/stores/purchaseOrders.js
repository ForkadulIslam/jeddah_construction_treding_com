import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const usePurchaseOrderStore = defineStore('purchaseOrders', () => {
  const orders = ref([])
  const counts = ref({
    all: 0,
    pending_approval: 0,
    approved: 0,
    received: 0,
    cancelled: 0,
  })
  const catalogProducts = ref([])
  const projects = ref([])
  const loading = ref(false)
  const loadingCatalog = ref(false)
  const submitting = ref(false)
  const error = ref(null)

  async function fetchOrders(filters = {}) {
    loading.value = true
    error.value = null
    try {
      const { data } = await api.get('/purchase-orders', { params: filters })
      if (data.success) {
        orders.value = data.data.purchase_orders || []
        counts.value = data.data.counts || counts.value
      }
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load purchase orders.'
    } finally {
      loading.value = false
    }
  }

  async function fetchCatalog() {
    loadingCatalog.value = true
    try {
      const { data } = await api.get('/purchase-orders/catalog')
      if (data.success) {
        catalogProducts.value = data.data.products || []
        projects.value = data.data.projects || []
      }
    } finally {
      loadingCatalog.value = false
    }
  }

  async function createOrder(payload) {
    submitting.value = true
    error.value = null
    try {
      const { data } = await api.post('/purchase-orders', payload)
      if (data.success) {
        await fetchOrders()
      }
      return data
    } catch (err) {
      const validationErrors = err.response?.data?.errors
      if (validationErrors) {
        error.value = Object.values(validationErrors).flat().join(' ')
      } else {
        error.value = err.response?.data?.message || 'Failed to create purchase order.'
      }
      throw err
    } finally {
      submitting.value = false
    }
  }

  async function reviewOrder(id, payload) {
    submitting.value = true
    error.value = null
    try {
      const { data } = await api.put(`/purchase-orders/${id}/review`, payload)
      if (data.success) {
        await fetchOrders()
      }
      return data
    } catch (err) {
      const validationErrors = err.response?.data?.errors
      if (validationErrors) {
        error.value = Object.values(validationErrors).flat().join(' ')
      } else {
        error.value = err.response?.data?.message || 'Failed to review purchase order.'
      }
      throw err
    } finally {
      submitting.value = false
    }
  }

  async function receiveOrder(id) {
    submitting.value = true
    error.value = null
    try {
      const { data } = await api.post(`/purchase-orders/${id}/receive`)
      if (data.success) {
        await fetchOrders()
      }
      return data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to mark goods as received.'
      throw err
    } finally {
      submitting.value = false
    }
  }

  return {
    orders,
    counts,
    catalogProducts,
    projects,
    loading,
    loadingCatalog,
    submitting,
    error,
    fetchOrders,
    fetchCatalog,
    createOrder,
    reviewOrder,
    receiveOrder,
  }
})
