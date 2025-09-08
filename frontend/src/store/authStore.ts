import { create } from 'zustand'
import { persist, createJSONStorage } from 'zustand/middleware'
import { authService } from '@/services/authService'

interface AuthState {
  user: any | null
  token: string | null
  isAuthenticated: boolean
  isLoading: boolean
  error: string | null
  login: (cred: { login: string; password: string }) => Promise<boolean>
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
          if (token) {
            localStorage.setItem('auth_token', token)
          }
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
        // بررسی وجود اطلاعات کاربر در localStorage
        const storedAuth = localStorage.getItem('auth')
        
        if (storedAuth) {
          try {
            const authData = JSON.parse(storedAuth)
            if (authData.state && authData.state.user && authData.state.isAuthenticated) {
              // بازیابی اطلاعات کاربر از localStorage
              set({ 
                user: authData.state.user, 
                token: authData.state.token, 
                isAuthenticated: true 
              })
            } else {
              set({ token: null, user: null, isAuthenticated: false })
            }
          } catch (error) {
            // داده نامعتبر - پاک کردن
            localStorage.removeItem('auth')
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