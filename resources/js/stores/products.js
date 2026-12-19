import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const useProductStore = defineStore('products', () => {
  const products = ref([])
  const categories = ref([])
  const loading = ref(false)
  const submitting = ref(false)
  const error = ref(null)

  async function fetchProducts(filters = {}) {
    loading.value = true
    error.value = null
    try {
      const { data } = await api.get('/products', { params: filters })
      if (data.success) {
        products.value = data.data.products || []
        categories.value = data.data.categories || []
      }
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load inventory items.'
    } finally {
      loading.value = false
    }
  }

  async function createProduct(payload) {
    submitting.value = true
    error.value = null
    try {
      const { data } = await api.post('/products', payload)
      await fetchProducts()
      return data
    } catch (err) {
      const validationErrors = err.response?.data?.errors
      error.value = validationErrors
        ? Object.values(validationErrors).flat().join(' ')
        : err.response?.data?.message || 'Unable to create inventory item.'
      throw err
    } finally {
      submitting.value = false
    }
  }

  async function updateProduct(id, payload) {
    submitting.value = true
    error.value = null
    try {
      const { data } = await api.put(`/products/${id}`, payload)
      await fetchProducts()
      return data
    } catch (err) {
      const validationErrors = err.response?.data?.errors
      error.value = validationErrors
        ? Object.values(validationErrors).flat().join(' ')
        : err.response?.data?.message || 'Unable to update inventory item.'
      throw err
    } finally {
      submitting.value = false
    }
  }

  return {
    products,
    categories,
    loading,
    submitting,
    error,
    fetchProducts,
    createProduct,
    updateProduct,
  }
})
