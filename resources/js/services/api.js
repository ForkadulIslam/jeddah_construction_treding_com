import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api/v1',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
  timeout: 15000,
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('demo_erp_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status
    const requestUrl = error.config?.url || ''
    const isAuthEndpoint = requestUrl.includes('/auth/login') || requestUrl.includes('/auth/demo-login')

    if (status === 401 && !isAuthEndpoint) {
      localStorage.removeItem('demo_erp_token')
      localStorage.removeItem('demo_erp_user')
      if (window.location.pathname.startsWith('/erp')) {
        window.location.href = '/login'
      }
    }

    return Promise.reject(error)
  },
)

export default api
