import api from './apiClient'
import type { LoginCredentials } from '@/types/auth'

export const authService = {
  async login(credentials: LoginCredentials) {
    const { data } = await api.post('/auth/login.php', credentials)
    // *** هماهنگ با پاسخ جدید سرور ***
    if (!data.ok) {
      throw new Error(data.error || 'Login failed')
    }
    return {
      token: data.token,
      user: data.user,
      expiresIn: 3600
    }
  },
  

  
  async logout() {
    const { data } = await api.post('/auth/logout.php')
    return data
  }
}