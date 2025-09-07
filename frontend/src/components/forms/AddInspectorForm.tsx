import React, { useState } from 'react'
import { X, User, Mail, Phone, Lock, CreditCard } from 'lucide-react'
import api from '@/services/apiClient'
import { toast } from 'react-hot-toast'

interface AddInspectorFormProps {
  isOpen: boolean
  onClose: () => void
  onSuccess: () => void
}

interface InspectorFormData {
  first_name: string
  last_name: string
  username: string
  email: string
  password: string
  confirm_password: string
  phone: string
  national_id: string
}

const AddInspectorForm: React.FC<AddInspectorFormProps> = ({ isOpen, onClose, onSuccess }) => {
  const [formData, setFormData] = useState<InspectorFormData>({
    first_name: '',
    last_name: '',
    username: '',
    email: '',
    password: '',
    confirm_password: '',
    phone: '',
    national_id: ''
  })
  
  const [errors, setErrors] = useState<Partial<InspectorFormData & { confirm_password: string }>>({})
  const [loading, setLoading] = useState(false)

  // اعتبارسنجی فرم
  const validateForm = (): boolean => {
    const newErrors: Partial<InspectorFormData & { confirm_password: string }> = {}

    if (!formData.first_name.trim()) {
      newErrors.first_name = 'نام الزامی است'
    }

    if (!formData.last_name.trim()) {
      newErrors.last_name = 'نام خانوادگی الزامی است'
    }

    if (!formData.username.trim()) {
      newErrors.username = 'نام کاربری الزامی است'
    } else if (formData.username.length < 3) {
      newErrors.username = 'نام کاربری باید حداقل 3 کاراکتر باشد'
    }

    if (!formData.email.trim()) {
      newErrors.email = 'ایمیل الزامی است'
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) {
      newErrors.email = 'فرمت ایمیل نامعتبر است'
    }

    if (!formData.password) {
      newErrors.password = 'رمز عبور الزامی است'
    } else if (formData.password.length < 6) {
      newErrors.password = 'رمز عبور باید حداقل 6 کاراکتر باشد'
    }

    if (!formData.confirm_password) {
      newErrors.confirm_password = 'تکرار رمز عبور الزامی است'
    } else if (formData.password !== formData.confirm_password) {
      newErrors.confirm_password = 'رمز عبور و تکرار آن یکسان نیستند'
    }

    if (!formData.phone.trim()) {
      newErrors.phone = 'شماره تلفن الزامی است'
    } else if (!/^09\d{9}$/.test(formData.phone)) {
      newErrors.phone = 'فرمت شماره تلفن نامعتبر است (مثال: 09123456789)'
    }

    if (!formData.national_id.trim()) {
      newErrors.national_id = 'کد ملی الزامی است'
    } else if (!/^\d{10}$/.test(formData.national_id)) {
      newErrors.national_id = 'کد ملی باید 10 رقم باشد'
    }

    setErrors(newErrors)
    return Object.keys(newErrors).length === 0
  }

  // ارسال فرم
  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    if (!validateForm()) {
      return
    }

    try {
      setLoading(true)
      
      const inspectorData = {
        first_name: formData.first_name.trim(),
        last_name: formData.last_name.trim(),
        username: formData.username.trim(),
        email: formData.email.trim(),
        password: formData.password,
        phone: formData.phone.trim(),
        national_id: formData.national_id.trim(),
        role: 'inspector',
        status: 'active'
      }

      await api.post('/users', inspectorData)
      
      toast.success('بازرس جدید با موفقیت اضافه شد')
      onSuccess()
      handleClose()
    } catch (error: any) {
      console.error('خطا در ایجاد بازرس:', error)
      
      if (error.response?.data?.error) {
        toast.error(error.response.data.error)
      } else {
        toast.error('خطا در ایجاد بازرس جدید')
      }
    } finally {
      setLoading(false)
    }
  }

  // تغییر مقادیر فرم
  const handleInputChange = (field: keyof InspectorFormData, value: string) => {
    setFormData(prev => ({ ...prev, [field]: value }))
    // پاک کردن خطا هنگام تایپ
    if (errors[field as keyof typeof errors]) {
      setErrors(prev => ({ ...prev, [field]: undefined }))
    }
  }

  // بستن فرم
  const handleClose = () => {
    setFormData({
      first_name: '',
      last_name: '',
      username: '',
      email: '',
      password: '',
      confirm_password: '',
      phone: '',
      national_id: ''
    })
    setErrors({})
    onClose()
  }

  if (!isOpen) return null

  return (
    <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div className="bg-background rounded-lg shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        {/* Header */}
        <div className="flex items-center justify-between p-4 sm:p-6 border-b border-border">
          <h2 className="text-lg sm:text-xl font-bold text-foreground">افزودن بازرس جدید</h2>
          <button
            onClick={handleClose}
            className="p-2 hover:bg-muted rounded-lg transition-colors"
          >
            <X className="h-5 w-5" />
          </button>
        </div>

        {/* Form */}
        <form onSubmit={handleSubmit} className="p-4 sm:p-6 space-y-4 sm:space-y-6">
          {/* نام و نام خانوادگی */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <User className="inline h-4 w-4 ml-1" />
                نام *
              </label>
              <input
                type="text"
                value={formData.first_name}
                onChange={(e) => handleInputChange('first_name', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.first_name ? 'border-red-500' : 'border-border'
                }`}
                placeholder="نام را وارد کنید"
              />
              {errors.first_name && (
                <p className="text-red-500 text-sm mt-1">{errors.first_name}</p>
              )}
            </div>

            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <User className="inline h-4 w-4 ml-1" />
                نام خانوادگی *
              </label>
              <input
                type="text"
                value={formData.last_name}
                onChange={(e) => handleInputChange('last_name', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.last_name ? 'border-red-500' : 'border-border'
                }`}
                placeholder="نام خانوادگی را وارد کنید"
              />
              {errors.last_name && (
                <p className="text-red-500 text-sm mt-1">{errors.last_name}</p>
              )}
            </div>
          </div>

          {/* نام کاربری و ایمیل */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <User className="inline h-4 w-4 ml-1" />
                نام کاربری *
              </label>
              <input
                type="text"
                value={formData.username}
                onChange={(e) => handleInputChange('username', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.username ? 'border-red-500' : 'border-border'
                }`}
                placeholder="نام کاربری را وارد کنید"
                dir="ltr"
              />
              {errors.username && (
                <p className="text-red-500 text-sm mt-1">{errors.username}</p>
              )}
            </div>

            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <Mail className="inline h-4 w-4 ml-1" />
                ایمیل *
              </label>
              <input
                type="email"
                value={formData.email}
                onChange={(e) => handleInputChange('email', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.email ? 'border-red-500' : 'border-border'
                }`}
                placeholder="example@email.com"
                dir="ltr"
              />
              {errors.email && (
                <p className="text-red-500 text-sm mt-1">{errors.email}</p>
              )}
            </div>
          </div>

          {/* رمز عبور */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <Lock className="inline h-4 w-4 ml-1" />
                رمز عبور *
              </label>
              <input
                type="password"
                value={formData.password}
                onChange={(e) => handleInputChange('password', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.password ? 'border-red-500' : 'border-border'
                }`}
                placeholder="رمز عبور را وارد کنید"
              />
              {errors.password && (
                <p className="text-red-500 text-sm mt-1">{errors.password}</p>
              )}
            </div>

            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <Lock className="inline h-4 w-4 ml-1" />
                تکرار رمز عبور *
              </label>
              <input
                type="password"
                value={formData.confirm_password}
                onChange={(e) => handleInputChange('confirm_password', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.confirm_password ? 'border-red-500' : 'border-border'
                }`}
                placeholder="رمز عبور را مجدداً وارد کنید"
              />
              {errors.confirm_password && (
                <p className="text-red-500 text-sm mt-1">{errors.confirm_password}</p>
              )}
            </div>
          </div>

          {/* تلفن و کد ملی */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <Phone className="inline h-4 w-4 ml-1" />
                شماره تلفن *
              </label>
              <input
                type="tel"
                value={formData.phone}
                onChange={(e) => handleInputChange('phone', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.phone ? 'border-red-500' : 'border-border'
                }`}
                placeholder="09123456789"
                dir="ltr"
              />
              {errors.phone && (
                <p className="text-red-500 text-sm mt-1">{errors.phone}</p>
              )}
            </div>

            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <CreditCard className="inline h-4 w-4 ml-1" />
                کد ملی *
              </label>
              <input
                type="text"
                value={formData.national_id}
                onChange={(e) => handleInputChange('national_id', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.national_id ? 'border-red-500' : 'border-border'
                }`}
                placeholder="1234567890"
                dir="ltr"
                maxLength={10}
              />
              {errors.national_id && (
                <p className="text-red-500 text-sm mt-1">{errors.national_id}</p>
              )}
            </div>
          </div>

          {/* دکمه‌های عملیات */}
          <div className="flex flex-col sm:flex-row gap-3 pt-4">
            <button
              type="button"
              onClick={handleClose}
              className="flex-1 px-4 py-2 border border-border text-foreground rounded-lg hover:bg-muted transition-colors"
              disabled={loading}
            >
              انصراف
            </button>
            <button
              type="submit"
              disabled={loading}
              className="flex-1 px-4 py-2 bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
              {loading ? (
                <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-primary-foreground"></div>
              ) : (
                <User className="h-4 w-4" />
              )}
              {loading ? 'در حال ایجاد...' : 'ایجاد بازرس'}
            </button>
          </div>
        </form>
      </div>
    </div>
  )
}

export default AddInspectorForm