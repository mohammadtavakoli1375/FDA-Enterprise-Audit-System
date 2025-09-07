import React, { useState, useEffect } from 'react'
import { X, Download, Smartphone } from 'lucide-react'
import { motion, AnimatePresence } from 'framer-motion'

interface PWAInstallPromptProps {
  className?: string
}

export const PWAInstallPrompt: React.FC<PWAInstallPromptProps> = ({ className }) => {
  const [showPrompt, setShowPrompt] = useState(false)
  const [, setDeferredPrompt] = useState<any>(null)
  const [isInstalled, setIsInstalled] = useState(false)
  const [isIOS, setIsIOS] = useState(false)
  const [isStandalone, setIsStandalone] = useState(false)

  useEffect(() => {
    // Check if app is already installed
    const checkInstallation = () => {
      const standalone = window.matchMedia('(display-mode: standalone)').matches
      const iOS = /iPad|iPhone|iPod/.test(navigator.userAgent)
      const isInStandaloneMode = (window.navigator as any).standalone === true
      
      setIsStandalone(standalone || isInStandaloneMode)
      setIsIOS(iOS)
      setIsInstalled(standalone || isInStandaloneMode)
    }

    checkInstallation()

    // Listen for beforeinstallprompt event
    const handleBeforeInstallPrompt = (e: Event) => {
      e.preventDefault()
      setDeferredPrompt(e)
      
      // Check if user has dismissed the prompt before
      const dismissed = localStorage.getItem('pwa-install-dismissed')
      const dismissedTime = dismissed ? parseInt(dismissed) : 0
      const oneDayAgo = Date.now() - (24 * 60 * 60 * 1000)
      
      // Show prompt if not dismissed or dismissed more than a day ago
      if (!dismissed || dismissedTime < oneDayAgo) {
        setTimeout(() => setShowPrompt(true), 3000) // Show after 3 seconds
      }
    }

    // Listen for app installed event
    const handleAppInstalled = () => {
      setIsInstalled(true)
      setShowPrompt(false)
      setDeferredPrompt(null)
      localStorage.removeItem('pwa-install-dismissed')
    }

    // Add event listeners
    window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt)
    window.addEventListener('appinstalled', handleAppInstalled)

    // Custom events from main.tsx
    window.addEventListener('pwa-install-available', () => {
      const dismissed = localStorage.getItem('pwa-install-dismissed')
      if (!dismissed) {
        setTimeout(() => setShowPrompt(true), 3000)
      }
    })

    window.addEventListener('pwa-installed', handleAppInstalled)

    return () => {
      window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt)
      window.removeEventListener('appinstalled', handleAppInstalled)
    }
  }, [])

  const handleInstall = async () => {
    const { promptInstall } = await import('../utils/pwaInstall')
    const outcome = await promptInstall()
    
    if (outcome === 'accepted') {
      console.log('User accepted the install prompt')
    } else if (outcome === 'dismissed') {
      console.log('User dismissed the install prompt')
      localStorage.setItem('pwa-install-dismissed', Date.now().toString())
    }
    
    setDeferredPrompt(null)
    setShowPrompt(false)
  }

  const handleDismiss = () => {
    setShowPrompt(false)
    localStorage.setItem('pwa-install-dismissed', Date.now().toString())
  }

  // Don't show if already installed or in standalone mode
  if (isInstalled || isStandalone) {
    return null
  }

  return (
    <AnimatePresence>
      {showPrompt && (
        <motion.div
          initial={{ opacity: 0, y: 100 }}
          animate={{ opacity: 1, y: 0 }}
          exit={{ opacity: 0, y: 100 }}
          transition={{ duration: 0.3, ease: 'easeOut' }}
          className={`fixed bottom-4 left-4 right-4 z-50 ${className}`}
        >
          <div className="bg-card border border-border rounded-lg shadow-lg p-4 max-w-sm mx-auto">
            <div className="flex items-start gap-3">
              <div className="flex-shrink-0">
                <div className="w-10 h-10 bg-primary/10 rounded-lg flex items-center justify-center">
                  <Smartphone className="w-5 h-5 text-primary" />
                </div>
              </div>
              
              <div className="flex-1 min-w-0">
                <h3 className="text-sm font-medium text-card-foreground mb-1">
                  نصب اپلیکیشن
                </h3>
                <p className="text-xs text-muted-foreground mb-3">
                  {isIOS 
                    ? 'برای نصب این اپلیکیشن، روی دکمه اشتراک‌گذاری در Safari ضربه زده و "Add to Home Screen" را انتخاب کنید.'
                    : 'این اپلیکیشن را روی دستگاه خود نصب کنید تا دسترسی سریع‌تر و تجربه بهتری داشته باشید.'
                  }
                </p>
                
                <div className="flex gap-2">
                  {!isIOS && (
                    <button
                      onClick={handleInstall}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-primary text-primary-foreground text-xs font-medium rounded-md hover:bg-primary/90 transition-colors"
                    >
                      <Download className="w-3 h-3" />
                      نصب
                    </button>
                  )}
                  
                  <button
                    onClick={handleDismiss}
                    className="inline-flex items-center px-3 py-1.5 text-xs font-medium text-muted-foreground hover:text-foreground transition-colors"
                  >
                    بعداً
                  </button>
                </div>
              </div>
              
              <button
                onClick={handleDismiss}
                className="flex-shrink-0 p-1 text-muted-foreground hover:text-foreground transition-colors"
                aria-label="بستن"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
          </div>
        </motion.div>
      )}
    </AnimatePresence>
  )
}

export default PWAInstallPrompt