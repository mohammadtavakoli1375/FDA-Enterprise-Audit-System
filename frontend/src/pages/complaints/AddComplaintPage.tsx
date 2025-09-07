import React, { useState } from 'react'
import { ArrowLeft, CheckCircle } from 'lucide-react'
import { useNavigate } from 'react-router-dom'
import AddComplaintForm from '@/components/forms/AddComplaintForm'
import { toast } from 'react-hot-toast'

const AddComplaintPage: React.FC = () => {
  const navigate = useNavigate()
  const [showForm, setShowForm] = useState(true)
  const [isSubmitted, setIsSubmitted] = useState(false)
  const [submittedCode, setSubmittedCode] = useState('')

  const handleSuccess = (complaintCode?: string) => {
    if (complaintCode) {
      setSubmittedCode(complaintCode)
    }
    setIsSubmitted(true)
    setShowForm(false)
    toast.success('شکایت با موفقیت ثبت شد')
  }

  const handleClose = () => {
    navigate('/dashboard')
  }

  if (isSubmitted) {
    return (
      <div className="space-y-6">
        {/* Header */}
        <div className="flex items-center gap-4">
          <button
            onClick={() => navigate('/dashboard')}
            className="p-2 hover:bg-muted rounded-lg transition-colors"
          >
            <ArrowLeft className="h-5 w-5" />
          </button>
          <h1 className="text-3xl font-bold text-foreground">ثبت شکایت</h1>
        </div>

        {/* Success Message */}
        <div className="max-w-2xl mx-auto">
          <div className="bg-green-50 border border-green-200 rounded-lg p-8 text-center">
            <CheckCircle className="h-16 w-16 text-green-600 mx-auto mb-4" />
            <h2 className="text-2xl font-bold text-green-800 mb-2">شکایت با موفقیت ثبت شد</h2>
            <p className="text-green-700 mb-6">
              شکایت شما با موفقیت در سیستم ثبت گردید و کد رهگیری برای شما ارسال شد.
            </p>
            
            <div className="bg-white border border-green-300 rounded-lg p-4 mb-6">
              <p className="text-sm text-gray-600 mb-2">کد رهگیری شکایت:</p>
              <p className="text-lg font-mono font-bold text-green-800">{submittedCode}</p>
            </div>

            <div className="space-y-3">
              <button
                onClick={() => navigate('/complaints/track')}
                className="w-full bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition-colors font-medium"
              >
                رهگیری شکایت
              </button>
              
              <button
                onClick={() => {
                  setIsSubmitted(false)
                  setShowForm(true)
                }}
                className="w-full bg-white text-green-600 border border-green-600 px-6 py-3 rounded-lg hover:bg-green-50 transition-colors font-medium"
              >
                ثبت شکایت جدید
              </button>
              
              <button
                onClick={() => navigate('/dashboard')}
                className="w-full bg-gray-100 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-200 transition-colors font-medium"
              >
                بازگشت به داشبورد
              </button>
            </div>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center gap-4">
        <button
          onClick={() => navigate('/dashboard')}
          className="p-2 hover:bg-muted rounded-lg transition-colors"
        >
          <ArrowLeft className="h-5 w-5" />
        </button>
        <div>
          <h1 className="text-3xl font-bold text-foreground">ثبت شکایت جدید</h1>
          <p className="text-muted-foreground mt-1">
            شکایت خود را از داروخانه‌ها در این بخش ثبت کنید
          </p>
        </div>
      </div>

      {/* Form Container */}
      <div className="max-w-4xl mx-auto">
        <div className="bg-card rounded-lg border border-border p-6">
          <AddComplaintForm
            isOpen={showForm}
            onClose={handleClose}
            onSuccess={handleSuccess}
          />
        </div>
      </div>

      {/* Help Section */}
      <div className="max-w-4xl mx-auto">
        <div className="bg-blue-50 border border-blue-200 rounded-lg p-6">
          <h3 className="text-lg font-semibold text-blue-800 mb-3">راهنمای ثبت شکایت</h3>
          <div className="space-y-2 text-blue-700">
            <p>• تمام فیلدهای ستاره‌دار را تکمیل کنید</p>
            <p>• داروخانه مورد شکایت را از لیست انتخاب نمایید</p>
            <p>• موضوع شکایت را به صورت خلاصه و واضح بنویسید</p>
            <p>• در بخش توضیحات، جزئیات کامل مشکل را شرح دهید</p>
            <p>• پس از ثبت، کد رهگیری برای پیگیری شکایت دریافت خواهید کرد</p>
          </div>
        </div>
      </div>
    </div>
  )
}

export default AddComplaintPage