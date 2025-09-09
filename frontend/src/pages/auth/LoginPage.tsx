import React, { useState } from 'react'
import { Link, useNavigate, useLocation } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { Eye, EyeOff, LogIn, Loader2 } from 'lucide-react'
import toast from 'react-hot-toast'
// import { motion } from 'framer-motion' // حذف شد برای بهینه‌سازی

import { useAuthStore } from '@/store/authStore'


interface LoginFormData {
  login: string
  password: string
  remember_me: boolean
}

const LoginPage: React.FC = () => {
  const navigate = useNavigate()
  const location = useLocation()
  const from = (location.state as any)?.from?.pathname || '/dashboard'

  const { login, isLoading, error, clearError, user } = useAuthStore(s => ({
    login: s.login,
    isLoading: s.isLoading,
    error: s.error,
    clearError: s.clearError,
    user: s.user,
  }))
  
  const [showPassword, setShowPassword] = useState(false)

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
    setError
  } = useForm<LoginFormData>({
    defaultValues: {
      login: '',
      password: '',
      remember_me: false
    }
  })

  async function onSubmit(values: LoginFormData) {
    clearError()                          // ← بدون await
    const ok = await login(values)
    if (ok) {
      toast.success('ورود موفقیت‌آمیز')
      
      // هدایت بر اساس نقش کاربر
      const userRole = useAuthStore.getState().user?.role
      let redirectPath = from
      
      if (from === '/dashboard') { // اگر redirect پیش‌فرض است
        switch (userRole) {
          case 'admin':
            redirectPath = '/dashboard'
            break
          case 'citizen':
            redirectPath = '/citizen/complaints/new-v2'
            break
          case 'inspector':
            redirectPath = '/inspections'
            break
          case 'pharmacy_operator':
            redirectPath = '/pharmacies'
            break
          default:
            redirectPath = '/dashboard'
        }
      }
      
      navigate(redirectPath, { replace: true })
    } else {
      // نمایش خطا با toast
      toast.error(error ?? 'خطا در ورود به سیستم')
      
      // تنظیم خطاهای فیلد
      if (error?.includes('نام کاربری')) {
        setError('username', { message: error })
      } else if (error?.includes('رمز عبور')) {
        setError('password', { message: error })
      }
    }
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="text-center space-y-2">
        <h2 className="text-2xl font-bold text-foreground">
          ورود به سیستم
        </h2>
        <p className="text-muted-foreground">
          برای دسترسی به پنل مدیریت وارد شوید
        </p>
      </div>

      {/* Login Form */}
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
        {/* Username Field */}
        <div className="space-y-2">
          <label htmlFor="login" className="text-sm font-medium text-foreground">
            نام کاربری یا ایمیل
          </label>
          <input
            id="login"
            type="text"
            autoComplete="username"
            className={`w-full px-3 py-2 border rounded-lg bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-colors ${
              errors.login ? 'border-destructive' : 'border-border'
            }`}
            placeholder="نام کاربری یا ایمیل خود را وارد کنید"
            {...register('login', {
              required: 'نام کاربری یا ایمیل الزامی است',
              minLength: {
                value: 3,
                message: 'نام کاربری یا ایمیل باید حداقل 3 کاراکتر باشد'
              }
            })}
          />
          {errors.login && (
            <p className="text-sm text-destructive">
              {errors.login.message}
            </p>
          )}
        </div>

        {/* Password Field */}
        <div className="space-y-2">
          <label htmlFor="password" className="text-sm font-medium text-foreground">
            رمز عبور
          </label>
          <div className="relative">
            <input
              id="password"
              type={showPassword ? 'text' : 'password'}
              autoComplete="current-password"
              className={`w-full px-3 py-2 pe-10 border rounded-lg bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-colors ${
                errors.password ? 'border-destructive' : 'border-border'
              }`}
              placeholder="رمز عبور خود را وارد کنید"
              {...register('password', {
                required: 'رمز عبور الزامی است',
                minLength: {
                  value: 6,
                  message: 'رمز عبور باید حداقل 6 کاراکتر باشد'
                }
              })}
            />
            <button
              type="button"
              onClick={() => setShowPassword(!showPassword)}
              className="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors"
              aria-label={showPassword ? 'مخفی کردن رمز عبور' : 'نمایش رمز عبور'}
            >
              {showPassword ? (
                <EyeOff className="w-4 h-4" />
              ) : (
                <Eye className="w-4 h-4" />
              )}
            </button>
          </div>
          {errors.password && (
            <p className="text-sm text-destructive">
              {errors.password.message}
            </p>
          )}
        </div>

        {/* Remember Me & Forgot Password */}
        <div className="flex items-center justify-between">
          <label className="flex items-center gap-2 cursor-pointer">
            <input
              type="checkbox"
              className="w-4 h-4 text-primary border-border rounded focus:ring-primary focus:ring-2"
              {...register('remember_me')}
            />
            <span className="text-sm text-muted-foreground">
              مرا به خاطر بسپار
            </span>
          </label>
          
          <Link
            to="/forgot-password"
            className="text-sm text-primary hover:text-primary/80 transition-colors"
          >
            فراموشی رمز عبور؟
          </Link>
        </div>

        {/* Submit Button */}
        <button
          type="submit"
          disabled={isLoading || isSubmitting}
          className="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-primary text-primary-foreground font-medium rounded-lg hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200 hover:scale-[1.02] active:scale-[0.98]"
        >
          {isLoading || isSubmitting ? (
            <>
              <Loader2 className="w-4 h-4 animate-spin" />
              در حال ورود...
            </>
          ) : (
            <>
              <LogIn className="w-4 h-4" />
              ورود
            </>
          )}
        </button>

        {/* Error Message */}
        {error && (
          <div className="p-3 bg-destructive/10 border border-destructive/20 rounded-lg animate-in fade-in-0 slide-in-from-top-2 duration-300">
            <p className="text-sm text-destructive text-center">
              {error}
            </p>
          </div>
        )}
      </form>

      {/* Register Link */}
      <div className="text-center pt-4 border-t border-border">
        <p className="text-sm text-muted-foreground">
          حساب کاربری ندارید؟{' '}
          <Link
            to="/register"
            className="text-primary hover:text-primary/80 font-medium transition-colors"
          >
            ثبت نام کنید
          </Link>
        </p>
      </div>

      {/* Demo Credentials */}
      {import.meta.env.DEV && (
        <div className="mt-6 p-4 bg-muted/50 rounded-lg border border-border">
          <h3 className="text-sm font-medium text-foreground mb-2">
            اطلاعات ورود نمونه (حالت توسعه):
          </h3>
          <div className="space-y-1 text-xs text-muted-foreground">
            <div>مدیر: admin / password</div>
            <div>بازرس: inspector / password</div>
            <div>اپراتور: operator / password</div>
          </div>
        </div>
      )}
    </div>
  )
}

export default LoginPage