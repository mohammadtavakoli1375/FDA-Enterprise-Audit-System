let deferredPrompt: any = null

/**
 * Initialize PWA install functionality
 */
export function initPWAInstall() {
  window.addEventListener('beforeinstallprompt', (e: any) => {
    e.preventDefault()
    deferredPrompt = e
    
    // Dispatch custom event to show install button
    window.dispatchEvent(new CustomEvent('pwa-install-available'))
    console.log('PWA install prompt available')
  })

  window.addEventListener('appinstalled', () => {
    console.log('PWA was installed successfully')
    deferredPrompt = null
    
    // Dispatch custom event
    window.dispatchEvent(new CustomEvent('pwa-installed'))
  })
}

/**
 * Prompt user to install PWA
 */
export async function promptInstall(): Promise<'accepted' | 'dismissed' | 'unavailable'> {
  if (!deferredPrompt) {
    console.log('PWA install prompt not available')
    return 'unavailable'
  }

  try {
    deferredPrompt.prompt()
    const { outcome } = await deferredPrompt.userChoice
    
    console.log(`PWA install prompt ${outcome}`)
    deferredPrompt = null
    
    return outcome
  } catch (error) {
    console.error('Error showing PWA install prompt:', error)
    return 'unavailable'
  }
}

/**
 * Check if PWA install is available
 */
export function isInstallAvailable(): boolean {
  return deferredPrompt !== null
}

/**
 * Check if app is already installed
 */
export function isAppInstalled(): boolean {
  // Check if running in standalone mode
  const standalone = window.matchMedia('(display-mode: standalone)').matches
  const isInStandaloneMode = (window.navigator as any).standalone === true
  
  return standalone || isInStandaloneMode
}

/**
 * Check if device is in standalone mode
 */
export function isStandalone(): boolean {
  const standalone = (window.navigator as any).standalone
  const isInStandaloneMode = window.matchMedia('(display-mode: standalone)').matches
  
  return standalone || isInStandaloneMode
}

/**
 * Check if device is iOS
 */
export function isIOSDevice(): boolean {
  const iOS = /iPad|iPhone|iPod/.test(navigator.userAgent)
  const isStandalone = ('standalone' in (window.navigator as any)) && (window.navigator as any).standalone
  return iOS && !isStandalone
}