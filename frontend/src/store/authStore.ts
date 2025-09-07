import { create } from 'zustand'
import { persist, createJSONStorage } from 'zustand/middleware'
import { authService } from '@/services/authService'

interface AuthState {
  user: any | null
  token: string | null
  isAuthenticated: boolean
  isLoading: boolean
  error: string | null
  login: (cred: { username: string; password: string }) => Promise<boolean>
  logout: () => void
  initializeAuth: () => void
  clearError: () => void     // ← اضافه شد
}

export const useAuthStore = create<AuthState>()(
  persist(
    (set) => ({
      user: null,
      token: null,
      isAuthenticated: false,
      isLoading: false,
      error: null,

      async login(cred) {
        set({ isLoading: true, error: null })   // ← ابتدا خطا را پاک کن
        try {
          const { token, user } = await authService.login(cred)
          localStorage.setItem('auth_token', token)
          set({ token, user, isAuthenticated: true })
          return true
        } catch (e: any) {
          set({ error: e?.message || 'Login failed' })
          return false
        } finally {
          set({ isLoading: false })
        }
      },

      logout() {
        localStorage.removeItem('auth_token')
        localStorage.removeItem('auth')
        localStorage.clear()
        set({ token: null, user: null, isAuthenticated: false, error: null, isLoading: false })
      },

      initializeAuth() {
        const token = localStorage.getItem('auth_token')
        
        if (token) {
          try {
            // بررسی انقضای توکن
            const payload = JSON.parse(atob(token.split('.')[1]))
            const isExpired = payload.exp && Date.now() >= payload.exp * 1000
            
            if (isExpired) {
              // توکن منقضی شده - پاک کردن
              localStorage.removeItem('auth_token')
              set({ token: null, user: null, isAuthenticated: false })
            } else {
              // توکن معتبر - بازیابی اطلاعات کاربر
              const user = {
                id: payload.user_id,
                username: payload.username,
                email: payload.email,
                role: payload.role,
                first_name: payload.first_name,
                last_name: payload.last_name
              }
              set({ token, user, isAuthenticated: true })
            }
          } catch (error) {
            // توکن نامعتبر - پاک کردن
            localStorage.removeItem('auth_token')
            set({ token: null, user: null, isAuthenticated: false })
          }
        } else {
          set({ token: null, user: null, isAuthenticated: false })
        }
      },

      clearError() {                         // ← پیاده‌سازی متد
        set({ error: null })
      },
    }),
    {
      name: 'auth',
      storage: createJSONStorage(() => localStorage),
      partialize: s => ({ token: s.token, user: s.user, isAuthenticated: s.isAuthenticated }),
    }
  )
)