import React, { useState } from 'react'
import { X, MapPin, Phone, User, FileText, Building } from 'lucide-react'
import api from '@/services/apiClient'
import { toast } from 'react-hot-toast'
import PersianDatePicker from '@/components/ui/PersianDatePicker'

interface AddPharmacyFormProps {
  isOpen: boolean
  onClose: () => void
  onSuccess: () => void
}

interface PharmacyFormData {
  name: string
  license_number: string
  owner_name: string
  manager_name: string
  phone: string
  email?: string
  address: string
  city: string
  status: 'active' | 'inactive'
  // اطلاعات هویتی و ساختاری
  hix_code?: string
  license_issue_date?: string
  license_expiry_date?: string
  establishment_year?: string
  province?: string
  postal_code?: string
  mobile_phone?: string
  type: string
  // اطلاعات مسئولین فنی
  technical_manager?: {
    name: string
    national_id: string
    medical_code: string
    phone: string
    license_number: string
    license_issue_date: string
    license_expiry_date: string
    license_status: string
    working_hours: string
    training_records: string
  }
  // اطلاعات مجوزها
  supplement_license?: boolean
  controlled_drugs_license?: boolean
  other_licenses?: string[]
  // اطلاعات نیروی انسانی
  total_staff?: number
}

const AddPharmacyForm: React.FC<AddPharmacyFormProps> = ({ isOpen, onClose, onSuccess }) => {
  const [formData, setFormData] = useState<PharmacyFormData>({
    name: '',
    license_number: '',
    owner_name: '',
    manager_name: '',
    phone: '',
    email: '',
    address: '',
    city: '',
    status: 'active',
    // اطلاعات هویتی و ساختاری
    hix_code: '',
    license_issue_date: '',
    license_expiry_date: '',
    establishment_year: '',
    province: '',
    postal_code: '',
    mobile_phone: '',
    type: 'داروخانه تمام‌وقت (روزانه در ساعات مشخص)',
    // اطلاعات مسئولین فنی
    technical_manager: {
      name: '',
      national_id: '',
      medical_code: '',
      phone: '',
      license_number: '',
      license_issue_date: '',
      license_expiry_date: '',
      license_status: 'فعال',
      working_hours: '',
      training_records: ''
    },
    // اطلاعات مجوزها
    supplement_license: false,
    controlled_drugs_license: false,
    other_licenses: [],
    // اطلاعات نیروی انسانی
    total_staff: 1
  })
  const [loading, setLoading] = useState(false)
  const [errors, setErrors] = useState<Partial<PharmacyFormData>>({})

  const validateForm = (): boolean => {
    const newErrors: Partial<PharmacyFormData> = {}

    if (!formData.name.trim()) {
      newErrors.name = 'نام داروخانه الزامی است'
    }

    if (!formData.license_number.trim()) {
      newErrors.license_number = 'شماره پروانه الزامی است'
    }

    if (!formData.owner_name.trim()) {
      newErrors.owner_name = 'نام مالک الزامی است'
    }

    if (!formData.manager_name.trim()) {
      newErrors.manager_name = 'نام مدیر مسئول الزامی است'
    }

    if (!formData.city.trim()) {
      newErrors.city = 'شهر الزامی است'
    }

    if (!formData.phone.trim()) {
      newErrors.phone = 'شماره تلفن الزامی است'
    } else if (!/^[0-9]{11}$/.test(formData.phone.replace(/[^0-9]/g, ''))) {
      newErrors.phone = 'شماره تلفن باید 11 رقم باشد'
    }

    if (!formData.address.trim()) {
      newErrors.address = 'آدرس الزامی است'
    }

    setErrors(newErrors)
    return Object.keys(newErrors).length === 0
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    if (!validateForm()) {
      return
    }

    setLoading(true)
    try {
      const response = await api.post('/pharmacies', formData)
      
      if (response.data.success) {
        toast.success('داروخانه با موفقیت ثبت شد')
        onSuccess()
        onClose()
        // Reset form
        setFormData({
          name: '',
          license_number: '',
          owner_name: '',
          manager_name: '',
          phone: '',
          email: '',
          address: '',
          city: '',
          status: 'active',
          // اطلاعات هویتی و ساختاری
          hix_code: '',
          license_issue_date: '',
          license_expiry_date: '',
          establishment_year: '',
          province: '',
          postal_code: '',
          mobile_phone: '',
          type: 'داروخانه تمام‌وقت (روزانه در ساعات مشخص)',
          // اطلاعات مسئولین فنی
          technical_manager: {
            name: '',
            national_id: '',
            medical_code: '',
            phone: '',
            license_number: '',
            license_issue_date: '',
            license_expiry_date: '',
            license_status: 'فعال',
            working_hours: '',
            training_records: ''
          },
          // اطلاعات مجوزها
          supplement_license: false,
          controlled_drugs_license: false,
          other_licenses: [],
          // اطلاعات نیروی انسانی
          total_staff: 1
        })
      } else {
        toast.error(response.data.message || 'خطا در ثبت داروخانه')
      }
    } catch (error: any) {
      console.error('Error adding pharmacy:', error)
      toast.error(error.response?.data?.message || 'خطا در ثبت داروخانه')
    } finally {
      setLoading(false)
    }
  }

  const handleInputChange = (field: keyof PharmacyFormData, value: string | boolean | number) => {
    setFormData(prev => ({ ...prev, [field]: value }))
    // Clear error when user starts typing
    if (errors[field]) {
      setErrors(prev => ({ ...prev, [field]: undefined }))
    }
  }

  const handleTechnicalManagerChange = (field: string, value: string) => {
    setFormData(prev => ({
      ...prev,
      technical_manager: {
        ...prev.technical_manager!,
        [field]: value
      }
    }))
  }

  if (!isOpen) return null

  return (
    <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-2 sm:p-4">
      <div className="bg-card rounded-lg border border-border max-w-2xl w-full max-h-[95vh] sm:max-h-[90vh] overflow-y-auto">
        {/* Header */}
        <div className="flex items-center justify-between p-4 sm:p-6 border-b border-border">
          <h2 className="text-lg sm:text-xl font-semibold text-foreground">افزودن داروخانه جدید</h2>
          <button
            onClick={onClose}
            className="p-2 hover:bg-muted rounded-lg transition-colors"
          >
            <X className="h-5 w-5" />
          </button>
        </div>

        {/* Form */}
        <form onSubmit={handleSubmit} className="p-4 sm:p-6 space-y-4 sm:space-y-6">
          {/* Pharmacy Name */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <Building className="inline h-4 w-4 ml-1" />
              نام داروخانه *
            </label>
            <input
              type="text"
              value={formData.name}
              onChange={(e) => handleInputChange('name', e.target.value)}
              className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                errors.name ? 'border-red-500' : 'border-border'
              }`}
              placeholder="نام داروخانه را وارد کنید"
            />
            {errors.name && (
              <p className="text-red-500 text-sm mt-1">{errors.name}</p>
            )}
          </div>

          {/* License Number */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <FileText className="inline h-4 w-4 ml-1" />
              شماره پروانه *
            </label>
            <input
              type="text"
              value={formData.license_number}
              onChange={(e) => handleInputChange('license_number', e.target.value)}
              className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                errors.license_number ? 'border-red-500' : 'border-border'
              }`}
              placeholder="شماره پروانه را وارد کنید"
            />
            {errors.license_number && (
              <p className="text-red-500 text-sm mt-1">{errors.license_number}</p>
            )}
          </div>

          {/* Owner Name */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <User className="inline h-4 w-4 ml-1" />
              نام مالک *
            </label>
            <input
              type="text"
              value={formData.owner_name}
              onChange={(e) => handleInputChange('owner_name', e.target.value)}
              className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                errors.owner_name ? 'border-red-500' : 'border-border'
              }`}
              placeholder="نام مالک را وارد کنید"
            />
            {errors.owner_name && (
              <p className="text-red-500 text-sm mt-1">{errors.owner_name}</p>
            )}
          </div>

          {/* Manager Name */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <User className="inline h-4 w-4 ml-1" />
              نام موسس *
            </label>
            <input
              type="text"
              value={formData.manager_name}
              onChange={(e) => handleInputChange('manager_name', e.target.value)}
              className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                errors.manager_name ? 'border-red-500' : 'border-border'
              }`}
              placeholder="نام موسس را وارد کنید"
            />
            {errors.manager_name && (
              <p className="text-red-500 text-sm mt-1">{errors.manager_name}</p>
            )}
          </div>

          {/* Phone */}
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

          {/* Email */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <FileText className="inline h-4 w-4 ml-1" />
              ایمیل (اختیاری)
            </label>
            <input
              type="email"
              value={formData.email}
              onChange={(e) => handleInputChange('email', e.target.value)}
              className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
              placeholder="example@email.com"
              dir="ltr"
            />
          </div>

          {/* اطلاعات هویتی و ساختاری */}
          <div className="border-t pt-6">
            <h3 className="text-lg font-semibold mb-4 text-foreground">اطلاعات هویتی و ساختاری</h3>
            
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              {/* HIX Code */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  کد HIX یکتا
                </label>
                <input
                  type="text"
                  value={formData.hix_code}
                  onChange={(e) => handleInputChange('hix_code', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="کد HIX را وارد کنید"
                />
              </div>

              {/* License Issue Date */}
              <div>
                <PersianDatePicker
                  label="تاریخ صدور پروانه"
                  value={formData.license_issue_date || ''}
                  onChange={(date) => handleInputChange('license_issue_date', date)}
                  placeholder="انتخاب تاریخ صدور"
                />
              </div>

              {/* License Expiry Date */}
              <div>
                <PersianDatePicker
                  label="تاریخ انقضای پروانه"
                  value={formData.license_expiry_date || ''}
                  onChange={(date) => handleInputChange('license_expiry_date', date)}
                  placeholder="انتخاب تاریخ انقضا"
                />
              </div>

              {/* Establishment Year */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  سال تأسیس
                </label>
                <input
                  type="number"
                  value={formData.establishment_year}
                  onChange={(e) => handleInputChange('establishment_year', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="1400"
                  min="1300"
                  max="1450"
                />
              </div>

              {/* Province */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  استان
                </label>
                <input
                  type="text"
                  value={formData.province}
                  onChange={(e) => handleInputChange('province', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="نام استان را وارد کنید"
                />
              </div>

              {/* Postal Code */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  کدپستی
                </label>
                <input
                  type="text"
                  value={formData.postal_code}
                  onChange={(e) => handleInputChange('postal_code', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="1234567890"
                  maxLength={10}
                />
              </div>

              {/* Mobile Phone */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  تلفن همراه
                </label>
                <input
                  type="tel"
                  value={formData.mobile_phone}
                  onChange={(e) => handleInputChange('mobile_phone', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="09123456789"
                  dir="ltr"
                />
              </div>

              {/* Type */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  نوع داروخانه *
                </label>
                <select
                  value={formData.type}
                  onChange={(e) => handleInputChange('type', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                >
                  <option value="داروخانه شبانه‌روزی (۲۴ ساعته)">داروخانه شبانه‌روزی (۲۴ ساعته)</option>
                  <option value="داروخانه تمام‌وقت (روزانه در ساعات مشخص)">داروخانه تمام‌وقت (روزانه در ساعات مشخص)</option>
                  <option value="داروخانه نیمه‌وقت یا پاره‌وقت">داروخانه نیمه‌وقت یا پاره‌وقت</option>
                  <option value="داروخانه کشیک یا نوبتی">داروخانه کشیک یا نوبتی</option>
                  <option value="داروخانه بیمارستانی">داروخانه بیمارستانی</option>
                  <option value="داروخانه آنلاین (اینترنتی)">داروخانه آنلاین (اینترنتی)</option>
                </select>
              </div>
            </div>
          </div>

          {/* اطلاعات مسئولین فنی */}
          <div className="border-t pt-6">
            <h3 className="text-lg font-semibold mb-4 text-foreground">اطلاعات مسئول فنی</h3>
            
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              {/* Technical Manager Name */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  نام و نام خانوادگی *
                </label>
                <input
                  type="text"
                  value={formData.technical_manager?.name}
                  onChange={(e) => handleTechnicalManagerChange('name', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="نام مسئول فنی را وارد کنید"
                />
              </div>

              {/* National ID */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  شماره ملی
                </label>
                <input
                  type="text"
                  value={formData.technical_manager?.national_id}
                  onChange={(e) => handleTechnicalManagerChange('national_id', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="کد ملی 10 رقمی"
                  maxLength={10}
                />
              </div>

              {/* Medical Code */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  کد نظام پزشکی
                </label>
                <input
                  type="text"
                  value={formData.technical_manager?.medical_code}
                  onChange={(e) => handleTechnicalManagerChange('medical_code', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="کد نظام پزشکی"
                />
              </div>

              {/* Technical Manager Phone */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  شماره تماس مسئول فنی
                </label>
                <input
                  type="tel"
                  value={formData.technical_manager?.phone}
                  onChange={(e) => handleTechnicalManagerChange('phone', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="09123456789"
                  dir="ltr"
                />
              </div>

              {/* Technical Manager License */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  شماره پروانه مسئول فنی
                </label>
                <input
                  type="text"
                  value={formData.technical_manager?.license_number}
                  onChange={(e) => handleTechnicalManagerChange('license_number', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="شماره پروانه مسئول فنی"
                />
              </div>

              {/* Working Hours */}
              <div>
                <label className="block text-sm font-medium text-foreground mb-2">
                  ساعات کاری
                </label>
                <input
                  type="text"
                  value={formData.technical_manager?.working_hours}
                  onChange={(e) => handleTechnicalManagerChange('working_hours', e.target.value)}
                  className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                  placeholder="مثال: شنبه تا چهارشنبه 8-16"
                />
              </div>
            </div>
          </div>

          {/* اطلاعات مجوزها */}
          <div className="border-t pt-6">
            <h3 className="text-lg font-semibold mb-4 text-foreground">اطلاعات مجوزها</h3>
            
            <div className="space-y-4">
              {/* Supplement License */}
              <div className="flex items-center gap-3">
                <input
                  type="checkbox"
                  id="supplement_license"
                  checked={formData.supplement_license}
                  onChange={(e) => handleInputChange('supplement_license', e.target.checked)}
                  className="w-4 h-4 text-primary bg-background border-border rounded focus:ring-primary/20"
                />
                <label htmlFor="supplement_license" className="text-sm font-medium text-foreground">
                  مجوز فروش مکمل
                </label>
              </div>

              {/* Controlled Drugs License */}
              <div className="flex items-center gap-3">
                <input
                  type="checkbox"
                  id="controlled_drugs_license"
                  checked={formData.controlled_drugs_license}
                  onChange={(e) => handleInputChange('controlled_drugs_license', e.target.checked)}
                  className="w-4 h-4 text-primary bg-background border-border rounded focus:ring-primary/20"
                />
                <label htmlFor="controlled_drugs_license" className="text-sm font-medium text-foreground">
                  مجوز نگهداری و عرضه داروهای تحت کنترل خاص
                </label>
              </div>
            </div>
          </div>

          {/* اطلاعات نیروی انسانی */}
          <div className="border-t pt-6">
            <h3 className="text-lg font-semibold mb-4 text-foreground">اطلاعات نیروی انسانی</h3>
            
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                تعداد کل کارکنان
              </label>
              <input
                type="number"
                value={formData.total_staff}
                onChange={(e) => handleInputChange('total_staff', parseInt(e.target.value) || 1)}
                className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                placeholder="تعداد کارکنان"
                min={1}
              />
            </div>
          </div>

          {/* City */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <MapPin className="inline h-4 w-4 ml-1" />
              شهر *
            </label>
            <input
              type="text"
              value={formData.city}
              onChange={(e) => handleInputChange('city', e.target.value)}
              className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                errors.city ? 'border-red-500' : 'border-border'
              }`}
              placeholder="نام شهر را وارد کنید"
            />
            {errors.city && (
              <p className="text-red-500 text-sm mt-1">{errors.city}</p>
            )}
          </div>

          {/* Address */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <MapPin className="inline h-4 w-4 ml-1" />
              آدرس *
            </label>
            <textarea
              value={formData.address}
              onChange={(e) => handleInputChange('address', e.target.value)}
              rows={3}
              className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary resize-none ${
                errors.address ? 'border-red-500' : 'border-border'
              }`}
              placeholder="آدرس کامل داروخانه را وارد کنید"
            />
            {errors.address && (
              <p className="text-red-500 text-sm mt-1">{errors.address}</p>
            )}
          </div>

          {/* Status */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              وضعیت
            </label>
            <select
              value={formData.status}
              onChange={(e) => handleInputChange('status', e.target.value as 'active' | 'inactive')}
              className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
            >
              <option value="active">فعال</option>
              <option value="inactive">غیرفعال</option>
            </select>
          </div>

          {/* Actions */}
          <div className="flex justify-end gap-3 pt-4 border-t border-border">
            <button
              type="button"
              onClick={onClose}
              className="px-4 py-2 text-muted-foreground hover:text-foreground transition-colors"
              disabled={loading}
            >
              انصراف
            </button>
            <button
              type="submit"
              disabled={loading}
              className="px-6 py-2 bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
            >
              {loading ? (
                <>
                  <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-primary-foreground"></div>
                  در حال ثبت...
                </>
              ) : (
                'ثبت داروخانه'
              )}
            </button>
          </div>
        </form>
      </div>
    </div>
  )
}

export default AddPharmacyForm