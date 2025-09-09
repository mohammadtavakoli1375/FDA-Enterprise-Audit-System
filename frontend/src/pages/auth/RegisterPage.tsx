import React, { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { Eye, EyeOff, UserPlus, Loader2 } from 'lucide-react'
import toast from 'react-hot-toast'

interface RegisterFormData {
  first_name: string
  last_name: string
  username: string
  email: string
  password: string
  confirm_password: string
  phone: string
  national_id: string
}

const RegisterPage: React.FC = () => {
  const navigate = useNavigate()
  const [showPassword, setShowPassword] = useState(false)
  const [showConfirmPassword, setShowConfirmPassword] = useState(false)
  const [isSubmitting, setIsSubmitting] = useState(false)

  const {
    register,
    handleSubmit,
    formState: { errors },
    watch,
    setError
  } = useForm<RegisterFormData>()

  const password = watch('password')

  async function onSubmit(values: RegisterFormData) {
    if (values.password !== values.confirm_password) {
      setError('confirm_password', {
        type: 'manual',
        message: 'رمز عبور و تکرار آن یکسان نیستند'
      })
      return
    }

    setIsSubmitting(true)
    
    try {
      const response = await fetch('http://127.0.0.1:8000/api/auth/register.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          first_name: values.first_name,
          last_name: values.last_name,
          username: values.username,
          email: values.email,
          password: values.password,
          phone: values.phone,
          national_id: values.national_id,
          role: 'citizen'
        })
      })

      const data = await response.json()

      if (data.ok) {
        toast.success('ثبت نام با موفقیت انجام شد')
        navigate('/auth/login')
      } else {
        toast.error(data.message || 'خطا در ثبت نام')
      }
    } catch (error) {
      console.error('Register error:', error)
      toast.error('خطا در اتصال به سرور')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <div className="space-y-6">
      <div className="text-center space-y-2">
        <h2 className="text-2xl font-bold text-foreground">
          ثبت نام
        </h2>
        <p className="text-muted-foreground">
          حساب کاربری جدید ایجاد کنید
        </p>
      </div>
      
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
        {/* نام و نام خانوادگی */}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div className="space-y-2">
            <label htmlFor="first_name" className="text-sm font-medium text-foreground">
              نام *
            </label>
            <input
              {...register('first_name', {
                required: 'نام الزامی است',
                minLength: { value: 2, message: 'نام باید حداقل 2 کاراکتر باشد' }
              })}
              type="text"
              id="first_name"
              className="w-full px-3 py-2 border border-input rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
              placeholder="نام خود را وارد کنید"
            />
            {errors.first_name && (
              <p className="text-sm text-destructive">{errors.first_name.message}</p>
            )}
          </div>
          
          <div className="space-y-2">
            <label htmlFor="last_name" className="text-sm font-medium text-foreground">
              نام خانوادگی *
            </label>
            <input
              {...register('last_name', {
                required: 'نام خانوادگی الزامی است',
                minLength: { value: 2, message: 'نام خانوادگی باید حداقل 2 کاراکتر باشد' }
              })}
              type="text"
              id="last_name"
              className="w-full px-3 py-2 border border-input rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
              placeholder="نام خانوادگی خود را وارد کنید"
            />
            {errors.last_name && (
              <p className="text-sm text-destructive">{errors.last_name.message}</p>
            )}
          </div>
        </div>

        {/* نام کاربری */}
        <div className="space-y-2">
          <label htmlFor="username" className="text-sm font-medium text-foreground">
            نام کاربری *
          </label>
          <input
            {...register('username', {
              required: 'نام کاربری الزامی است',
              minLength: { value: 3, message: 'نام کاربری باید حداقل 3 کاراکتر باشد' },
              pattern: {
                value: /^[a-zA-Z0-9_]+$/,
                message: 'نام کاربری فقط می‌تواند شامل حروف انگلیسی، اعداد و _ باشد'
              }
            })}
            type="text"
            id="username"
            className="w-full px-3 py-2 border border-input rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
            placeholder="نام کاربری خود را وارد کنید"
          />
          {errors.username && (
            <p className="text-sm text-destructive">{errors.username.message}</p>
          )}
        </div>

        {/* ایمیل */}
        <div className="space-y-2">
          <label htmlFor="email" className="text-sm font-medium text-foreground">
            ایمیل *
          </label>
          <input
            {...register('email', {
              required: 'ایمیل الزامی است',
              pattern: {
                value: /^[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}$/i,
                message: 'فرمت ایمیل صحیح نیست'
              }
            })}
            type="email"
            id="email"
            className="w-full px-3 py-2 border border-input rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
            placeholder="ایمیل خود را وارد کنید"
          />
          {errors.email && (
            <p className="text-sm text-destructive">{errors.email.message}</p>
          )}
        </div>

        {/* شماره تلفن */}
        <div className="space-y-2">
          <label htmlFor="phone" className="text-sm font-medium text-foreground">
            شماره تلفن *
          </label>
          <input
            {...register('phone', {
              required: 'شماره تلفن الزامی است',
              pattern: {
                value: /^[0-9+\-\s()]+$/,
                message: 'فرمت شماره تلفن صحیح نیست'
              }
            })}
            type="tel"
            id="phone"
            className="w-full px-3 py-2 border border-input rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
            placeholder="شماره تلفن خود را وارد کنید"
          />
          {errors.phone && (
            <p className="text-sm text-destructive">{errors.phone.message}</p>
          )}
        </div>

        {/* کد ملی */}
        <div className="space-y-2">
          <label htmlFor="national_id" className="text-sm font-medium text-foreground">
            کد ملی *
          </label>
          <input
            {...register('national_id', {
              required: 'کد ملی الزامی است',
              pattern: {
                value: /^[0-9]{10}$/,
                message: 'کد ملی باید 10 رقم باشد'
              }
            })}
            type="text"
            id="national_id"
            className="w-full px-3 py-2 border border-input rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
            placeholder="کد ملی خود را وارد کنید"
          />
          {errors.national_id && (
            <p className="text-sm text-destructive">{errors.national_id.message}</p>
          )}
        </div>

        {/* رمز عبور */}
        <div className="space-y-2">
          <label htmlFor="password" className="text-sm font-medium text-foreground">
            رمز عبور *
          </label>
          <div className="relative">
            <input
              {...register('password', {
                required: 'رمز عبور الزامی است',
                minLength: { value: 6, message: 'رمز عبور باید حداقل 6 کاراکتر باشد' }
              })}
              type={showPassword ? 'text' : 'password'}
              id="password"
              className="w-full px-3 py-2 pr-10 border border-input rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
              placeholder="رمز عبور خود را وارد کنید"
            />
            <button
              type="button"
              onClick={() => setShowPassword(!showPassword)}
              className="absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground hover:text-foreground"
            >
              {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
            </button>
          </div>
          {errors.password && (
            <p className="text-sm text-destructive">{errors.password.message}</p>
          )}
        </div>

        {/* تکرار رمز عبور */}
        <div className="space-y-2">
          <label htmlFor="confirm_password" className="text-sm font-medium text-foreground">
            تکرار رمز عبور *
          </label>
          <div className="relative">
            <input
              {...register('confirm_password', {
                required: 'تکرار رمز عبور الزامی است'
              })}
              type={showConfirmPassword ? 'text' : 'password'}
              id="confirm_password"
              className="w-full px-3 py-2 pr-10 border border-input rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
              placeholder="رمز عبور خود را مجدداً وارد کنید"
            />
            <button
              type="button"
              onClick={() => setShowConfirmPassword(!showConfirmPassword)}
              className="absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground hover:text-foreground"
            >
              {showConfirmPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
            </button>
          </div>
          {errors.confirm_password && (
            <p className="text-sm text-destructive">{errors.confirm_password.message}</p>
          )}
        </div>

        {/* دکمه ثبت نام */}
        <button
          type="submit"
          disabled={isSubmitting}
          className="w-full flex items-center justify-center px-4 py-2 bg-primary text-primary-foreground rounded-md hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          {isSubmitting ? (
            <Loader2 className="w-4 h-4 animate-spin ml-2" />
          ) : (
            <UserPlus className="w-4 h-4 ml-2" />
          )}
          {isSubmitting ? 'در حال ثبت نام...' : 'ثبت نام'}
        </button>
      </form>

      {/* لینک ورود */}
      <div className="text-center">
        <p className="text-sm text-muted-foreground">
          قبلاً حساب کاربری دارید؟{' '}
          <Link
            to="/auth/login"
            className="font-medium text-primary hover:text-primary/80"
          >
            وارد شوید
          </Link>
        </p>
      </div>
    </div>
  )
}

export default RegisterPage