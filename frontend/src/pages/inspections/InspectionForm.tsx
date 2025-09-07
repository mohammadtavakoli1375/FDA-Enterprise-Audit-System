import React, { useState, useEffect } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import { useForm, Controller } from 'react-hook-form'
import { toast } from 'react-hot-toast'
import { ArrowLeft, Save, CheckCircle, AlertTriangle, XCircle } from 'lucide-react'
import inspectionService, { InspectionFormData } from '@/services/inspectionService'
import inspectionTemplate from '@/utils/forms/pharmacyInspection/pharmacy_inspection.template.json'
import PersianDatePicker from '@/components/ui/PersianDatePicker'
import InspectorSelector from '@/components/ui/InspectorSelector'

interface InspectionFormProps {
  inspectionId?: string
}

interface FieldOption {
  value: string
  label: string
}

interface FormField {
  name: string
  label: string
  type: string
  required: boolean
  options?: FieldOption[]
  validation?: {
    required?: string
    minLength?: { value: number; message: string }
    maxLength?: { value: number; message: string }
    pattern?: { value: string; message: string }
  }
}

const InspectionForm: React.FC<InspectionFormProps> = ({ inspectionId }) => {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()
  const finalInspectionId = inspectionId || id

  const [loading, setLoading] = useState(false)
  const [inspection, setInspection] = useState<any>(null)
  const [currentSection, setCurrentSection] = useState(0)
  const [calculatedScore, setCalculatedScore] = useState<number | null>(null)

  const { control, handleSubmit, watch, setValue, formState: { errors } } = useForm<InspectionFormData>({
    defaultValues: {
      basic_info: {
        inspection_date: new Date().toISOString().split('T')[0],
        inspector_name: '',
        pharmacy_name: '',
        pharmacy_license: '',
        pharmacy_address: ''
      },
      facility_conditions: {
        cleanliness: 'good',
        temperature_control: true,
        lighting: 'adequate',
        ventilation: 'adequate',
        security_measures: true
      },
      staff_compliance: {
        qualified_pharmacist: true,
        staff_training: 'good',
        uniform_compliance: true,
        hygiene_practices: 'good'
      },
      inventory_management: {
        proper_storage: true,
        expiry_date_monitoring: true,
        inventory_records: 'complete',
        controlled_substances: true
      },
      documentation: {
        prescription_records: true,
        dispensing_logs: true,
        regulatory_compliance: 'compliant'
      },
      overall_assessment: {
        overall_score: 85,
        compliance_status: 'compliant',
        recommendations: '',
        follow_up_required: false,
        follow_up_date: ''
      }
    }
  })

  const watchedValues = watch()

  useEffect(() => {
    if (finalInspectionId) {
      fetchInspection()
    }
  }, [finalInspectionId])

  useEffect(() => {
    // Calculate score whenever form values change (excluding overall_assessment to prevent loop)
    // Calculate score whenever form values change (excluding overall_assessment to prevent loop)
    const score = inspectionService.calculateScore(watchedValues)
    setCalculatedScore(score)
    
    // Only update if score actually changed to prevent infinite loop
    if (watchedValues.overall_assessment?.overall_score !== score) {
      setValue('overall_assessment.overall_score', score, { shouldValidate: false })
      setValue('overall_assessment.compliance_status', inspectionService.determineComplianceStatus(score), { shouldValidate: false })
    }
  }, [JSON.stringify(watchedValues), setValue])

  const fetchInspection = async () => {
    if (!finalInspectionId) return

    try {
      setLoading(true)
      const inspectionData = await inspectionService.getInspection(finalInspectionId)
      setInspection(inspectionData)
      
      // Populate form with existing data if available
      if (inspectionData.form_data) {
        Object.keys(inspectionData.form_data).forEach((section) => {
          const sectionData = inspectionData.form_data?.[section as keyof InspectionFormData]
          if (sectionData && typeof sectionData === 'object') {
            Object.keys(sectionData).forEach((field) => {
              setValue(`${section}.${field}` as any, (sectionData as any)[field])
            })
          }
        })
      } else {
        // Populate basic info from inspection data
        setValue('basic_info.inspection_date', inspectionData.inspection_date.split(' ')[0])
        setValue('basic_info.inspector_name', inspectionData.inspector_name)
        setValue('basic_info.pharmacy_name', inspectionData.pharmacy_name)
      }
    } catch (error) {
      console.error('Error fetching inspection:', error)
      toast.error('خطا در دریافت اطلاعات بازرسی')
    } finally {
      setLoading(false)
    }
  }

  const onSubmit = async (data: InspectionFormData) => {
    if (!finalInspectionId) {
      toast.error('شناسه بازرسی یافت نشد')
      return
    }

    try {
      setLoading(true)
      await inspectionService.submitInspectionForm(finalInspectionId, data)
      toast.success('فرم بازرسی با موفقیت ثبت شد')
      navigate('/inspections')
    } catch (error) {
      console.error('Error submitting inspection form:', error)
      toast.error('خطا در ثبت فرم بازرسی')
    } finally {
      setLoading(false)
    }
  }

  const nextSection = () => {
    if (currentSection < inspectionTemplate.sections.length - 1) {
      setCurrentSection(currentSection + 1)
    }
  }

  const prevSection = () => {
    if (currentSection > 0) {
      setCurrentSection(currentSection - 1)
    }
  }

  const getComplianceIcon = (status: string) => {
    switch (status) {
      case 'compliant':
        return <CheckCircle className="h-5 w-5 text-green-500" />
      case 'conditional':
        return <AlertTriangle className="h-5 w-5 text-yellow-500" />
      case 'non_compliant':
        return <XCircle className="h-5 w-5 text-red-500" />
      default:
        return null
    }
  }

  const getComplianceColor = (status: string) => {
    switch (status) {
      case 'compliant':
        return 'text-green-600 bg-green-50 border-green-200'
      case 'conditional':
        return 'text-yellow-600 bg-yellow-50 border-yellow-200'
      case 'non_compliant':
        return 'text-red-600 bg-red-50 border-red-200'
      default:
        return 'text-gray-600 bg-gray-50 border-gray-200'
    }
  }

  if (loading && !inspection) {
    return (
      <div className="flex items-center justify-center h-64">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
      </div>
    )
  }

  const currentSectionData = inspectionTemplate.sections[currentSection]

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-4">
          <button
            onClick={() => navigate('/inspections')}
            className="p-2 hover:bg-muted rounded-lg transition-colors"
          >
            <ArrowLeft className="h-5 w-5" />
          </button>
          <div>
            <h1 className="text-2xl font-bold text-foreground">فرم بازرسی داروخانه</h1>
            {inspection && (
              <p className="text-muted-foreground">
                {inspection.pharmacy_name} - {new Date(inspection.inspection_date).toLocaleDateString('fa-IR')}
              </p>
            )}
          </div>
        </div>
        
        {/* Score Display */}
        {calculatedScore !== null && (
          <div className={`flex items-center gap-3 px-4 py-2 rounded-lg border ${
            getComplianceColor(inspectionService.determineComplianceStatus(calculatedScore))
          }`}>
            {getComplianceIcon(inspectionService.determineComplianceStatus(calculatedScore))}
            <div className="text-center">
              <div className="text-2xl font-bold">{calculatedScore}</div>
              <div className="text-xs">امتیاز کل</div>
            </div>
          </div>
        )}
      </div>

      {/* Progress Bar */}
      <div className="bg-card p-4 rounded-lg border border-border">
        <div className="flex items-center justify-between mb-2">
          <span className="text-sm font-medium">پیشرفت فرم</span>
          <span className="text-sm text-muted-foreground">
            {currentSection + 1} از {inspectionTemplate.sections.length}
          </span>
        </div>
        <div className="w-full bg-muted rounded-full h-2">
          <div
            className="bg-primary h-2 rounded-full transition-all duration-300"
            style={{ width: `${((currentSection + 1) / inspectionTemplate.sections.length) * 100}%` }}
          ></div>
        </div>
        <div className="flex justify-between mt-2 text-xs text-muted-foreground">
          {inspectionTemplate.sections.map((section, index) => (
            <span
              key={section.id}
              className={`cursor-pointer hover:text-foreground transition-colors ${
                index === currentSection ? 'text-primary font-medium' : ''
              }`}
              onClick={() => setCurrentSection(index)}
            >
              {section.title}
            </span>
          ))}
        </div>
      </div>

      {/* Form Section */}
      <form onSubmit={handleSubmit(onSubmit)}>
        <div className="bg-card p-6 rounded-lg border border-border">
          <h2 className="text-xl font-semibold mb-6">{currentSectionData.title}</h2>
          
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            {currentSectionData.fields.map((field: FormField) => (
              <div key={field.name} className={field.type === 'textarea' ? 'md:col-span-2' : ''}>
                <label className="block text-sm font-medium text-foreground mb-2">
                  {field.label}
                  {field.required && <span className="text-red-500 mr-1">*</span>}
                </label>
                
                <Controller
                  name={`${currentSectionData.id}.${field.name}` as any}
                  control={control}
                  rules={{
                    required: field.required ? field.validation?.required || `${field.label} الزامی است` : false,
                    ...(field.validation ? {
                      minLength: field.validation.minLength,
                      maxLength: field.validation.maxLength,
                      pattern: field.validation.pattern ? {
                        value: new RegExp(field.validation.pattern.value),
                        message: field.validation.pattern.message
                      } : undefined
                    } : {})
                  }}
                  render={({ field: controllerField }) => {
                    switch (field.type) {
                      case 'text':
                      case 'number':
                        return (
                          <input
                            {...controllerField}
                            type={field.type}
                            className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                            placeholder={field.label}
                          />
                        )
                      
                      case 'date':
                        return (
                          <PersianDatePicker
                            value={controllerField.value}
                            onChange={controllerField.onChange}
                            placeholder={field.label}
                            className="w-full"
                          />
                        )
                      
                      case 'textarea':
                        return (
                          <textarea
                            {...controllerField}
                            rows={4}
                            className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary resize-none"
                            placeholder={field.label}
                          />
                        )
                      
                      case 'select':
                        return (
                          <select
                            {...controllerField}
                            className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                          >
                            {field.options?.map((option: FieldOption) => (
                              <option key={option.value} value={option.value}>
                                {option.label}
                              </option>
                            ))}
                          </select>
                        )
                      
                      case 'inspector_select':
                        return (
                          <InspectorSelector
                            value={controllerField.value}
                            onChange={(_, inspectorName) => {
                              controllerField.onChange(inspectorName)
                            }}
                            placeholder={field.label}
                            className="w-full"
                          />
                        )
                      
                      case 'checkbox':
                        return (
                          <div className="flex items-center">
                            <input
                              {...controllerField}
                              type="checkbox"
                              checked={controllerField.value}
                              className="h-4 w-4 text-primary focus:ring-primary border-border rounded"
                            />
                            <span className="mr-2 text-sm text-muted-foreground">بله</span>
                          </div>
                        )
                      
                      default:
                        return <div>نوع فیلد پشتیبانی نمی‌شود</div>
                    }
                  }}
                />
                
                {(() => {
                  const sectionErrors = errors[currentSectionData.id as keyof typeof errors]
                  const fieldError = sectionErrors && typeof sectionErrors === 'object' ? (sectionErrors as any)[field.name] : null
                  return fieldError && (
                    <p className="text-red-500 text-sm mt-1">
                      {fieldError.message}
                    </p>
                  )
                })()}
              </div>
            ))}
          </div>
        </div>

        {/* Navigation */}
        <div className="flex justify-between items-center mt-6">
          <button
            type="button"
            onClick={prevSection}
            disabled={currentSection === 0}
            className="px-4 py-2 text-muted-foreground hover:text-foreground transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
          >
            قبلی
          </button>
          
          <div className="flex gap-3">
            {currentSection === inspectionTemplate.sections.length - 1 ? (
              <button
                type="submit"
                disabled={loading}
                className="flex items-center gap-2 px-6 py-2 bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {loading ? (
                  <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-primary-foreground"></div>
                ) : (
                  <Save className="h-4 w-4" />
                )}
                {loading ? 'در حال ثبت...' : 'ثبت فرم'}
              </button>
            ) : (
              <button
                type="button"
                onClick={nextSection}
                className="px-6 py-2 bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 transition-colors"
              >
                بعدی
              </button>
            )}
          </div>
        </div>
      </form>
    </div>
  )
}

export default InspectionForm