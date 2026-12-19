import { computed, ref } from 'vue'
import { defineStore } from 'pinia'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('demo_erp_user') || 'null'))
  const token = ref(localStorage.getItem('demo_erp_token') || null)

  const isAuthenticated = computed(() => Boolean(token.value && user.value))
  const section = computed(() => user.value?.section || null)

  function clearSession() {
    user.value = null
    token.value = null
    localStorage.removeItem('demo_erp_user')
    localStorage.removeItem('demo_erp_token')
  }

  return {
    user,
    token,
    isAuthenticated,
    section,
    clearSession,
  }
})
