import React, { Suspense } from 'react'
import { BrowserRouter as Router, Routes, Route, Navigate } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { Toaster } from 'react-hot-toast'
import { motion, AnimatePresence } from 'framer-motion'

// Store
import { useAuthStore } from '@/store/authStore'
import { useThemeStore } from '@/store/themeStore'

// Utils
import { useCitizenFormV2 } from '@/utils/featureFlags'

// Components
import { LoadingSpinner } from '@/components/ui/LoadingSpinner'
import { ErrorBoundary } from '@/components/ErrorBoundary'
import { PWAInstallPrompt } from '@/components/PWAInstallPrompt'
import { OfflineIndicator } from '@/components/OfflineIndicator'

// Routes
import PublicRoute from '@/components/routes/PublicRoute'
import ProtectedRoute from '@/components/routes/ProtectedRoute'

// Layouts
import { AuthLayout } from '@/components/layouts/AuthLayout'
import { DashboardLayout } from '@/components/layouts/DashboardLayout'

// Pages - Lazy loaded for better performance
const LoginPage = React.lazy(() => import('@/pages/auth/LoginPage'))
const RegisterPage = React.lazy(() => import('@/pages/auth/RegisterPage'))
const DashboardPage = React.lazy(() => import('@/pages/dashboard/DashboardPage'))
const PharmaciesPage = React.lazy(() => import('@/pages/pharmacies/PharmaciesPage'))
const PharmacyDetailPage = React.lazy(() => import('@/pages/pharmacies/PharmacyDetailPage'))
const EditPharmacyPage = React.lazy(() => import('@/pages/pharmacies/EditPharmacyPage'))
const InspectionsPage = React.lazy(() => import('@/pages/inspections/InspectionsPage'))
const InspectionDetailPage = React.lazy(() => import('@/pages/inspections/InspectionDetailPage'))
const InspectionForm = React.lazy(() => import('@/pages/inspections/InspectionForm'))
const InspectorsPage = React.lazy(() => import('@/pages/inspectors/InspectorsPage'))
const ComplaintsPage = React.lazy(() => import('@/pages/complaints/ComplaintsPage'))
const ComplaintDetailPage = React.lazy(() => import('@/pages/complaints/ComplaintDetailPage'))
const ComplaintTrackingPage = React.lazy(() => import('@/pages/complaints/ComplaintTrackingPage'))
const AddComplaintPage = React.lazy(() => import('@/pages/complaints/AddComplaintPage'))
const ReportsPage = React.lazy(() => import('@/pages/reports/ReportsPage'))
const UsersPage = React.lazy(() => import('@/pages/users/UsersPage'))
const ProfilePage = React.lazy(() => import('@/pages/profile/ProfilePage'))
const SettingsPage = React.lazy(() => import('@/pages/settings/SettingsPage'))
const NotFoundPage = React.lazy(() => import('@/pages/NotFoundPage'))
const ForbiddenPage = React.lazy(() => import('@/pages/ForbiddenPage'))

// Citizen Components
const CitizenLayout = React.lazy(() => import('@/views/citizen/Layout'))
const ComplaintNew = React.lazy(() => import('@/views/citizen/ComplaintNew'))
const ComplaintNewV2 = React.lazy(() => import('@/views/citizen/ComplaintNewV2'))
const ComplaintTrack = React.lazy(() => import('@/views/citizen/ComplaintTrack'))

// Create React Query client
const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 3,
      retryDelay: (attemptIndex) => Math.min(1000 * 2 ** attemptIndex, 30000),
      staleTime: 5 * 60 * 1000, // 5 minutes
      gcTime: 10 * 60 * 1000, // 10 minutes
      refetchOnWindowFocus: false,
      refetchOnReconnect: true,
    },
    mutations: {
      retry: 1,
    },
  },
})

// Citizen Redirect Component
const CitizenRedirect: React.FC = () => {
  const { user, isAuthenticated } = useAuthStore()
  const { enabled: useV2Form, loading: featureFlagLoading } = useCitizenFormV2(user?.id || '')
  
  if (!isAuthenticated) {
    return <Navigate to="/login" replace />
  }
  
  if (user?.role === 'citizen') {
    // Show loading while checking feature flags
    if (featureFlagLoading) {
      return <LoadingSpinner />
    }
    
    // Redirect to appropriate form version
    const targetPath = useV2Form ? '/citizen/complaints/new-v2' : '/citizen/complaints/new'
    return <Navigate to={targetPath} replace />
  }
  
  // For other roles, show dashboard
  return (
    <DashboardLayout>
      <PageTransition>
        <DashboardPage />
      </PageTransition>
    </DashboardLayout>
  )
}



// Page Transition Component
const PageTransition: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  return (
    <motion.div
      initial={{ opacity: 0, y: 20 }}
      animate={{ opacity: 1, y: 0 }}
      exit={{ opacity: 0, y: -20 }}
      transition={{ duration: 0.3, ease: 'easeInOut' }}
      className="h-full"
    >
      {children}
    </motion.div>
  )
}

// Loading Fallback Component
const LoadingFallback: React.FC = () => {
  return (
    <div className="flex items-center justify-center min-h-screen">
      <div className="text-center space-y-4">
        <LoadingSpinner size="lg" />
        <p className="text-muted-foreground">در حال بارگذاری...</p>
      </div>
    </div>
  )
}

function App() {
  const { theme } = useThemeStore()
  const { initializeAuth } = useAuthStore()
  
  // Initialize auth on app start
  React.useEffect(() => {
    initializeAuth()
  }, [initializeAuth])
  
  // Apply theme to document
  React.useEffect(() => {
    const root = document.documentElement
    root.classList.remove('light', 'dark')
    root.classList.add(theme)
  }, [theme])
  
  return (
    <ErrorBoundary>
      <QueryClientProvider client={queryClient}>
        <div className={`min-h-screen bg-background text-foreground ${theme}`}>
          <Router future={{
            v7_startTransition: true,
            v7_relativeSplatPath: true
          }}>
            <AnimatePresence mode="wait">
              <Suspense fallback={<LoadingFallback />}>
                <Routes>
                  {/* Public Routes */}
                  <Route path="/" element={<Navigate to="/dashboard" replace />} />
                  
                  {/* Redirect citizen users to their panel */}
                  <Route path="/dashboard" element={<CitizenRedirect />} />
                  
                  <Route element={<PublicRoute />}>
                    <Route path="/login" element={
                      <AuthLayout>
                        <PageTransition>
                          <LoginPage />
                        </PageTransition>
                      </AuthLayout>
                    } />
                    
                    <Route path="/register" element={
                      <AuthLayout>
                        <PageTransition>
                          <RegisterPage />
                        </PageTransition>
                      </AuthLayout>
                    } />
                  </Route>
                  
                  {/* Public complaint tracking */}
                  <Route path="/track-complaint" element={
                    <AuthLayout>
                      <PageTransition>
                        <ComplaintTrackingPage />
                      </PageTransition>
                    </AuthLayout>
                  } />
                  
                  {/* Protected Routes - Dashboard handled by CitizenRedirect */}
                  
                  {/* Pharmacies - View access for admin and inspector only */}
                  <Route element={<ProtectedRoute roles={['admin', 'inspector']} />}>
                    <Route path="/pharmacies" element={
                      <DashboardLayout>
                        <PageTransition>
                          <PharmaciesPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                    
                    <Route path="/pharmacies/:id" element={
                      <DashboardLayout>
                        <PageTransition>
                          <PharmacyDetailPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                  </Route>
                  
                  {/* Pharmacy Management - Only for admin */}
                  <Route element={<ProtectedRoute roles={['admin']} />}>
                    <Route path="/pharmacies/:id/edit" element={
                      <DashboardLayout>
                        <PageTransition>
                          <EditPharmacyPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                  </Route>
                  
                  {/* Inspections */}
                  <Route element={<ProtectedRoute roles={['admin', 'inspector']} />}>
                    <Route path="/inspections" element={
                      <DashboardLayout>
                        <PageTransition>
                          <InspectionsPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                    
                    <Route path="/inspections/new" element={
                      <DashboardLayout>
                        <PageTransition>
                          <InspectionForm />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                    
                    <Route path="/inspections/:id" element={
                      <DashboardLayout>
                        <PageTransition>
                          <InspectionDetailPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                  </Route>
                  
                  {/* Complaints - Available for all authenticated users */}
                  <Route element={<ProtectedRoute />}>
                    <Route path="/complaints" element={
                      <DashboardLayout>
                        <PageTransition>
                          <ComplaintsPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                    
                    <Route path="/complaints/track" element={
                      <DashboardLayout>
                        <PageTransition>
                          <ComplaintTrackingPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                    
                    <Route path="/complaints/new" element={
                      <DashboardLayout>
                        <PageTransition>
                          <AddComplaintPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                    
                    <Route path="/complaints/:id" element={
                      <DashboardLayout>
                        <PageTransition>
                          <ComplaintDetailPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                  </Route>
                  
                  {/* Reports */}
                  <Route element={<ProtectedRoute roles={['admin', 'inspector']} />}>
                    <Route path="/reports" element={
                      <DashboardLayout>
                        <PageTransition>
                          <ReportsPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                  </Route>
                  
                  {/* Users Management */}
                  <Route element={<ProtectedRoute roles={['admin']} />}>
                    <Route path="/users" element={
                      <DashboardLayout>
                        <PageTransition>
                          <UsersPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                    
                    <Route path="/inspectors" element={
                      <DashboardLayout>
                        <PageTransition>
                          <InspectorsPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                  </Route>
                  
                  {/* Citizen Panel - Only for citizen role */}
                  <Route element={<ProtectedRoute roles={['citizen']} />}>
                    <Route path="/citizen" element={<CitizenLayout />}>
                      <Route index element={<Navigate to="/citizen/complaints/new" replace />} />
                      <Route path="complaints/new" element={
                        <PageTransition>
                          <ComplaintNew />
                        </PageTransition>
                      } />
                      <Route path="complaints/new-v2" element={
                        <PageTransition>
                          <ComplaintNewV2 />
                        </PageTransition>
                      } />
                      <Route path="complaints/track" element={
                        <PageTransition>
                          <ComplaintTrack />
                        </PageTransition>
                      } />
                    </Route>
                  </Route>
                  
                  {/* Profile & Settings */}
                  <Route element={<ProtectedRoute />}>
                    <Route path="/profile" element={
                      <DashboardLayout>
                        <PageTransition>
                          <ProfilePage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                    
                    <Route path="/settings" element={
                      <DashboardLayout>
                        <PageTransition>
                          <SettingsPage />
                        </PageTransition>
                      </DashboardLayout>
                    } />
                  </Route>
                  
                  {/* 403 Forbidden Page */}
                  <Route path="/403" element={
                    <PageTransition>
                      <ForbiddenPage />
                    </PageTransition>
                  } />
                  
                  {/* 404 Page */}
                  <Route path="*" element={
                    <PageTransition>
                      <NotFoundPage />
                    </PageTransition>
                  } />
                </Routes>
              </Suspense>
            </AnimatePresence>
          </Router>
          
          {/* Global Components */}
          <Toaster
            position="top-center"
            toastOptions={{
              duration: 4000,
              className: 'rtl',
              style: {
                background: 'hsl(var(--card))',
                color: 'hsl(var(--card-foreground))',
                border: '1px solid hsl(var(--border))',
                borderRadius: '0.5rem',
                fontSize: '0.875rem',
                fontFamily: 'Vazirmatn, system-ui, sans-serif',
              },
              success: {
                iconTheme: {
                  primary: 'hsl(var(--primary))',
                  secondary: 'hsl(var(--primary-foreground))',
                },
              },
              error: {
                iconTheme: {
                  primary: 'hsl(var(--destructive))',
                  secondary: 'hsl(var(--destructive-foreground))',
                },
              },
            }}
          />
          
          <PWAInstallPrompt />
          <OfflineIndicator />
        </div>
      </QueryClientProvider>
    </ErrorBoundary>
  )
}

export default App