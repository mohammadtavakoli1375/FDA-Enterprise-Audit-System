import React, { useState, useEffect } from 'react'
import { X, User, Phone, Building, MessageSquare, AlertTriangle, FileText } from 'lucide-react'
import api from '@/services/apiClient'
import { toast } from 'react-hot-toast'
import SearchableSelect from '@/components/ui/SearchableSelect'
import { useAuthStore } from '@/store/authStore'

interface AddComplaintFormProps {
  isOpen: boolean
  onClose: () => void
  onSuccess: (complaintCode?: string) => void
}

interface ComplaintFormData {
  complainant_name: string
  complainant_phone: string
  national_id: string
  pharmacy_id: string
  pharmacy_name: string
  subject: string
  description: string
  priority: 'low' | 'medium' | 'high'
}

interface Pharmacy {
  id: string
  name: string
  license_number?: string
  address?: string
}

const AddComplaintForm: React.FC<AddComplaintFormProps> = ({ isOpen, onClose, onSuccess }) => {
  const { user } = useAuthStore()
  const [formData, setFormData] = useState<ComplaintFormData>({
    complainant_name: '',
    complainant_phone: '',
    national_id: '',
    pharmacy_id: '',
    pharmacy_name: '',
    subject: '',
    description: '',
    priority: 'medium'
  })
  const [pharmacies, setPharmacies] = useState<Pharmacy[]>([])
  const [loading, setLoading] = useState(false)
  const [loadingPharmacies, setLoadingPharmacies] = useState(false)
  const [errors, setErrors] = useState<Partial<ComplaintFormData>>({})

  useEffect(() => {
    if (isOpen) {
      fetchPharmacies()
    }
  }, [isOpen])

  const fetchPharmacies = async () => {
    setLoadingPharmacies(true)
    try {
      const response = await api.get('/pharmacies')
      console.log('Pharmacies API Response:', response.data)
      setPharmacies(response.data.pharmacies || [])
    } catch (error) {
      console.error('Error fetching pharmacies:', error)
      toast.error('خطا در دریافت لیست داروخانه‌ها')
    } finally {
      setLoadingPharmacies(false)
    }
  }

  const validateForm = (): boolean => {
    const newErrors: Partial<ComplaintFormData> = {}

    if (!formData.complainant_name.trim()) {
      newErrors.complainant_name = 'نام شاکی الزامی است'
    }

    if (!formData.complainant_phone.trim()) {
      newErrors.complainant_phone = 'شماره تلفن الزامی است'
    } else if (!/^[0-9]{11}$/.test(formData.complainant_phone.replace(/[^0-9]/g, ''))) {
      newErrors.complainant_phone = 'شماره تلفن باید 11 رقم باشد'
    }

    if (!formData.national_id.trim()) {
      newErrors.national_id = 'کد ملی الزامی است'
    } else if (!/^[0-9]{10}$/.test(formData.national_id)) {
      newErrors.national_id = 'کد ملی باید 10 رقم باشد'
    }

    if (!formData.pharmacy_id && !formData.pharmacy_name.trim()) {
      newErrors.pharmacy_id = 'انتخاب یا وارد کردن نام داروخانه الزامی است'
      newErrors.pharmacy_name = 'انتخاب یا وارد کردن نام داروخانه الزامی است'
    }

    if (!formData.subject.trim()) {
      newErrors.subject = 'موضوع شکایت الزامی است'
    }

    if (!formData.description.trim()) {
      newErrors.description = 'شرح شکایت الزامی است'
    } else if (formData.description.trim().length < 250) {
      newErrors.description = 'شرح شکایت باید حداقل 250 کاراکتر باشد'
    }

    setErrors(newErrors)
    return Object.keys(newErrors).length === 0
  }

  const generateComplaintCode = (): string => {
    const now = new Date()
    const year = now.getFullYear().toString().slice(-2)
    const month = (now.getMonth() + 1).toString().padStart(2, '0')
    const day = now.getDate().toString().padStart(2, '0')
    const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0')
    return `C${year}${month}${day}${random}`
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    if (!validateForm()) {
      return
    }

    setLoading(true)
    try {
      const complaintData = {
        ...formData,
        complaint_code: generateComplaintCode(),
        status: 'open',
        user_id: user?.user_id
      }

      const response = await api.post('/complaints', complaintData)
      
      if (response.data.success) {
        toast.success(`شکایت با کد ${complaintData.complaint_code} ثبت شد`)
        onSuccess(complaintData.complaint_code)
        onClose()
        // Reset form
        setFormData({
          complainant_name: '',
          complainant_phone: '',
          national_id: '',
          pharmacy_id: '',
          pharmacy_name: '',
          subject: '',
          description: '',
          priority: 'medium'
        })
      } else {
        toast.error(response.data.message || 'خطا در ثبت شکایت')
      }
    } catch (error: any) {
      console.error('Error adding complaint:', error)
      toast.error(error.response?.data?.message || 'خطا در ثبت شکایت')
    } finally {
      setLoading(false)
    }
  }

  const handleInputChange = (field: keyof ComplaintFormData, value: string) => {
    setFormData(prev => ({ ...prev, [field]: value }))
    // Clear error when user starts typing
    if (errors[field]) {
      setErrors(prev => ({ ...prev, [field]: undefined }))
    }
  }

  // Removed unused function getPriorityColor

  if (!isOpen) return null

  return (
    <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-2 sm:p-4">
      <div className="bg-card rounded-lg border border-border max-w-2xl w-full max-h-[95vh] sm:max-h-[90vh] overflow-y-auto">
        {/* Header */}
        <div className="flex items-center justify-between p-6 border-b border-border">
          <h2 className="text-xl font-semibold text-foreground">ثبت شکایت جدید</h2>
          <button
            onClick={onClose}
            className="p-2 hover:bg-muted rounded-lg transition-colors"
          >
            <X className="h-5 w-5" />
          </button>
        </div>

        {/* Form */}
        <form onSubmit={handleSubmit} className="p-6 space-y-6">
          {/* Complainant Info */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {/* Complainant Name */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <User className="inline h-4 w-4 ml-1" />
                نام شاکی *
              </label>
              <input
                type="text"
                value={formData.complainant_name}
                onChange={(e) => handleInputChange('complainant_name', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.complainant_name ? 'border-red-500' : 'border-border'
                }`}
                placeholder="نام و نام خانوادگی"
              />
              {errors.complainant_name && (
                <p className="text-red-500 text-sm mt-1">{errors.complainant_name}</p>
              )}
            </div>

            {/* Complainant Phone */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <Phone className="inline h-4 w-4 ml-1" />
                شماره تلفن *
              </label>
              <input
                type="tel"
                value={formData.complainant_phone}
                onChange={(e) => handleInputChange('complainant_phone', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.complainant_phone ? 'border-red-500' : 'border-border'
                }`}
                placeholder="09123456789"
                dir="ltr"
              />
              {errors.complainant_phone && (
                <p className="text-red-500 text-sm mt-1">{errors.complainant_phone}</p>
              )}
            </div>
          </div>

          {/* National ID */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <FileText className="inline h-4 w-4 ml-1" />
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

          {/* Pharmacy Selection */}
          <div className="space-y-4">
            <label className="block text-sm font-medium text-foreground mb-2">
              <Building className="inline h-4 w-4 ml-1" />
              داروخانه مورد شکایت *
            </label>
            
            {/* Select from existing pharmacies */}
            <div>
              <label className="block text-xs text-muted-foreground mb-2">
                انتخاب از لیست داروخانه‌های موجود:
              </label>
              <SearchableSelect
                options={pharmacies || []}
                value={formData.pharmacy_id || ''}
                onChange={(value: string) => {
                  handleInputChange('pharmacy_id', value)
                  const selectedPharmacy = pharmacies.find((p: any) => p.id === value)
                  if (selectedPharmacy) {
                    handleInputChange('pharmacy_name', selectedPharmacy.name || '')
                  }
                }}
                placeholder="داروخانه را از لیست انتخاب کنید"
                loading={loadingPharmacies || false}
                {...(errors.pharmacy_id && { error: errors.pharmacy_id })}
              />
            </div>
            
            {/* Manual pharmacy name input */}
            <div>
              <label className="block text-xs text-muted-foreground mb-2">
                یا نام داروخانه را وارد کنید:
              </label>
              <input
                type="text"
                value={formData.pharmacy_name}
                onChange={(e) => {
                  handleInputChange('pharmacy_name', e.target.value)
                  if (e.target.value) {
                    handleInputChange('pharmacy_id', '')
                  }
                }}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.pharmacy_name ? 'border-red-500' : 'border-border'
                }`}
                placeholder="نام داروخانه را وارد کنید"
              />
              {errors.pharmacy_name && (
                <p className="text-red-500 text-sm mt-1">{errors.pharmacy_name}</p>
              )}
            </div>
          </div>

          {/* Subject and Priority */}
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            {/* Subject */}
            <div className="md:col-span-2">
              <label className="block text-sm font-medium text-foreground mb-2">
                <MessageSquare className="inline h-4 w-4 ml-1" />
                موضوع شکایت *
              </label>
              <input
                type="text"
                value={formData.subject}
                onChange={(e) => handleInputChange('subject', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.subject ? 'border-red-500' : 'border-border'
                }`}
                placeholder="خلاصه‌ای از موضوع شکایت"
              />
              {errors.subject && (
                <p className="text-red-500 text-sm mt-1">{errors.subject}</p>
              )}
            </div>

            {/* Priority */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <AlertTriangle className="inline h-4 w-4 ml-1" />
                اولویت
              </label>
              <select
                value={formData.priority}
                onChange={(e) => handleInputChange('priority', e.target.value as 'low' | 'medium' | 'high')}
                className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
              >
                <option value="low">پایین</option>
                <option value="medium">متوسط</option>
                <option value="high">بالا</option>
              </select>
            </div>
          </div>

          {/* Description */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <FileText className="inline h-4 w-4 ml-1" />
              شرح کامل شکایت *
            </label>
            <textarea
              value={formData.description}
              onChange={(e) => handleInputChange('description', e.target.value)}
              rows={5}
              className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary resize-none ${
                errors.description ? 'border-red-500' : 'border-border'
              }`}
              placeholder="لطفاً شرح کاملی از شکایت خود ارائه دهید..."
            />
            <div className="flex justify-between items-center mt-1">
              {errors.description ? (
                <p className="text-red-500 text-sm">{errors.description}</p>
              ) : (
                <p className="text-muted-foreground text-sm">حداقل 250 کاراکتر</p>
              )}
              <p className="text-muted-foreground text-sm">
                {formData.description.length} کاراکتر
              </p>
            </div>
          </div>

          {/* Selected Pharmacy Info */}
          {formData.pharmacy_id && (
            <div className="bg-muted/30 p-4 rounded-lg">
              <h4 className="font-medium text-foreground mb-2">اطلاعات داروخانه انتخاب شده:</h4>
              {(() => {
                const selectedPharmacy = pharmacies.find(p => p.id === formData.pharmacy_id)
                return selectedPharmacy ? (
                  <div className="text-sm text-muted-foreground space-y-1">
                    <p><strong>نام:</strong> {selectedPharmacy.name}</p>
                    <p><strong>شماره پروانه:</strong> {selectedPharmacy.license_number}</p>
                    <p><strong>آدرس:</strong> {selectedPharmacy.address}</p>
                  </div>
                ) : null
              })()}
            </div>
          )}

          {/* Priority Info */}
          <div className="bg-blue-50 p-4 rounded-lg border border-blue-200">
            <h4 className="font-medium text-blue-900 mb-2">راهنمای اولویت:</h4>
            <div className="text-sm space-y-1">
              <p className="text-red-600"><strong>بالا:</strong> مسائل فوری که نیاز به رسیدگی سریع دارند</p>
              <p className="text-yellow-600"><strong>متوسط:</strong> مسائل مهم که در زمان معقول باید بررسی شوند</p>
              <p className="text-green-600"><strong>پایین:</strong> مسائل عادی که می‌توانند در نوبت بررسی شوند</p>
            </div>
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
              disabled={loading || loadingPharmacies}
              className="px-6 py-2 bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
            >
              {loading ? (
                <>
                  <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-primary-foreground"></div>
                  در حال ثبت...
                </>
              ) : (
                'ثبت شکایت'
              )}
            </button>
          </div>
        </form>
      </div>
    </div>
  )
}

export default AddComplaintForm