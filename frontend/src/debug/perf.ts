/**
 * Performance monitoring utilities for debugging
 */

/**
 * Observe long tasks that might block the main thread
 */
export function observeLongTasks() {
  try {
    if ('PerformanceObserver' in window) {
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) {
          console.log('🐢 Long task detected:', {
            name: entry.name,
            duration: `${entry.duration.toFixed(1)}ms`,
            startTime: `${entry.startTime.toFixed(1)}ms`
          })
        }
      }).observe({ type: 'longtask', buffered: true } as any)
    }
  } catch (error) {
    console.warn('Long task observer not supported:', error)
  }
}

/**
 * Log the largest assets by transfer size
 */
export function logLargestAssets(limit = 5) {
  try {
    const resources = performance.getEntriesByType('resource') as PerformanceResourceTiming[]
    const biggest = resources
      .filter(r => ['script', 'stylesheet', 'image', 'link', 'fetch', 'xmlhttprequest'].includes(r.initiatorType || ''))
      .sort((a, b) => (b.transferSize || 0) - (a.transferSize || 0))
      .slice(0, limit)

    if (biggest.length > 0) {
      console.log('📊 Largest Assets:')
      console.table(biggest.map(r => ({
        name: r.name.split('?')[0].split('/').pop() || r.name,
        type: r.initiatorType,
        transferKB: ((r.transferSize || 0) / 1024).toFixed(1),
        durationMS: r.duration.toFixed(1),
        url: r.name.length > 50 ? '...' + r.name.slice(-47) : r.name
      })))
    }
  } catch (error) {
    console.warn('Could not analyze assets:', error)
  }
}

/**
 * Monitor Core Web Vitals
 */
export function observeWebVitals() {
  try {
    // Largest Contentful Paint
    new PerformanceObserver((list) => {
      for (const entry of list.getEntries()) {
        console.log('🎯 LCP (Largest Contentful Paint):', {
          value: `${entry.startTime.toFixed(1)}ms`,
          element: (entry as any).element?.tagName || 'unknown'
        })
      }
    }).observe({ type: 'largest-contentful-paint', buffered: true })

    // First Input Delay
    new PerformanceObserver((list) => {
      for (const entry of list.getEntries()) {
        console.log('⚡ FID (First Input Delay):', {
          value: `${(entry as PerformanceEventTiming).processingStart - entry.startTime}ms`,
          inputType: (entry as any).target?.tagName || 'unknown'
        })
      }
    }).observe({ type: 'first-input', buffered: true })

    // Cumulative Layout Shift
    new PerformanceObserver((list) => {
      let clsValue = 0
      for (const entry of list.getEntries()) {
        if (!(entry as any).hadRecentInput) {
          clsValue += (entry as any).value
        }
      }
      if (clsValue > 0) {
        console.log('📐 CLS (Cumulative Layout Shift):', {
          value: clsValue.toFixed(4)
        })
      }
    }).observe({ type: 'layout-shift', buffered: true })
  } catch (error) {
    console.warn('Web Vitals observer not supported:', error)
  }
}

/**
 * Analyze loading performance
 */
export function analyzeLoadingPerformance() {
  window.addEventListener('load', () => {
    setTimeout(() => {
      const navigation = performance.getEntriesByType('navigation')[0] as PerformanceNavigationTiming
      
      if (navigation) {
        const metrics = {
          'DNS Lookup': navigation.domainLookupEnd - navigation.domainLookupStart,
          'TCP Connection': navigation.connectEnd - navigation.connectStart,
          'Request': navigation.responseStart - navigation.requestStart,
          'Response': navigation.responseEnd - navigation.responseStart,
          'DOM Processing': navigation.domContentLoadedEventStart - navigation.responseEnd,
          'Resource Loading': navigation.loadEventStart - navigation.domContentLoadedEventEnd
        }

        console.log('⏱️ Loading Performance Breakdown:')
        console.table(Object.entries(metrics).map(([name, value]) => ({
          Phase: name,
          Duration: `${Math.max(0, value).toFixed(1)}ms`
        })))

        // Identify bottlenecks
        const bottlenecks = Object.entries(metrics)
          .filter(([, value]) => value > 100)
          .sort(([, a], [, b]) => b - a)

        if (bottlenecks.length > 0) {
          console.warn('🚨 Performance Bottlenecks (>100ms):')
          bottlenecks.forEach(([name, value]) => {
            console.warn(`- ${name}: ${value.toFixed(1)}ms`)
          })
        }
      }
    }, 1000)
  })
}

/**
 * Initialize all performance monitoring
 */
export function initPerformanceMonitoring() {
  observeLongTasks()
  observeWebVitals()
  analyzeLoadingPerformance()
  
  // Log largest assets after page load
  setTimeout(() => logLargestAssets(), 5000)
}