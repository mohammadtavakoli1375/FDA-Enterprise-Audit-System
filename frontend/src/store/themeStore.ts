import { create } from 'zustand'
import { persist, createJSONStorage } from 'zustand/middleware'

type Theme = 'light' | 'dark' | 'system'

interface ThemeState {
  // State
  theme: Theme
  actualTheme: 'light' | 'dark'
  
  // Actions
  setTheme: (theme: Theme) => void
  toggleTheme: () => void
  getSystemTheme: () => 'light' | 'dark'
  initializeTheme: () => void
}

export const useThemeStore = create<ThemeState>()(
  persist(
    (set, get) => ({
      // Initial state
      theme: 'system',
      actualTheme: 'light',

      // Set theme action
      setTheme: (theme: Theme) => {
        const systemTheme = get().getSystemTheme()
        const actualTheme = theme === 'system' ? systemTheme : theme
        
        set({ theme, actualTheme })
        
        // Apply theme to document
        if (typeof window !== 'undefined') {
          const root = document.documentElement
          root.classList.remove('light', 'dark')
          root.classList.add(actualTheme)
          
          // Update meta theme-color
          const metaThemeColor = document.querySelector('meta[name="theme-color"]')
          if (metaThemeColor) {
            metaThemeColor.setAttribute(
              'content',
              actualTheme === 'dark' ? '#0f172a' : '#ffffff'
            )
          }
        }
      },

      // Toggle theme action
      toggleTheme: () => {
        const { theme } = get()
        
        if (theme === 'light') {
          get().setTheme('dark')
        } else if (theme === 'dark') {
          get().setTheme('light')
        } else {
          // If system, toggle to opposite of current system theme
          const systemTheme = get().getSystemTheme()
          get().setTheme(systemTheme === 'light' ? 'dark' : 'light')
        }
      },

      // Get system theme
      getSystemTheme: () => {
        if (typeof window === 'undefined') {
          return 'light'
        }
        
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
      },

      // Initialize theme
      initializeTheme: () => {
        const { theme, setTheme } = get()
        setTheme(theme) // This will apply the theme to the document
      }
    }),
    {
      name: 'theme-storage',
      storage: createJSONStorage(() => localStorage),
      partialize: (state) => ({
        theme: state.theme
      }),
      onRehydrateStorage: () => (state) => {
        // Initialize theme after rehydration
        if (state) {
          state.initializeTheme()
        }
      }
    }
  )
)

// Listen for system theme changes
if (typeof window !== 'undefined') {
  const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)')
  
  const handleSystemThemeChange = (_e: MediaQueryListEvent) => {
    const { theme, setTheme } = useThemeStore.getState()
    
    // Only update if using system theme
    if (theme === 'system') {
      setTheme('system') // This will recalculate the actual theme
    }
  }
  
  // Modern browsers
  if (mediaQuery.addEventListener) {
    mediaQuery.addEventListener('change', handleSystemThemeChange)
  } else {
    // Legacy browsers
    mediaQuery.addListener(handleSystemThemeChange)
  }
}

// Helper functions
export const getCurrentTheme = () => {
  return useThemeStore.getState().actualTheme
}

export const getThemePreference = () => {
  return useThemeStore.getState().theme
}

export const isDarkMode = () => {
  return getCurrentTheme() === 'dark'
}

export const isLightMode = () => {
  return getCurrentTheme() === 'light'
}

export const isSystemTheme = () => {
  return getThemePreference() === 'system'
}