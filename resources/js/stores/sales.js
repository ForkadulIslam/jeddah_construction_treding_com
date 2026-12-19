import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

export const useSalesStore = defineStore('sales', () => {
  const catalog = ref([])
  const invoices = ref([])
  const summary = ref({
    total_invoices: 0,
    total_subtotal: 0,
    total_vat: 0,
    total_revenue: 0,
  })
  const cart = ref([])
  const invoiceType = ref('simplified_b2c')
  const customerName = ref('Walk-in Customer')
  const customerVatNumber = ref('')

  const loadingCatalog = ref(false)
  const loadingInvoices = ref(false)
  const submitting = ref(false)
  const error = ref(null)

  const cartSubtotal = computed(() =>
    cart.value.reduce((sum, line) => sum + Number(line.quantity || 0) * Number(line.selling_price || 0), 0),
  )

  const cartVat = computed(() =>
    cart.value.reduce((sum, line) => {
      const net = Number(line.quantity || 0) * Number(line.selling_price || 0)
      return sum + net * (Number(line.tax_rate || 15) / 100)
    }, 0),
  )

  const cartTotal = computed(() => cartSubtotal.value + cartVat.value)

  async function fetchCatalog() {
    loadingCatalog.value = true
    error.value = null
    try {
      const { data } = await api.get('/sales/catalog')
      if (data.success) {
        catalog.value = data.data.products || []
      }
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load sellable catalog.'
    } finally {
      loadingCatalog.value = false
    }
  }

  async function fetchInvoices(filters = {}) {
    loadingInvoices.value = true
    error.value = null
    try {
      const { data } = await api.get('/sales/invoices', { params: filters })
      if (data.success) {
        invoices.value = data.data.invoices || []
        summary.value = data.data.summary || summary.value
      }
    } catch (err) {
      error.value = err.response?.data?.message || 'Unable to load invoices.'
    } finally {
      loadingInvoices.value = false
    }
  }

  function addToCart(product) {
    if (Number(product.available_qty) <= 0) return
    const existing = cart.value.find((line) => line.product_id === product.id)
    if (existing) {
      if (existing.quantity < Number(product.available_qty)) {
        existing.quantity += 1
      }
      return
    }
    cart.value.push({
      product_id: product.id,
      sku: product.sku,
      name_en: product.name_en,
      name_ar: product.name_ar,
      unit: product.unit,
      selling_price: Number(product.selling_price),
      tax_rate: Number(product.tax_rate || 15),
      available_qty: Number(product.available_qty),
      quantity: 1,
    })
  }

  function updateCartQty(productId, qty) {
    const line = cart.value.find((item) => item.product_id === productId)
    if (!line) return
    const parsed = Math.max(0.01, Math.min(Number(qty || 1), line.available_qty))
    line.quantity = parsed
  }

  function removeFromCart(productId) {
    cart.value = cart.value.filter((item) => item.product_id !== productId)
  }

  function clearCart() {
    cart.value = []
    customerVatNumber.value = ''
    customerName.value = invoiceType.value === 'simplified_b2c' ? 'Walk-in Customer' : ''
  }

  function setInvoiceType(type) {
    invoiceType.value = type
    if (type === 'simplified_b2c') {
      customerVatNumber.value = ''
      if (!customerName.value.trim()) {
        customerName.value = 'Walk-in Customer'
      }
    } else if (customerName.value === 'Walk-in Customer') {
      customerName.value = ''
    }
  }

  async function submitInvoice() {
    submitting.value = true
    error.value = null
    try {
      const payload = {
        invoice_type: invoiceType.value,
        customer_name: customerName.value.trim(),
        customer_vat_number: invoiceType.value === 'standard_b2b' ? customerVatNumber.value.trim() : null,
        items: cart.value.map((line) => ({
          product_id: line.product_id,
          quantity: Number(line.quantity),
        })),
      }
      const { data } = await api.post('/sales/invoices', payload)
      clearCart()
      await Promise.all([fetchCatalog(), fetchInvoices()])
      return data
    } catch (err) {
      const validationErrors = err.response?.data?.errors
      error.value = validationErrors
        ? Object.values(validationErrors).flat().join(' ')
        : err.response?.data?.message || 'Unable to generate invoice.'
      throw err
    } finally {
      submitting.value = false
    }
  }

  async function reverifyZatca(invoiceId) {
    const { data } = await api.post(`/sales/invoices/${invoiceId}/reverify-zatca`)
    await fetchInvoices()
    return data
  }

  return {
    catalog,
    invoices,
    summary,
    cart,
    invoiceType,
    customerName,
    customerVatNumber,
    loadingCatalog,
    loadingInvoices,
    submitting,
    error,
    cartSubtotal,
    cartVat,
    cartTotal,
    fetchCatalog,
    fetchInvoices,
    addToCart,
    updateCartQty,
    removeFromCart,
    clearCart,
    setInvoiceType,
    submitInvoice,
    reverifyZatca,
  }
})
