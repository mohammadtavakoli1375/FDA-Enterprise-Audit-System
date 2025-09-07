import ReactDOM from 'react-dom/client'
import App from './App.tsx'
import './index.css'

// PWA Service Worker - only register in production
if ('serviceWorker' in navigator && import.meta.env.PROD) {
  navigator.serviceWorker.register('/sw.js', { scope: '/' })
    .then(registration => {
      console.log('SW registered:', registration)
    })
    .catch(error => {
      console.log('SW registration failed:', error)
    })
}

// Initialize PWA install functionality
import { initPWAInstall } from './utils/pwaInstall'
initPWAInstall()

// Performance monitoring in development (delayed to avoid blocking)
if (import.meta.env.DEV) {
  setTimeout(() => {
    import('./debug/perf').then(perf => {
      perf.initPerformanceMonitoring()
    })
  }, 2000) // Delay 2 seconds to avoid blocking initial render
}

// Handle online/offline status
window.addEventListener('online', () => {
  window.dispatchEvent(new CustomEvent('network-status-change', { 
    detail: { online: true } 
  }))
})

window.addEventListener('offline', () => {
  window.dispatchEvent(new CustomEvent('network-status-change', { 
    detail: { online: false } 
  }))
})

// Performance monitoring (optimized to avoid blocking)
if (typeof window !== 'undefined' && import.meta.env.DEV) {
  // Delay performance monitoring to avoid blocking initial render
  setTimeout(() => {
    if ('PerformanceObserver' in window) {
      try {
        // Monitor paint events
        const paintObserver = new PerformanceObserver((list) => {
          for (const entry of list.getEntries()) {
            console.log(`🎨 ${entry.name}:`, `${Math.round(entry.startTime)}ms`)
          }
        })
        paintObserver.observe({ type: 'paint', buffered: true })
        
        // Monitor long tasks (blocking main thread) - throttled
        let lastLongTaskLog = 0
        const longtaskObserver = new PerformanceObserver((list) => {
          const now = Date.now()
          if (now - lastLongTaskLog > 1000) { // Throttle to once per second
            for (const entry of list.getEntries()) {
              console.log('🐢 [longtask]:', `${entry.duration.toFixed(1)}ms`, 'at', `${entry.startTime.toFixed(1)}ms`)
            }
            lastLongTaskLog = now
          }
        })
        longtaskObserver.observe({ type: 'longtask', buffered: true } as any)
        
        // Monitor Largest Contentful Paint
        const lcpObserver = new PerformanceObserver((list) => {
          for (const entry of list.getEntries()) {
            console.log('🎯 LCP (Largest Contentful Paint):', `${Math.round(entry.startTime)}ms`)
          }
        })
        lcpObserver.observe({ type: 'largest-contentful-paint', buffered: true })
        
      } catch (error) {
        console.warn('PerformanceObserver not fully supported:', error)
      }
    }
  }, 1000) // Delay 1 second
}

// Basic performance metrics
window.addEventListener('load', () => {
    setTimeout(() => {
      const [nav] = performance.getEntriesByType('navigation') as PerformanceNavigationTiming[]
      
      if (nav) {
        const domContentLoaded = Math.round(nav.domContentLoadedEventEnd - nav.startTime)
        
        // Try to get paint metrics
        const firstPaintEntry = performance.getEntriesByName('first-paint')[0]
        const firstContentfulPaintEntry = performance.getEntriesByName('first-contentful-paint')[0]
        
        const firstPaint = firstPaintEntry ? Math.round(firstPaintEntry.startTime) : 'n/a'
        const firstContentfulPaint = firstContentfulPaintEntry ? Math.round(firstContentfulPaintEntry.startTime) : 'n/a'
        
        console.log('📊 Performance Summary:', {
          domContentLoaded: `${Math.max(0, domContentLoaded)}ms`,
          firstPaint: typeof firstPaint === 'number' ? `${firstPaint}ms` : firstPaint,
          firstContentfulPaint: typeof firstContentfulPaint === 'number' ? `${firstContentfulPaint}ms` : firstContentfulPaint
        })
        
        // Note: loadTime is less important for UX than FCP/LCP
        if (import.meta.env.DEV) {
          const loadTime = Math.round(nav.loadEventEnd - nav.startTime)
          console.log('ℹ️ Load Event (less important for UX):', `${Math.max(0, loadTime)}ms`)
        }
      }
    }, 100)
  })

// Error handling
window.addEventListener('error', (event) => {
  console.error('Global error:', event.error)
  // Send to error tracking service if needed
  // errorTracking.captureException(event.error)
})

window.addEventListener('unhandledrejection', (event) => {
  console.error('Unhandled promise rejection:', event.reason)
  // Send to error tracking service if needed
  // errorTracking.captureException(event.reason)
})

// Render the app
ReactDOM.createRoot(document.getElementById('root')!).render(
  <App />
)