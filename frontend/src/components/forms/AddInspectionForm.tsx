import React, { useState, useEffect } from 'react'
import { X, FileText, Building, Clock } from 'lucide-react'
import api from '@/services/apiClient'
import { toast } from 'react-hot-toast'
import PersianDatePicker from '@/components/ui/PersianDatePicker'
import InspectorSelector from '@/components/ui/InspectorSelector'

interface AddInspectionFormProps {
  isOpen: boolean
  onClose: () => void
  onSuccess: () => void
}

interface InspectionFormData {
  pharmacy_id: string
  inspector_id: string
  inspector_name: string
  inspection_date: string
  inspection_time: string
  notes: string
}

interface Pharmacy {
  id: string
  name: string
  license_number: string
  address: string
}

const AddInspectionForm: React.FC<AddInspectionFormProps> = ({ isOpen, onClose, onSuccess }) => {
  const [formData, setFormData] = useState<InspectionFormData>({
    pharmacy_id: '',
    inspector_id: '',
    inspector_name: '',
    inspection_date: '',
    inspection_time: '',
    notes: ''
  })
  const [pharmacies, setPharmacies] = useState<Pharmacy[]>([])
  const [loading, setLoading] = useState(false)
  const [loadingPharmacies, setLoadingPharmacies] = useState(false)
  const [errors, setErrors] = useState<Partial<InspectionFormData & { inspector_id: string }>>({})

  useEffect(() => {
    if (isOpen) {
      fetchPharmacies()
    }
  }, [isOpen])

  const fetchPharmacies = async () => {
    setLoadingPharmacies(true)
    try {
      const response = await api.get('/pharmacies')
      setPharmacies(response.data.data || [])
    } catch (error) {
      console.error('Error fetching pharmacies:', error)
      toast.error('خطا در دریافت لیست داروخانه‌ها')
    } finally {
      setLoadingPharmacies(false)
    }
  }

  const validateForm = (): boolean => {
    const newErrors: Partial<InspectionFormData & { inspector_id: string }> = {}

    if (!formData.pharmacy_id) {
      newErrors.pharmacy_id = 'انتخاب داروخانه الزامی است'
    }

    if (!formData.inspector_id) {
      newErrors.inspector_id = 'انتخاب بازرس الزامی است'
    }

    if (!formData.inspection_date) {
      newErrors.inspection_date = 'تاریخ بازرسی الزامی است'
    } else {
      const selectedDate = new Date(formData.inspection_date)
      const today = new Date()
      today.setHours(0, 0, 0, 0)
      
      if (selectedDate < today) {
        newErrors.inspection_date = 'تاریخ بازرسی نمی‌تواند در گذشته باشد'
      }
    }

    if (!formData.inspection_time) {
      newErrors.inspection_time = 'زمان بازرسی الزامی است'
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
      // Combine date and time
      const inspectionDateTime = `${formData.inspection_date} ${formData.inspection_time}`
      
      const inspectionData = {
        pharmacy_id: formData.pharmacy_id,
        inspector_id: formData.inspector_id,
        inspector_name: formData.inspector_name,
        inspection_date: inspectionDateTime,
        status: 'scheduled',
        notes: formData.notes
      }

      const response = await api.post('/inspections', inspectionData)
      
      if (response.data.success) {
        toast.success('بازرسی با موفقیت برنامه‌ریزی شد')
        onSuccess()
        onClose()
        // Reset form
        setFormData({
          pharmacy_id: '',
          inspector_id: '',
          inspector_name: '',
          inspection_date: '',
          inspection_time: '',
          notes: ''
        })
      } else {
        toast.error(response.data.message || 'خطا در ثبت بازرسی')
      }
    } catch (error: any) {
      console.error('Error adding inspection:', error)
      toast.error(error.response?.data?.message || 'خطا در ثبت بازرسی')
    } finally {
      setLoading(false)
    }
  }

  const handleInputChange = (field: keyof InspectionFormData, value: string) => {
    setFormData(prev => ({ ...prev, [field]: value }))
    // Clear error when user starts typing
    if (errors[field as keyof typeof errors]) {
      setErrors(prev => ({ ...prev, [field]: undefined }))
    }
  }

  // تابع جداگانه برای انتخاب بازرس
  const handleInspectorSelect = (inspectorId: string, inspectorName: string) => {
    setFormData(prev => ({ 
      ...prev, 
      inspector_id: inspectorId,
      inspector_name: inspectorName 
    }))
    // Clear error when inspector is selected
    if (errors.inspector_id) {
      const newErrors = { ...errors }
      delete newErrors.inspector_id
      setErrors(newErrors)
    }
  }

  // Get today's date in YYYY-MM-DD format
  const getTodayDate = () => {
    const today = new Date()
    return today.toISOString().split('T')[0]
  }

  if (!isOpen) return null

  return (
    <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div className="bg-card rounded-lg border border-border max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        {/* Header */}
        <div className="flex items-center justify-between p-6 border-b border-border">
          <h2 className="text-xl font-semibold text-foreground">برنامه‌ریزی بازرسی جدید</h2>
          <button
            onClick={onClose}
            className="p-2 hover:bg-muted rounded-lg transition-colors"
          >
            <X className="h-5 w-5" />
          </button>
        </div>

        {/* Form */}
        <form onSubmit={handleSubmit} className="p-6 space-y-6">
          {/* Pharmacy Selection */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <Building className="inline h-4 w-4 ml-1" />
              داروخانه *
            </label>
            {loadingPharmacies ? (
              <div className="flex items-center justify-center py-8">
                <div className="animate-spin rounded-full h-6 w-6 border-b-2 border-primary"></div>
                <span className="mr-2 text-muted-foreground">در حال بارگذاری داروخانه‌ها...</span>
              </div>
            ) : (
              <select
                value={formData.pharmacy_id}
                onChange={(e) => handleInputChange('pharmacy_id', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.pharmacy_id ? 'border-red-500' : 'border-border'
                }`}
              >
                <option value="">داروخانه را انتخاب کنید</option>
                {pharmacies.map((pharmacy) => (
                  <option key={pharmacy.id} value={pharmacy.id}>
                    {pharmacy.name} - {pharmacy.license_number}
                  </option>
                ))}
              </select>
            )}
            {errors.pharmacy_id && (
              <p className="text-red-500 text-sm mt-1">{errors.pharmacy_id}</p>
            )}
          </div>

          {/* Inspector Selection */}
          <div>
            <InspectorSelector
              label="بازرس *"
              value={formData.inspector_id}
              onChange={handleInspectorSelect}
              error={errors.inspector_id || undefined}
              placeholder="انتخاب بازرس"
              required
            />
          </div>

          {/* Inspection Date and Time */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {/* Date */}
            <div>
              <PersianDatePicker
                label="تاریخ بازرسی *"
                value={formData.inspection_date}
                onChange={(date) => handleInputChange('inspection_date', date)}
                minDate={getTodayDate()}
                error={errors.inspection_date || undefined}
                placeholder="انتخاب تاریخ بازرسی"
              />
            </div>

            {/* Time */}
            <div>
              <label className="block text-sm font-medium text-foreground mb-2">
                <Clock className="inline h-4 w-4 ml-1" />
                زمان بازرسی *
              </label>
              <input
                type="time"
                value={formData.inspection_time}
                onChange={(e) => handleInputChange('inspection_time', e.target.value)}
                className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary ${
                  errors.inspection_time ? 'border-red-500' : 'border-border'
                }`}
              />
              {errors.inspection_time && (
                <p className="text-red-500 text-sm mt-1">{errors.inspection_time}</p>
              )}
            </div>
          </div>

          {/* Notes */}
          <div>
            <label className="block text-sm font-medium text-foreground mb-2">
              <FileText className="inline h-4 w-4 ml-1" />
              یادداشت‌ها (اختیاری)
            </label>
            <textarea
              value={formData.notes}
              onChange={(e) => handleInputChange('notes', e.target.value)}
              rows={4}
              className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary resize-none"
              placeholder="توضیحات اضافی در مورد بازرسی..."
            />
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
                'برنامه‌ریزی بازرسی'
              )}
            </button>
          </div>
        </form>
      </div>
    </div>
  )
}

export default AddInspectionForm