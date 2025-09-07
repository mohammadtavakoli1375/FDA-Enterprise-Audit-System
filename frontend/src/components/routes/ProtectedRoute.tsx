import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { useAuthStore } from '@/store/authStore'

interface ProtectedRouteProps {
  roles?: string[]
}

export default function ProtectedRoute({ roles }: ProtectedRouteProps) {
  const { isAuthenticated, user } = useAuthStore()
  const location = useLocation()

  if (!isAuthenticated) {
    return <Navigate to="/login" replace state={{ from: location }} />
  }

  // بررسی نقش کاربر
  if (roles && user?.role) {
    // مدیر کل به همه چیز دسترسی دارد
    if (user.role === 'admin') {
      return <Outlet />
    }
    
    // بررسی نقش‌های مجاز
    if (!roles.includes(user.role)) {
      return <Navigate to="/dashboard" replace />
    }
  }

  return <Outlet />
}