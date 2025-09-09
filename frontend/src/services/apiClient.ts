import axios from 'axios'

const api = axios.create({
  baseURL: 'http://127.0.0.1:8000/api',
  withCredentials: true, // استفاده از cookies
})

// Response interceptor برای مدیریت 401 و auto refresh
api.interceptors.response.use(
  (response) => response,
  async (error) => {
    const originalRequest = error.config
    
    if (error.response?.status === 401 && !originalRequest._retry) {
      originalRequest._retry = true
      
      try {
        // تلاش برای refresh token
        await axios.post('http://127.0.0.1:8000/api/auth/refresh.php', {}, {
          withCredentials: true
        })
        
        // retry original request
        return api(originalRequest)
      } catch (refreshError) {
        // refresh failed, redirect to login
        if (!window.location.pathname.includes('/login')) {
          window.location.href = '/auth/login'
        }
        return Promise.reject(refreshError)
      }
    }
    
    return Promise.reject(error)
  }
)

export default api