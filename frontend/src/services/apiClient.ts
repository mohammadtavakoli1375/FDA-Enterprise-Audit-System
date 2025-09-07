import axios from 'axios'

const api = axios.create({
  baseURL: 'http://127.0.0.1:8000/api', // یکدست با بک‌اند
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token')
  if (token) {
    config.headers = config.headers || {}
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// Response interceptor برای مدیریت 401
api.interceptors.response.use(
  (response) => response,
  async (error) => {
    if (error.response?.status === 401) {
      // پاک کردن token و redirect به لاگین
      localStorage.removeItem('auth_token')
      localStorage.removeItem('auth')
      
      if (!window.location.pathname.includes('/login')) {
        window.location.href = '/login'
      }
    }
    
    return Promise.reject(error)
  }
)

export default api