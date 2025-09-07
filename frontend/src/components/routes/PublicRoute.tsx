import { Navigate, Outlet, useLocation } from "react-router-dom"
import { useAuthStore } from "@/store/authStore"
import { useEffect } from "react"

export default function PublicRoute() {
  const { isAuthenticated, token, initializeAuth } = useAuthStore()
  const location = useLocation()

  // بررسی مجدد احراز هویت
  useEffect(() => {
    if (token) {
      initializeAuth()
    }
  }, [token, initializeAuth])

  // فقط در صورت وجود token معتبر redirect کن
  if (isAuthenticated && token) {
    const from = (location.state as any)?.from?.pathname || "/dashboard"
    return <Navigate to={from} replace />
  }

  return <Outlet />
}