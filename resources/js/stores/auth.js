import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'

const SECTION_ROUTES = {
  admin_office: '/erp/admin',
  construction: '/erp/construction',
  workshop: '/erp/workshop',
  sales: '/erp/sales',
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('demo_erp_user') || 'null'))
  const token = ref(localStorage.getItem('demo_erp_token') || null)
  const demoRoles = ref([])
  const demoEnabled = ref(true)
  const loading = ref(false)
  const error = ref(null)

  const isAuthenticated = computed(() => Boolean(token.value && user.value))
  const section = computed(() => user.value?.section || null)
  const permissions = computed(() => user.value?.permissions || [])

  function dashboardRouteFor(targetSection = section.value) {
    return SECTION_ROUTES[targetSection] || '/login'
  }

  function hasSection(allowedSections = []) {
    if (!allowedSections.length) return true
    return allowedSections.includes(section.value)
  }

  function hasPermission(permission) {
    return permissions.value.includes(permission)
  }

  function setSession(payload) {
    token.value = payload.access_token
    user.value = payload.user
    localStorage.setItem('demo_erp_token', payload.access_token)
    localStorage.setItem('demo_erp_user', JSON.stringify(payload.user))
  }

  function clearSession() {
    user.value = null
    token.value = null
    localStorage.removeItem('demo_erp_user')
    localStorage.removeItem('demo_erp_token')
  }

  async function fetchDemoRoles() {
    try {
      const { data } = await api.get('/auth/demo-roles')
      if (data.success) {
        demoEnabled.value = Boolean(data.data.enabled)
        demoRoles.value = data.data.roles || []
      }
    } catch {
      demoRoles.value = []
    }
  }

  async function login(email, password) {
    loading.value = true
    error.value = null
    try {
      const { data } = await api.post('/auth/login', { email, password })
      if (data.success) {
        setSession(data.data)
        return data.data.user
      }
      throw new Error(data.message || 'Login failed')
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Invalid credentials.'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function demoLogin(targetSection) {
    loading.value = true
    error.value = null
    try {
      const { data } = await api.post('/auth/demo-login', { section: targetSection })
      if (data.success) {
        setSession(data.data)
        return data.data.user
      }
      throw new Error(data.message || 'Demo login failed')
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Unable to switch role.'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function fetchMe() {
    if (!token.value) return null
    try {
      const { data } = await api.get('/auth/me')
      if (data.success && data.data.user) {
        user.value = data.data.user
        localStorage.setItem('demo_erp_user', JSON.stringify(data.data.user))
        if (data.data.demo_accounts) {
          demoRoles.value = data.data.demo_accounts
        }
        return data.data.user
      }
    } catch {
      clearSession()
    }
    return null
  }

  async function logout() {
    try {
      if (token.value) {
        await api.post('/auth/logout')
      }
    } catch {
      // Ignore network/token-expiry errors during logout
    } finally {
      clearSession()
    }
  }

  return {
    user,
    token,
    demoRoles,
    demoEnabled,
    loading,
    error,
    isAuthenticated,
    section,
    permissions,
    dashboardRouteFor,
    hasSection,
    hasPermission,
    clearSession,
    fetchDemoRoles,
    login,
    demoLogin,
    fetchMe,
    logout,
  }
})
