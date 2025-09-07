import api from './apiClient'
import type { LoginCredentials } from '@/types/auth'

export const authService = {
  async login(credentials: LoginCredentials) {
    const { data } = await api.post('/auth/login', credentials)
    // *** هماهنگ با پاسخ سرور ***
    return {
      token: data.token,
      user: data.user,
      expiresIn: data.expires_in
    }
  },
  

  
  async logout() {
    const { data } = await api.post('/auth/logout')
    return data
  }
}