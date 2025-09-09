/**
 * Citizen Complaint Creation Page v2
 * Enhanced complaint creation with comprehensive form and API integration
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { toast } from 'react-hot-toast';
import { CheckCircle, AlertCircle, Copy, ArrowRight, Home } from 'lucide-react';
import ComplaintFormV2 from '@/components/forms/ComplaintFormV2';
import { useAuthStore } from '@/store/authStore';
import { getCitizenAPIVersion } from '@/utils/featureFlags';

interface ComplaintFormDataV2 {
  title: string;
  category: string;
  description: string;
  event_date: string;
  event_time?: string;
  pharmacy_id?: string;
  pharmacy_name?: string;
  severity: 'low' | 'medium' | 'high';
  priority: 'normal' | 'urgent' | 'critical';
  location_lat?: number;
  location_lng?: number;
  contact_name?: string | undefined;
  contact_phone?: string | undefined;
  contact_email?: string | undefined;
  is_anonymous: boolean;
  submit_type: 'normal' | 'urgent';
  drug_name?: string;
  irc_code?: string;
  prescription_no?: string;
  invoice_no?: string;
  prescriber_name?: string;
  topic?: string;
  impact_type: 'individual' | 'public';
  notify_via: string[];
}

interface SubmissionResult {
  id: string;
  tracking_code: string;
  status: string;
}

const ComplaintNewV2: React.FC = () => {
  const navigate = useNavigate();
  const { user } = useAuthStore();
  const [loading, setLoading] = useState(false);
  const [submissionResult, setSubmissionResult] = useState<SubmissionResult | null>(null);
  const [isDraftSaved, setIsDraftSaved] = useState(false);
  
  const handleSubmit = async (data: ComplaintFormDataV2, isDraft: boolean = false) => {
    setLoading(true);
    
    try {
      // Get API version
      const apiVersion = await getCitizenAPIVersion();
      const baseUrl = apiVersion === 'v2' ? '/api/v2/citizen/complaints' : '/api/complaints';
      const endpoint = isDraft ? `${baseUrl}/draft` : baseUrl;
      
      // Get auth token
      const token = localStorage.getItem('token');
      if (!token) {
        throw new Error('Authentication token not found');
      }
      
      // Prepare request data
      const requestData = {
        ...data,
        user_id: user?.id
      };
      
      // Submit to API
      const response = await fetch(endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify(requestData)
      });
      
      const result = await response.json();
      
      if (!response.ok) {
        throw new Error(result.message || 'خطا در ارسال شکایت');
      }
      
      if (isDraft) {
        setIsDraftSaved(true);
        toast.success('پیش‌نویس با موفقیت ذخیره شد');
      } else {
        setSubmissionResult(result.data);
        toast.success('شکایت با موفقیت ثبت شد');
        
        // Clear any saved draft
        localStorage.removeItem('complaint_draft_v2');
      }
      
    } catch (error: any) {
      console.error('Submission error:', error);
      
      // Handle validation errors
      if (error.message.includes('validation') || error.message.includes('VALIDATION_ERROR')) {
        toast.error('لطفاً اطلاعات فرم را بررسی و تکمیل کنید');
      } else {
        toast.error(error.message || 'خطا در ارسال شکایت');
      }
    } finally {
      setLoading(false);
    }
  };
  
  const copyTrackingCode = () => {
    if (submissionResult?.tracking_code) {
      navigator.clipboard.writeText(submissionResult.tracking_code);
      toast.success('کد رهگیری کپی شد');
    }
  };
  
  const goToTracking = () => {
    navigate('/citizen/complaints/track');
  };
  
  const goHome = () => {
    navigate('/citizen');
  };
  
  const startNewComplaint = () => {
    setSubmissionResult(null);
    setIsDraftSaved(false);
    localStorage.removeItem('complaint_draft_v2');
    window.location.reload();
  };
  
  // Success page
  if (submissionResult) {
    return (
      <div className="min-h-screen bg-gray-50 flex items-center justify-center p-3 sm:p-4">
        <div className="max-w-md w-full bg-white rounded-lg shadow-lg p-6 sm:p-8 text-center">
          <div className="mb-6">
            <CheckCircle className="w-16 h-16 text-green-500 mx-auto mb-4" />
            <h2 className="text-2xl font-bold text-gray-900 mb-2">
              شکایت با موفقیت ثبت شد
            </h2>
            <p className="text-gray-600">
              شکایت شما در سیستم ثبت شده و در حال بررسی است
            </p>
          </div>
          
          {/* Tracking Code */}
          <div className="bg-gray-50 p-4 rounded-lg mb-6">
            <p className="text-sm text-gray-600 mb-2">کد رهگیری شما:</p>
            <div className="flex items-center justify-center space-x-2 space-x-reverse">
              <span className="text-xl font-mono font-bold text-blue-600">
                {submissionResult.tracking_code}
              </span>
              <button
                onClick={copyTrackingCode}
                className="p-1 text-gray-500 hover:text-gray-700"
                title="کپی کد رهگیری"
              >
                <Copy className="w-4 h-4" />
              </button>
            </div>
            <p className="text-xs text-gray-500 mt-2">
              این کد را برای پیگیری شکایت خود نگه دارید
            </p>
          </div>
          
          {/* Status */}
          <div className="mb-6">
            <div className="inline-flex items-center px-3 py-1 rounded-full text-sm bg-yellow-100 text-yellow-800">
              <AlertCircle className="w-4 h-4 ml-1" />
              وضعیت: {submissionResult.status === 'submitted' ? 'ارسال شده' : submissionResult.status}
            </div>
          </div>
          
          {/* Action Buttons */}
          <div className="space-y-3">
            <button
              onClick={goToTracking}
              className="w-full flex items-center justify-center px-4 py-3 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <ArrowRight className="w-4 h-4 ml-2" />
              مشاهده و پیگیری شکایات
            </button>
            
            <button
              onClick={startNewComplaint}
              className="w-full px-4 py-3 border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              ثبت شکایت جدید
            </button>
            
            <button
              onClick={goHome}
              className="w-full flex items-center justify-center px-4 py-3 text-gray-600 hover:text-gray-800"
            >
              <Home className="w-4 h-4 ml-2" />
              بازگشت به صفحه اصلی
            </button>
          </div>
          
          {/* Additional Info */}
          <div className="mt-8 p-4 bg-blue-50 rounded-lg text-sm text-blue-800">
            <p className="font-medium mb-2">اطلاعات مهم:</p>
            <ul className="text-right space-y-1">
              <li>• شکایت شما ظرف 24 ساعت بررسی خواهد شد</li>
              <li>• در صورت نیاز به اطلاعات بیشتر با شما تماس گرفته خواهد شد</li>
              <li>• می‌توانید از طریق کد رهگیری وضعیت شکایت را پیگیری کنید</li>
            </ul>
          </div>
        </div>
      </div>
    );
  }
  
  // Main form page
  return (
    <div className="min-h-screen bg-gray-50 py-4 sm:py-8 pb-20 lg:pb-8">
      <div className="container mx-auto px-3 sm:px-4">
        {/* Header */}
        <div className="mb-6 sm:mb-8">
          <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
            <div>
              <h1 className="text-2xl sm:text-3xl font-bold text-gray-900">
                ثبت شکایت جدید
              </h1>
              <p className="text-gray-600 mt-1 sm:mt-2 text-sm sm:text-base">
                فرم پیشرفته ثبت شکایت با امکانات جامع
              </p>
            </div>
            
            {/* Version indicator */}
            <div className="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-medium self-start sm:self-auto">
              نسخه 2.0
            </div>
          </div>
          
          {/* Draft indicator */}
          {isDraftSaved && (
            <div className="mt-4 p-3 bg-green-50 border border-green-200 rounded-md">
              <div className="flex items-center">
                <CheckCircle className="w-5 h-5 text-green-500 ml-2" />
                <span className="text-green-800 text-sm">
                  پیش‌نویس شما ذخیره شد. می‌توانید بعداً ادامه دهید.
                </span>
              </div>
            </div>
          )}
        </div>
        
        {/* Form */}
        <ComplaintFormV2
          onSubmit={handleSubmit}
          loading={loading}
        />
        
        {/* Help Section */}
        <div className="mt-12 bg-white rounded-lg shadow-sm p-6">
          <h3 className="text-lg font-semibold text-gray-900 mb-4">
            راهنمای تکمیل فرم
          </h3>
          
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-gray-600">
            <div>
              <h4 className="font-medium text-gray-900 mb-2">نکات مهم:</h4>
              <ul className="space-y-1">
                <li>• عنوان شکایت را واضح و مختصر بنویسید</li>
                <li>• دسته‌بندی مناسب را انتخاب کنید</li>
                <li>• توضیحات کامل و دقیق ارائه دهید</li>
                <li>• تاریخ و زمان رویداد را صحیح وارد کنید</li>
              </ul>
            </div>
            
            <div>
              <h4 className="font-medium text-gray-900 mb-2">امکانات فرم:</h4>
              <ul className="space-y-1">
                <li>• ذخیره خودکار پیش‌نویس</li>
                <li>• پیش‌نمایش قبل از ارسال</li>
                <li>• امکان ثبت ناشناس</li>
                <li>• انتخاب روش‌های اطلاع‌رسانی</li>
              </ul>
            </div>
          </div>
          
          <div className="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-md">
            <div className="flex items-start">
              <AlertCircle className="w-5 h-5 text-yellow-500 ml-2 mt-0.5 flex-shrink-0" />
              <div className="text-sm text-yellow-800">
                <p className="font-medium mb-1">توجه:</p>
                <p>
                  اطلاعات ارائه شده در این فرم محرمانه بوده و تنها برای بررسی شکایت شما استفاده خواهد شد.
                  در صورت انتخاب گزینه "ثبت ناشناس"، هیچ اطلاعات شخصی شما ذخیره نخواهد شد.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default ComplaintNewV2;