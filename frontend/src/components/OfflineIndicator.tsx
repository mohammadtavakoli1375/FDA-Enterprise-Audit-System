import React, { useState, useEffect } from 'react'
import { WifiOff, Wifi } from 'lucide-react'
import { motion, AnimatePresence } from 'framer-motion'

interface OfflineIndicatorProps {
  className?: string
}

export const OfflineIndicator: React.FC<OfflineIndicatorProps> = ({ className }) => {
  const [isOnline, setIsOnline] = useState(navigator.onLine)
  const [showIndicator, setShowIndicator] = useState(false)
  const [wasOffline, setWasOffline] = useState(false)

  useEffect(() => {
    const handleOnline = () => {
      setIsOnline(true)
      
      if (wasOffline) {
        setShowIndicator(true)
        setWasOffline(false)
        
        // Hide the "back online" indicator after 3 seconds
        setTimeout(() => {
          setShowIndicator(false)
        }, 3000)
      }
    }

    const handleOffline = () => {
      setIsOnline(false)
      setShowIndicator(true)
      setWasOffline(true)
    }

    // Listen to browser online/offline events
    window.addEventListener('online', handleOnline)
    window.addEventListener('offline', handleOffline)

    // Listen to custom network status events from main.tsx
    const handleNetworkStatusChange = (event: CustomEvent) => {
      const { online } = event.detail
      
      if (online) {
        handleOnline()
      } else {
        handleOffline()
      }
    }

    window.addEventListener('network-status-change', handleNetworkStatusChange as EventListener)

    // Initial check
    if (!navigator.onLine) {
      setShowIndicator(true)
      setWasOffline(true)
    }

    return () => {
      window.removeEventListener('online', handleOnline)
      window.removeEventListener('offline', handleOffline)
      window.removeEventListener('network-status-change', handleNetworkStatusChange as EventListener)
    }
  }, [wasOffline])

  // Only show indicator when actually going offline or coming back online
  useEffect(() => {
    // Don't show indicator on initial load unless actually offline
    if (!navigator.onLine && !showIndicator) {
      setShowIndicator(true)
      setWasOffline(true)
    }
  }, [])

  const handleRetry = async () => {
    try {
      const response = await fetch('/favicon.ico', {
        method: 'HEAD',
        cache: 'no-cache'
      })
      
      if (response.ok) {
        setIsOnline(true)
        setShowIndicator(true)
        setWasOffline(false)
        setTimeout(() => setShowIndicator(false), 3000)
      }
    } catch (error) {
      // Still offline
      console.log('Still offline')
    }
  }

  if (!showIndicator) {
    return null
  }

  return (
    <AnimatePresence>
      <motion.div
        initial={{ opacity: 0, y: -100 }}
        animate={{ opacity: 1, y: 0 }}
        exit={{ opacity: 0, y: -100 }}
        transition={{ duration: 0.3, ease: 'easeOut' }}
        className={`fixed top-0 left-0 right-0 z-50 ${className}`}
      >
        <div className={`px-4 py-3 text-center text-sm font-medium ${
          isOnline 
            ? 'bg-success text-success-foreground' 
            : 'bg-warning text-warning-foreground'
        }`}>
          <div className="flex items-center justify-center gap-2 max-w-md mx-auto">
            {isOnline ? (
              <>
                <Wifi className="w-4 h-4" />
                <span>اتصال اینترنت برقرار شد</span>
              </>
            ) : (
              <>
                <WifiOff className="w-4 h-4" />
                <span>اتصال اینترنت قطع است</span>
                <button
                  onClick={handleRetry}
                  className="ms-2 px-2 py-1 bg-white/20 rounded text-xs hover:bg-white/30 transition-colors"
                >
                  تلاش مجدد
                </button>
              </>
            )}
          </div>
        </div>
      </motion.div>
    </AnimatePresence>
  )
}

// Hook for checking online status
export const useOnlineStatus = () => {
  const [isOnline, setIsOnline] = useState(navigator.onLine)

  useEffect(() => {
    const handleOnline = () => setIsOnline(true)
    const handleOffline = () => setIsOnline(false)

    window.addEventListener('online', handleOnline)
    window.addEventListener('offline', handleOffline)

    return () => {
      window.removeEventListener('online', handleOnline)
      window.removeEventListener('offline', handleOffline)
    }
  }, [])

  return isOnline
}

// Hook for network-aware data fetching
export const useNetworkAwareQuery = () => {
  const isOnline = useOnlineStatus()
  
  return {
    isOnline,
    shouldFetch: isOnline,
    refetchOnReconnect: true,
    staleTime: isOnline ? 5 * 60 * 1000 : Infinity, // 5 minutes when online, infinite when offline
  }
}

export default OfflineIndicator