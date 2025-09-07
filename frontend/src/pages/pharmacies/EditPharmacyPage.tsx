import React, { useState, useEffect } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import { ArrowLeft, Save } from 'lucide-react'
import { useForm } from 'react-hook-form'
import api from '@/services/apiClient'
import { LoadingSpinner } from '@/components/ui/LoadingSpinner'
import toast from 'react-hot-toast'

interface PharmacyFormData {
  name: string
  license_number: string
  owner_name: string
  manager_name: string
  phone: string
  email: string
  address: string
  city: string
  status: 'active' | 'inactive' | 'suspended'
}

const EditPharmacyPage: React.FC = () => {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)

  const {
    register,
    handleSubmit,
    formState: { errors },
    reset
  } = useForm<PharmacyFormData>()

  useEffect(() => {
    if (id) {
      fetchPharmacy()
    }
  }, [id])

  const fetchPharmacy = async () => {
    try {
      setLoading(true)
      const response = await api.get(`/pharmacies?id=${id}`)
      if (response.data.success) {
        const pharmacy = response.data.pharmacy
        reset({
          name: pharmacy.name,
          license_number: pharmacy.license_number,
          owner_name: pharmacy.owner_name,
          manager_name: pharmacy.manager_name,
          phone: pharmacy.phone,
          email: pharmacy.email || '',
          address: pharmacy.address,
          city: pharmacy.city,
          status: pharmacy.status
        })
      } else {
        toast.error('داروخانه یافت نشد')
        navigate('/pharmacies')
      }
    } catch (error) {
      console.error('خطا در دریافت اطلاعات داروخانه:', error)
      toast.error('خطا در دریافت اطلاعات داروخانه')
      navigate('/pharmacies')
    } finally {
      setLoading(false)
    }
  }

  const onSubmit = async (data: PharmacyFormData) => {
    try {
      setSaving(true)
      const response = await api.put(`/pharmacies`, { id, ...data })
      
      if (response.data.success) {
        toast.success('اطلاعات داروخانه با موفقیت به‌روزرسانی شد')
        navigate(`/pharmacies/${id}`)
      } else {
        toast.error(response.data.message || 'خطا در به‌روزرسانی اطلاعات')
      }
    } catch (error: any) {
      console.error('خطا در به‌روزرسانی داروخانه:', error)
      toast.error(error.response?.data?.message || 'خطا در به‌روزرسانی اطلاعات')
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-[400px]">
        <LoadingSpinner size="lg" />
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center gap-4">
        <button
          onClick={() => navigate(`/pharmacies/${id}`)}
          className="flex items-center gap-2 text-muted-foreground hover:text-foreground transition-colors"
        >
          <ArrowLeft className="h-4 w-4" />
          بازگشت
        </button>
        <div>
          <h1 className="text-3xl font-bold text-foreground">ویرایش داروخانه</h1>
          <p className="text-muted-foreground">ویرایش اطلاعات داروخانه</p>
        </div>
      </div>

      {/* Form */}
      <div className="bg-card p-6 rounded-lg border border-border">
        <form onSubmit={handleSubmit(onSubmit)} className="space-y-6">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            {/* نام داروخانه */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                نام داروخانه *
              </label>
              <input
                {...register('name', { required: 'نام داروخانه الزامی است' })}
                className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                placeholder="نام داروخانه را وارد کنید"
              />
              {errors.name && (
                <p className="text-red-500 text-sm mt-1">{errors.name.message}</p>
              )}
            </div>

            {/* شماره پروانه */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                شماره پروانه *
              </label>
              <input
                {...register('license_number', { required: 'شماره پروانه الزامی است' })}
                className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                placeholder="شماره پروانه را وارد کنید"
              />
              {errors.license_number && (
                <p className="text-red-500 text-sm mt-1">{errors.license_number.message}</p>
              )}
            </div>

            {/* نام موسس */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                نام موسس *
              </label>
              <input
                {...register('owner_name', { required: 'نام موسس الزامی است' })}
                className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                placeholder="نام موسس را وارد کنید"
              />
              {errors.owner_name && (
                <p className="text-red-500 text-sm mt-1">{errors.owner_name.message}</p>
              )}
            </div>

            {/* مدیر مسئول */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                مدیر مسئول *
              </label>
              <input
                {...register('manager_name', { required: 'نام مدیر مسئول الزامی است' })}
                className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                placeholder="نام مدیر مسئول را وارد کنید"
              />
              {errors.manager_name && (
                <p className="text-red-500 text-sm mt-1">{errors.manager_name.message}</p>
              )}
            </div>

            {/* تلفن */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                شماره تلفن *
              </label>
              <input
                {...register('phone', { 
                  required: 'شماره تلفن الزامی است',
                  pattern: {
                    value: /^[0-9]{11}$/,
                    message: 'شماره تلفن باید 11 رقم باشد'
                  }
                })}
                className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                placeholder="09123456789"
              />
              {errors.phone && (
                <p className="text-red-500 text-sm mt-1">{errors.phone.message}</p>
              )}
            </div>

            {/* ایمیل */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                ایمیل
              </label>
              <input
                {...register('email', {
                  pattern: {
                    value: /^[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}$/i,
                    message: 'فرمت ایمیل نادرست است'
                  }
                })}
                type="email"
                className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                placeholder="example@domain.com"
              />
              {errors.email && (
                <p className="text-red-500 text-sm mt-1">{errors.email.message}</p>
              )}
            </div>

            {/* شهر */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                شهر *
              </label>
              <input
                {...register('city', { required: 'نام شهر الزامی است' })}
                className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                placeholder="نام شهر را وارد کنید"
              />
              {errors.city && (
                <p className="text-red-500 text-sm mt-1">{errors.city.message}</p>
              )}
            </div>

            {/* وضعیت */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                وضعیت *
              </label>
              <select
                {...register('status', { required: 'انتخاب وضعیت الزامی است' })}
                className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
              >
                <option value="active">فعال</option>
                <option value="inactive">غیرفعال</option>
                <option value="suspended">تعلیق شده</option>
              </select>
              {errors.status && (
                <p className="text-red-500 text-sm mt-1">{errors.status.message}</p>
              )}
            </div>
          </div>

          {/* آدرس */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              آدرس کامل *
            </label>
            <textarea
              {...register('address', { required: 'آدرس الزامی است' })}
              rows={3}
              className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
              placeholder="آدرس کامل داروخانه را وارد کنید"
            />
            {errors.address && (
              <p className="text-red-500 text-sm mt-1">{errors.address.message}</p>
            )}
          </div>

          {/* دکمه‌ها */}
          <div className="flex items-center gap-4 pt-4">
            <button
              type="submit"
              disabled={saving}
              className="flex items-center gap-2 bg-primary text-primary-foreground px-6 py-2 rounded-lg hover:bg-primary/90 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {saving ? (
                <LoadingSpinner size="sm" />
              ) : (
                <Save className="h-4 w-4" />
              )}
              {saving ? 'در حال ذخیره...' : 'ذخیره تغییرات'}
            </button>
            <button
              type="button"
              onClick={() => navigate(`/pharmacies/${id}`)}
              className="px-6 py-2 border border-border rounded-lg hover:bg-muted transition-colors"
            >
              انصراف
            </button>
          </div>
        </form>
      </div>
    </div>
  )
}

export default EditPharmacyPage