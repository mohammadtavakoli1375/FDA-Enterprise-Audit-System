import api from './apiClient'
import type { LoginCredentials } from '@/types/auth'

export const authService = {
  async login(credentials: LoginCredentials) {
    const { data } = await api.post('/auth/login', credentials)
    // *** هماهنگ با پاسخ جدید سرور ***
    if (!data.ok) {
      throw new Error(data.error || 'Login failed')
    }
    return {
      token: null, // JWT در حال حاضر پیاده‌سازی نشده
      user: data.user,
      expiresIn: 3600 // پیش‌فرض 1 ساعت
    }
  },
  

  
  async logout() {
    const { data } = await api.post('/auth/logout')
    return data
  }
}