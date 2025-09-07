import React, { useState, useEffect } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import { ArrowLeft, MapPin, Phone, User, FileText, Calendar, CheckCircle, XCircle, AlertTriangle, Edit, Building, Users, Shield, Award } from 'lucide-react'
import api from '@/services/apiClient'
import { LoadingSpinner } from '@/components/ui/LoadingSpinner'
import toast from 'react-hot-toast'

interface Pharmacy {
  id: string
  name: string
  license_number: string
  owner_name: string
  manager_name: string
  phone: string
  email?: string
  address: string
  city: string
  status: 'active' | 'inactive' | 'suspended'
  type?: string
  established_date?: string
  last_inspection?: string
  inspection_score?: number
  created_at: string
  updated_at: string
  // اطلاعات هویتی و ساختاری
  hix_code?: string
  license_issue_date?: string
  license_expiry_date?: string
  establishment_year?: string
  province?: string
  postal_code?: string
  mobile_phone?: string
  activity_status?: string
  change_history?: string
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
  previous_managers?: any[]
  // اطلاعات مجوزها و سوابق قانونی
  license_renewal_status?: string
  violations_history?: any[]
  inspection_history?: any[]
  supplement_license?: boolean
  controlled_drugs_license?: boolean
  other_licenses?: string[]
  // اطلاعات نیروی انسانی
  total_staff?: number
  staff_details?: any[]
}

const PharmacyDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()
  const [pharmacy, setPharmacy] = useState<Pharmacy | null>(null)
  const [loading, setLoading] = useState(true)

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
        setPharmacy(response.data.pharmacy)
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

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'active':
        return <CheckCircle className="h-5 w-5 text-green-500" />
      case 'inactive':
        return <XCircle className="h-5 w-5 text-gray-500" />
      case 'suspended':
        return <AlertTriangle className="h-5 w-5 text-red-500" />
      default:
        return <XCircle className="h-5 w-5 text-gray-500" />
    }
  }

  const getStatusText = (status: string) => {
    switch (status) {
      case 'active':
        return 'فعال'
      case 'inactive':
        return 'غیرفعال'
      case 'suspended':
        return 'تعلیق شده'
      default:
        return 'نامشخص'
    }
  }

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'active':
        return 'bg-green-100 text-green-800'
      case 'inactive':
        return 'bg-gray-100 text-gray-800'
      case 'suspended':
        return 'bg-red-100 text-red-800'
      default:
        return 'bg-gray-100 text-gray-800'
    }
  }

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-[400px]">
        <LoadingSpinner size="lg" />
      </div>
    )
  }

  if (!pharmacy) {
    return (
      <div className="text-center py-12">
        <p className="text-muted-foreground">داروخانه یافت نشد</p>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-4">
          <button
            onClick={() => navigate('/pharmacies')}
            className="flex items-center gap-2 text-muted-foreground hover:text-foreground transition-colors"
          >
            <ArrowLeft className="h-4 w-4" />
            بازگشت به لیست
          </button>
          <div>
            <h1 className="text-3xl font-bold text-foreground">{pharmacy.name}</h1>
            <p className="text-muted-foreground">کد مجوز: {pharmacy.license_number}</p>
          </div>
        </div>
        <button
          onClick={() => navigate(`/pharmacies/${pharmacy.id}/edit`)}
          className="flex items-center gap-2 bg-primary text-primary-foreground px-4 py-2 rounded-lg hover:bg-primary/90 transition-colors"
        >
          <Edit className="h-4 w-4" />
          ویرایش
        </button>
      </div>

      {/* Status Badge */}
      <div className="flex items-center gap-2">
        {getStatusIcon(pharmacy.status)}
        <span className={`px-3 py-1 rounded-full text-sm font-medium ${getStatusColor(pharmacy.status)}`}>
          {getStatusText(pharmacy.status)}
        </span>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* اطلاعات اصلی */}
        <div className="lg:col-span-2 space-y-6">
          {/* اطلاعات هویتی و ساختاری */}
          <div className="bg-card p-6 rounded-lg border border-border">
            <h2 className="text-xl font-semibold mb-4 flex items-center gap-2">
              <Building className="h-5 w-5" />
              اطلاعات هویتی و ساختاری
            </h2>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className="text-sm font-medium text-muted-foreground">نام داروخانه</label>
                <p className="text-foreground font-medium">{pharmacy.name}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">کد HIX یکتا</label>
                <p className="text-foreground font-mono">{pharmacy.hix_code || 'تعریف نشده'}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">شماره پروانه تأسیس</label>
                <p className="text-foreground font-mono">{pharmacy.license_number}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">تاریخ صدور پروانه</label>
                <p className="text-foreground">{pharmacy.license_issue_date ? new Date(pharmacy.license_issue_date).toLocaleDateString('fa-IR') : 'تعریف نشده'}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">سال تأسیس</label>
                <p className="text-foreground">{pharmacy.establishment_year || pharmacy.established_date ? new Date(pharmacy.established_date!).getFullYear() : 'تعریف نشده'}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">تاریخ انقضای پروانه</label>
                <p className="text-foreground">{pharmacy.license_expiry_date ? new Date(pharmacy.license_expiry_date).toLocaleDateString('fa-IR') : 'تعریف نشده'}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">نام مؤسس / مالک</label>
                <p className="text-foreground">{pharmacy.owner_name}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">نوع داروخانه</label>
                <p className="text-foreground">{pharmacy.type || 'داروخانه تمام‌وقت (روزانه در ساعات مشخص)'}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">استان</label>
                <p className="text-foreground">{pharmacy.province || 'تعریف نشده'}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">شهر</label>
                <p className="text-foreground">{pharmacy.city}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">کدپستی</label>
                <p className="text-foreground font-mono">{pharmacy.postal_code || 'تعریف نشده'}</p>
              </div>
              <div>
                <label className="text-sm font-medium text-muted-foreground">وضعیت فعالیت</label>
                <p className="text-foreground">{pharmacy.activity_status || getStatusText(pharmacy.status)}</p>
              </div>
            </div>
            {pharmacy.change_history && (
              <div className="mt-4">
                <label className="text-sm font-medium text-muted-foreground">تاریخچه تغییرات</label>
                <p className="text-foreground text-sm mt-1">{pharmacy.change_history}</p>
              </div>
            )}
          </div>

          {/* اطلاعات تماس و آدرس */}
          <div className="bg-card p-6 rounded-lg border border-border">
            <h2 className="text-xl font-semibold mb-4 flex items-center gap-2">
              <Phone className="h-5 w-5" />
              اطلاعات تماس و آدرس
            </h2>
            <div className="space-y-4">
              <div className="flex items-center gap-3">
                <Phone className="h-4 w-4 text-muted-foreground" />
                <div>
                  <span className="text-sm text-muted-foreground">تلفن ثابت: </span>
                  <span className="font-mono">{pharmacy.phone}</span>
                </div>
              </div>
              {pharmacy.mobile_phone && (
                <div className="flex items-center gap-3">
                  <Phone className="h-4 w-4 text-muted-foreground" />
                  <div>
                    <span className="text-sm text-muted-foreground">تلفن همراه: </span>
                    <span className="font-mono">{pharmacy.mobile_phone}</span>
                  </div>
                </div>
              )}
              {pharmacy.email && (
                <div className="flex items-center gap-3">
                  <FileText className="h-4 w-4 text-muted-foreground" />
                  <div>
                    <span className="text-sm text-muted-foreground">ایمیل: </span>
                    <span>{pharmacy.email}</span>
                  </div>
                </div>
              )}
              <div className="flex items-start gap-3">
                <MapPin className="h-4 w-4 text-muted-foreground mt-0.5" />
                <div>
                  <span className="text-sm text-muted-foreground">آدرس دقیق: </span>
                  <span className="text-sm">{pharmacy.address}</span>
                </div>
              </div>
            </div>
          </div>

          {/* اطلاعات مسئولین فنی */}
          <div className="bg-card p-6 rounded-lg border border-border">
            <h2 className="text-xl font-semibold mb-4 flex items-center gap-2">
              <User className="h-5 w-5" />
              اطلاعات مسئولین فنی
            </h2>
            {pharmacy.technical_manager ? (
              <div className="space-y-4">
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">نام و نام خانوادگی</label>
                    <p className="text-foreground font-medium">{pharmacy.technical_manager.name}</p>
                  </div>
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">شماره ملی</label>
                    <p className="text-foreground font-mono">{pharmacy.technical_manager.national_id}</p>
                  </div>
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">کد نظام پزشکی</label>
                    <p className="text-foreground font-mono">{pharmacy.technical_manager.medical_code}</p>
                  </div>
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">شماره تماس</label>
                    <p className="text-foreground font-mono">{pharmacy.technical_manager.phone}</p>
                  </div>
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">شماره پروانه</label>
                    <p className="text-foreground font-mono">{pharmacy.technical_manager.license_number}</p>
                  </div>
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">تاریخ صدور پروانه</label>
                    <p className="text-foreground">{new Date(pharmacy.technical_manager.license_issue_date).toLocaleDateString('fa-IR')}</p>
                  </div>
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">تاریخ انقضای پروانه</label>
                    <p className="text-foreground">{new Date(pharmacy.technical_manager.license_expiry_date).toLocaleDateString('fa-IR')}</p>
                  </div>
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">وضعیت پروانه</label>
                    <p className="text-foreground">{pharmacy.technical_manager.license_status}</p>
                  </div>
                </div>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">ساعات کاری</label>
                    <p className="text-foreground text-sm">{pharmacy.technical_manager.working_hours}</p>
                  </div>
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">سوابق آموزشی</label>
                    <p className="text-foreground text-sm">{pharmacy.technical_manager.training_records}</p>
                  </div>
                </div>
              </div>
            ) : (
              <div className="text-center py-4">
                <p className="text-muted-foreground">اطلاعات مسئول فنی تعریف نشده است</p>
              </div>
            )}
          </div>

          {/* اطلاعات مجوزها و سوابق قانونی */}
          <div className="bg-card p-6 rounded-lg border border-border">
            <h2 className="text-xl font-semibold mb-4 flex items-center gap-2">
              <Shield className="h-5 w-5" />
              اطلاعات مجوزها و سوابق قانونی
            </h2>
            <div className="space-y-4">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label className="text-sm font-medium text-muted-foreground">وضعیت تمدید پروانه</label>
                  <p className="text-foreground">{pharmacy.license_renewal_status || 'معتبر'}</p>
                </div>
                <div>
                  <label className="text-sm font-medium text-muted-foreground">مجوز فروش مکمل</label>
                  <p className="text-foreground">{pharmacy.supplement_license ? 'دارد' : 'ندارد'}</p>
                </div>
                <div>
                  <label className="text-sm font-medium text-muted-foreground">مجوز داروهای تحت کنترل</label>
                  <p className="text-foreground">{pharmacy.controlled_drugs_license ? 'دارد' : 'ندارد'}</p>
                </div>
              </div>
              {pharmacy.other_licenses && pharmacy.other_licenses.length > 0 && (
                <div>
                  <label className="text-sm font-medium text-muted-foreground">سایر مجوزها</label>
                  <div className="flex flex-wrap gap-2 mt-1">
                    {pharmacy.other_licenses.map((license, index) => (
                      <span key={index} className="px-2 py-1 bg-muted rounded text-sm">{license}</span>
                    ))}
                  </div>
                </div>
              )}
            </div>
          </div>

          {/* اطلاعات نیروی انسانی */}
          <div className="bg-card p-6 rounded-lg border border-border">
            <h2 className="text-xl font-semibold mb-4 flex items-center gap-2">
              <Users className="h-5 w-5" />
              اطلاعات نیروی انسانی
            </h2>
            <div className="space-y-4">
              <div>
                <label className="text-sm font-medium text-muted-foreground">تعداد کل کارکنان</label>
                <p className="text-foreground font-medium text-lg">{pharmacy.total_staff || 'تعریف نشده'}</p>
              </div>
              {pharmacy.staff_details && pharmacy.staff_details.length > 0 && (
                <div>
                  <label className="text-sm font-medium text-muted-foreground">جزئیات کارکنان</label>
                  <div className="mt-2 space-y-2">
                    {pharmacy.staff_details.map((staff, index) => (
                      <div key={index} className="p-3 bg-muted rounded-lg">
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-2 text-sm">
                          <div><strong>نام:</strong> {staff.name}</div>
                          <div><strong>سمت:</strong> {staff.position}</div>
                          <div><strong>وضعیت:</strong> {staff.employment_status}</div>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </div>
          </div>
        </div>

        {/* اطلاعات جانبی */}
        <div className="space-y-6">
          {/* آمار بازرسی */}
          {pharmacy.last_inspection && (
            <div className="bg-card p-6 rounded-lg border border-border">
              <h3 className="text-lg font-semibold mb-4 flex items-center gap-2">
                <Award className="h-5 w-5" />
                آخرین بازرسی
              </h3>
              <div className="space-y-3">
                <div>
                  <label className="text-sm font-medium text-muted-foreground">تاریخ</label>
                  <p className="text-foreground">
                    {new Date(pharmacy.last_inspection).toLocaleDateString('fa-IR')}
                  </p>
                </div>
                {pharmacy.inspection_score && (
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">امتیاز</label>
                    <p className="text-foreground font-bold text-lg">{pharmacy.inspection_score}/100</p>
                  </div>
                )}
              </div>
            </div>
          )}

          {/* خلاصه مجوزها */}
          <div className="bg-card p-6 rounded-lg border border-border">
            <h3 className="text-lg font-semibold mb-4 flex items-center gap-2">
              <Shield className="h-5 w-5" />
              خلاصه مجوزها
            </h3>
            <div className="space-y-3">
              <div className="flex items-center justify-between">
                <span className="text-sm text-muted-foreground">مجوز فروش مکمل</span>
                <span className={`px-2 py-1 rounded text-xs ${pharmacy.supplement_license ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}`}>
                  {pharmacy.supplement_license ? 'دارد' : 'ندارد'}
                </span>
              </div>
              <div className="flex items-center justify-between">
                <span className="text-sm text-muted-foreground">داروهای کنترلی</span>
                <span className={`px-2 py-1 rounded text-xs ${pharmacy.controlled_drugs_license ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}`}>
                  {pharmacy.controlled_drugs_license ? 'دارد' : 'ندارد'}
                </span>
              </div>
            </div>
          </div>

          {/* اطلاعات نیروی انسانی */}
          {pharmacy.total_staff && (
            <div className="bg-card p-6 rounded-lg border border-border">
              <h3 className="text-lg font-semibold mb-4 flex items-center gap-2">
                <Users className="h-5 w-5" />
                نیروی انسانی
              </h3>
              <div className="space-y-3">
                <div>
                  <label className="text-sm font-medium text-muted-foreground">تعداد کل کارکنان</label>
                  <p className="text-foreground font-bold text-2xl">{pharmacy.total_staff}</p>
                </div>
                {pharmacy.technical_manager && (
                  <div>
                    <label className="text-sm font-medium text-muted-foreground">مسئول فنی</label>
                    <p className="text-foreground font-medium">{pharmacy.technical_manager.name}</p>
                  </div>
                )}
              </div>
            </div>
          )}

          {/* تاریخ‌های مهم */}
          <div className="bg-card p-6 rounded-lg border border-border">
            <h3 className="text-lg font-semibold mb-4 flex items-center gap-2">
              <Calendar className="h-5 w-5" />
              تاریخ‌های مهم
            </h3>
            <div className="space-y-3">
              {pharmacy.license_issue_date && (
                <div>
                  <label className="text-sm font-medium text-muted-foreground">صدور پروانه</label>
                  <p className="text-foreground">
                    {new Date(pharmacy.license_issue_date).toLocaleDateString('fa-IR')}
                  </p>
                </div>
              )}
              {pharmacy.license_expiry_date && (
                <div>
                  <label className="text-sm font-medium text-muted-foreground">انقضای پروانه</label>
                  <p className="text-foreground">
                    {new Date(pharmacy.license_expiry_date).toLocaleDateString('fa-IR')}
                  </p>
                </div>
              )}
              {pharmacy.established_date && (
                <div>
                  <label className="text-sm font-medium text-muted-foreground">تاریخ تأسیس</label>
                  <p className="text-foreground">
                    {new Date(pharmacy.established_date).toLocaleDateString('fa-IR')}
                  </p>
                </div>
              )}
              <div>
                <label className="text-sm font-medium text-muted-foreground">تاریخ ثبت</label>
                <p className="text-foreground">
                  {new Date(pharmacy.created_at).toLocaleDateString('fa-IR')}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}

export default PharmacyDetailPage