/**
 * Citizen Complaint Form v2
 * Enhanced complaint form with comprehensive fields and validation
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

import React, { useState, useEffect } from 'react';
import { useForm, Controller } from 'react-hook-form';
import { yupResolver } from '@hookform/resolvers/yup';
import * as yup from 'yup';
import {
  Calendar,
  User,
  Phone,
  Mail,
  Save,
  Send,
  Eye,
  EyeOff,
  Building,
  FileText,
  Bell
} from 'lucide-react';
import { getCitizenAPIVersion } from '@/utils/featureFlags';

// Form data interface
interface ComplaintFormData {
  // Basic information
  title: string;
  category: string;
  description: string;
  
  // Event details
  event_date: string;
  event_time?: string;
  
  // Pharmacy information
  pharmacy_id?: string;
  pharmacy_name?: string;
  
  // Severity and priority
  severity: 'low' | 'medium' | 'high';
  priority: 'normal' | 'urgent' | 'critical';
  
  // Location
  location_lat?: number;
  location_lng?: number;
  
  // Contact information
  contact_name?: string | undefined;
  contact_phone?: string | undefined;
  contact_email?: string | undefined;
  is_anonymous: boolean;
  
  // Submission details
  submit_type: 'normal' | 'urgent';
  
  // Drug information
  drug_name?: string;
  irc_code?: string;
  prescription_no?: string;
  invoice_no?: string;
  prescriber_name?: string;
  
  // Additional fields
  topic?: string;
  impact_type: 'individual' | 'public';
  notify_via: string[];
}

// Validation schema
const validationSchema = yup.object({
  title: yup.string().required('عنوان شکایت الزامی است').min(5, 'عنوان باید حداقل 5 کاراکتر باشد'),
  category: yup.string().required('دسته‌بندی الزامی است'),
  description: yup.string().required('توضیحات الزامی است').min(10, 'توضیحات باید حداقل 10 کاراکتر باشد'),
  event_date: yup.string().required('تاریخ رویداد الزامی است'),
  event_time: yup.string().optional(),
  pharmacy_name: yup.string().optional(),
  severity: yup.string().oneOf(['low', 'medium', 'high']).required(),
  priority: yup.string().oneOf(['normal', 'urgent', 'critical']).required(),
  contact_name: yup.string().when('is_anonymous', {
    is: false,
    then: (schema: yup.StringSchema) => schema.required('نام تماس الزامی است'),
    otherwise: (schema: yup.StringSchema) => schema.optional()
  }),
  contact_phone: yup.string().when('is_anonymous', {
    is: false,
    then: (schema: yup.StringSchema) => schema.matches(/^[0-9+\-\s()]+$/, 'فرمت شماره تماس صحیح نیست'),
    otherwise: (schema: yup.StringSchema) => schema.optional()
  }),
  contact_email: yup.string().email('فرمت ایمیل صحیح نیست').optional(),
  is_anonymous: yup.boolean().required(),
  submit_type: yup.string().oneOf(['normal', 'urgent']).required(),
  impact_type: yup.string().oneOf(['individual', 'public']).required(),
  notify_via: yup.array().of(yup.string()).min(1, 'حداقل یک روش اطلاع‌رسانی انتخاب کنید')
});

// Categories
const categories = [
  { value: 'pricing', label: 'قیمت‌گذاری' },
  { value: 'shortage', label: 'کمبود دارو' },
  { value: 'quality', label: 'کیفیت دارو' },
  { value: 'staff_behavior', label: 'رفتار پرسنل' },
  { value: 'hygiene', label: 'بهداشت' },
  { value: 'other', label: 'سایر' }
];

// Severity levels
const severityLevels = [
  { value: 'low', label: 'کم', color: 'text-green-600' },
  { value: 'medium', label: 'متوسط', color: 'text-yellow-600' },
  { value: 'high', label: 'بالا', color: 'text-red-600' }
];

// Priority levels (unused but kept for future use)
// const priorityLevels = [
//   { value: 'normal', label: 'عادی' },
//   { value: 'urgent', label: 'فوری' },
//   { value: 'critical', label: 'بحرانی' }
// ];

// Notification methods
const notificationMethods = [
  { value: 'inapp', label: 'اطلاع‌رسانی درون‌برنامه‌ای', icon: Bell },
  { value: 'email', label: 'ایمیل', icon: Mail },
  { value: 'sms', label: 'پیامک', icon: Phone }
];

interface ComplaintFormV2Props {
  onSubmit: (data: ComplaintFormData, isDraft: boolean) => Promise<void>;
  loading?: boolean;
  initialData?: Partial<ComplaintFormData>;
}

const ComplaintFormV2: React.FC<ComplaintFormV2Props> = ({
  onSubmit,
  loading = false,
  initialData
}) => {
  const [showPreview, setShowPreview] = useState(false);
  const [autoSaveEnabled] = useState(true);
  const [lastSaved, setLastSaved] = useState<Date | null>(null);
  const [apiVersion, setApiVersion] = useState('v1');
  
  const {
    control,
    handleSubmit,
    watch,
    setValue,
    getValues,
    formState: { errors, isDirty }
  } = useForm<ComplaintFormData>({
    resolver: yupResolver(validationSchema) as any,
    defaultValues: {
      severity: 'medium',
      priority: 'normal',
      impact_type: 'individual',
      is_anonymous: false,
      submit_type: 'normal',
      notify_via: ['inapp'],
      ...initialData
    }
  });
  
  const watchedValues = watch();
  const isAnonymous = watch('is_anonymous');
  
  // Get API version on mount
  useEffect(() => {
    getCitizenAPIVersion().then(setApiVersion);
  }, []);
  
  // Auto-save functionality
  useEffect(() => {
    if (autoSaveEnabled && isDirty) {
      const timer = setTimeout(() => {
        const formData = getValues();
        localStorage.setItem('complaint_draft_v2', JSON.stringify(formData));
        setLastSaved(new Date());
      }, 2000);
      
      return () => clearTimeout(timer);
    }
    return () => {}; // Always return cleanup function
  }, [watchedValues, autoSaveEnabled, isDirty, getValues]);
  
  // Load draft on mount
  useEffect(() => {
    const savedDraft = localStorage.getItem('complaint_draft_v2');
    if (savedDraft && !initialData) {
      try {
        const draftData = JSON.parse(savedDraft);
        Object.keys(draftData).forEach(key => {
          setValue(key as keyof ComplaintFormData, draftData[key]);
        });
      } catch (error) {
        console.error('Failed to load draft:', error);
      }
    }
    
    // Return cleanup function (optional)
    return () => {
      // Cleanup if needed
    };
  }, [setValue, initialData]);
  
  const handleFormSubmit = async (data: ComplaintFormData, isDraft: boolean = false) => {
    try {
      await onSubmit(data, isDraft);
      
      // Clear draft after successful submission
      if (!isDraft) {
        localStorage.removeItem('complaint_draft_v2');
      }
    } catch (error) {
      console.error('Form submission error:', error);
    }
  };
  
  const handleSaveDraft = () => {
    const formData = getValues();
    handleFormSubmit(formData, true);
  };
  
  const clearDraft = () => {
    localStorage.removeItem('complaint_draft_v2');
    window.location.reload();
  };
  
  return (
    <div className="max-w-4xl mx-auto p-6 bg-white rounded-lg shadow-lg">
      {/* Header */}
      <div className="mb-8">
        <h2 className="text-2xl font-bold text-gray-900 mb-2">
          فرم ثبت شکایت جدید
        </h2>
        <p className="text-gray-600">
          لطفاً اطلاعات شکایت خود را با دقت تکمیل کنید
        </p>
        
        {/* Auto-save indicator */}
        {lastSaved && (
          <div className="mt-2 text-sm text-green-600">
            آخرین ذخیره خودکار: {lastSaved.toLocaleTimeString('fa-IR')}
          </div>
        )}
      </div>
      
      <form onSubmit={handleSubmit((data) => handleFormSubmit(data as ComplaintFormData, false))} className="space-y-8">
        {/* Basic Information */}
        <div className="bg-gray-50 p-4 sm:p-6 rounded-lg">
          <h3 className="text-lg font-semibold mb-4 flex items-center">
            <FileText className="w-5 h-5 ml-2" />
            اطلاعات پایه
          </h3>
          
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            {/* Title */}
            <div className="lg:col-span-2">
              <label className="block text-sm font-medium text-gray-700 mb-2">
                عنوان شکایت *
              </label>
              <Controller
                name="title"
                control={control}
                render={({ field }) => (
                  <input
                    {...field}
                    type="text"
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    placeholder="عنوان مختصر و واضح برای شکایت خود وارد کنید"
                  />
                )}
              />
              {errors.title && (
                <p className="mt-1 text-sm text-red-600">{errors.title.message}</p>
              )}
            </div>
            
            {/* Category */}
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                دسته‌بندی *
              </label>
              <Controller
                name="category"
                control={control}
                render={({ field }) => (
                  <select
                    {...field}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  >
                    <option value="">انتخاب کنید</option>
                    {categories.map(cat => (
                      <option key={cat.value} value={cat.value}>
                        {cat.label}
                      </option>
                    ))}
                  </select>
                )}
              />
              {errors.category && (
                <p className="mt-1 text-sm text-red-600">{errors.category.message}</p>
              )}
            </div>
            
            {/* Severity */}
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                شدت مسئله
              </label>
              <Controller
                name="severity"
                control={control}
                render={({ field }) => (
                  <select
                    {...field}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  >
                    {severityLevels.map(level => (
                      <option key={level.value} value={level.value}>
                        {level.label}
                      </option>
                    ))}
                  </select>
                )}
              />
            </div>
          </div>
          
          {/* Description */}
          <div className="mt-6">
            <label className="block text-sm font-medium text-gray-700 mb-2">
              توضیحات کامل *
            </label>
            <Controller
              name="description"
              control={control}
              render={({ field }) => (
                <textarea
                  {...field}
                  rows={4}
                  className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  placeholder="توضیحات کاملی از مسئله، شرایط رخداد، و جزئیات مربوطه ارائه دهید"
                />
              )}
            />
            {errors.description && (
              <p className="mt-1 text-sm text-red-600">{errors.description.message}</p>
            )}
          </div>
        </div>
        
        {/* Event Details */}
        <div className="bg-gray-50 p-4 sm:p-6 rounded-lg">
          <h3 className="text-lg font-semibold mb-4 flex items-center">
            <Calendar className="w-5 h-5 ml-2" />
            جزئیات رویداد
          </h3>
          
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            {/* Event Date */}
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                تاریخ رویداد *
              </label>
              <Controller
                name="event_date"
                control={control}
                render={({ field }) => (
                  <input
                    {...field}
                    type="date"
                    max={new Date().toISOString().split('T')[0]}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  />
                )}
              />
              {errors.event_date && (
                <p className="mt-1 text-sm text-red-600">{errors.event_date.message}</p>
              )}
            </div>
            
            {/* Event Time */}
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                زمان رویداد (اختیاری)
              </label>
              <Controller
                name="event_time"
                control={control}
                render={({ field }) => (
                  <input
                    {...field}
                    type="time"
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  />
                )}
              />
            </div>
          </div>
        </div>
        
        {/* Pharmacy Information */}
        <div className="bg-gray-50 p-4 sm:p-6 rounded-lg">
          <h3 className="text-lg font-semibold mb-4 flex items-center">
            <Building className="w-5 h-5 ml-2" />
            اطلاعات داروخانه
          </h3>
          
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-2">
              نام داروخانه
            </label>
            <Controller
              name="pharmacy_name"
              control={control}
              render={({ field }) => (
                <input
                  {...field}
                  type="text"
                  className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  placeholder="نام داروخانه مربوطه را وارد کنید"
                />
              )}
            />
          </div>
        </div>
        
        {/* Contact Information */}
        <div className="bg-gray-50 p-4 sm:p-6 rounded-lg">
          <h3 className="text-lg font-semibold mb-4 flex items-center">
            <User className="w-5 h-5 ml-2" />
            اطلاعات تماس
          </h3>
          
          {/* Anonymous checkbox */}
          <div className="mb-4">
            <Controller
              name="is_anonymous"
              control={control}
              render={({ field }) => (
                <label className="flex items-center">
                  <input
                    type="checkbox"
                    checked={field.value}
                    onChange={field.onChange}
                    className="ml-2 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                  />
                  <span className="text-sm text-gray-700">
                    ثبت شکایت به صورت ناشناس
                  </span>
                </label>
              )}
            />
          </div>
          
          {!isAnonymous && (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
              {/* Contact Name */}
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  نام و نام خانوادگی *
                </label>
                <Controller
                  name="contact_name"
                  control={control}
                  render={({ field }) => (
                    <input
                      {...field}
                      type="text"
                      className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                      placeholder="نام کامل"
                    />
                  )}
                />
                {errors.contact_name && (
                  <p className="mt-1 text-sm text-red-600">{errors.contact_name.message}</p>
                )}
              </div>
              
              {/* Contact Phone */}
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  شماره تماس
                </label>
                <Controller
                  name="contact_phone"
                  control={control}
                  render={({ field }) => (
                    <input
                      {...field}
                      type="tel"
                      className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                      placeholder="09123456789"
                    />
                  )}
                />
                {errors.contact_phone && (
                  <p className="mt-1 text-sm text-red-600">{errors.contact_phone.message}</p>
                )}
              </div>
              
              {/* Contact Email */}
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  ایمیل (اختیاری)
                </label>
                <Controller
                  name="contact_email"
                  control={control}
                  render={({ field }) => (
                    <input
                      {...field}
                      type="email"
                      className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                      placeholder="example@email.com"
                    />
                  )}
                />
                {errors.contact_email && (
                  <p className="mt-1 text-sm text-red-600">{errors.contact_email.message}</p>
                )}
              </div>
            </div>
          )}
        </div>
        
        {/* Priority and Impact */}
        <div className="bg-gray-50 p-4 sm:p-6 rounded-lg">
          <h3 className="text-lg font-semibold mb-4 flex items-center">
            <FileText className="w-5 h-5 ml-2" />
            اولویت و تأثیر
          </h3>
          
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            {/* Priority */}
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                اولویت شکایت
              </label>
              <Controller
                name="priority"
                control={control}
                render={({ field }) => (
                  <select
                    {...field}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  >
                    <option value="normal">عادی</option>
                    <option value="urgent">فوری</option>
                    <option value="critical">بحرانی</option>
                  </select>
                )}
              />
            </div>
            
            {/* Impact Type */}
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                نوع تأثیر
              </label>
              <Controller
                name="impact_type"
                control={control}
                render={({ field }) => (
                  <select
                    {...field}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  >
                    <option value="individual">فردی</option>
                    <option value="public">عمومی</option>
                  </select>
                )}
              />
            </div>
          </div>
        </div>
        
        {/* File Upload */}
        <div className="bg-gray-50 p-4 sm:p-6 rounded-lg">
          <h3 className="text-lg font-semibold mb-4 flex items-center">
            <FileText className="w-5 h-5 ml-2" />
            آپلود مدارک و تصاویر
          </h3>
          
          <div className="space-y-4">
            <div className="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
              <input
                type="file"
                multiple
                accept="image/*,.pdf,.doc,.docx,.txt"
                className="hidden"
                id="file-upload"
                onChange={(e) => {
                  // Handle file upload logic here
                  console.log('Files selected:', e.target.files);
                }}
              />
              <label
                htmlFor="file-upload"
                className="cursor-pointer flex flex-col items-center space-y-2"
              >
                <FileText className="w-8 h-8 text-gray-400" />
                <span className="text-sm text-gray-600">
                  کلیک کنید یا فایل‌ها را اینجا بکشید
                </span>
                <span className="text-xs text-gray-500">
                  حداکثر 5 فایل، هر کدام تا 5MB (تصاویر، PDF، Word، متن)
                </span>
              </label>
            </div>
            
            {/* File preview area */}
            <div className="space-y-2">
              {/* This would show uploaded files */}
            </div>
          </div>
        </div>

        {/* Notification Preferences */}
        <div className="bg-gray-50 p-4 sm:p-6 rounded-lg">
          <h3 className="text-lg font-semibold mb-4 flex items-center">
            <Bell className="w-5 h-5 ml-2" />
            تنظیمات اطلاع‌رسانی
          </h3>
          
          <div className="space-y-3">
            <p className="text-sm text-gray-600 mb-4">
              روش‌های مورد نظر خود برای دریافت اطلاع‌رسانی‌ها را انتخاب کنید:
            </p>
            
            <Controller
              name="notify_via"
              control={control}
              render={({ field }) => (
                <div className="space-y-2">
                  {notificationMethods.map(method => {
                    const Icon = method.icon;
                    return (
                      <label key={method.value} className="flex items-center">
                        <input
                          type="checkbox"
                          checked={field.value.includes(method.value)}
                          onChange={(e) => {
                            if (e.target.checked) {
                              field.onChange([...field.value, method.value]);
                            } else {
                              field.onChange(field.value.filter(v => v !== method.value));
                            }
                          }}
                          className="ml-2 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                        />
                        <Icon className="w-4 h-4 ml-2 text-gray-500" />
                        <span className="text-sm text-gray-700">{method.label}</span>
                      </label>
                    );
                  })}
                </div>
              )}
            />
            {errors.notify_via && (
              <p className="mt-1 text-sm text-red-600">{errors.notify_via.message}</p>
            )}
          </div>
        </div>
        
        {/* Action Buttons */}
        <div className="flex flex-col sm:flex-row gap-4 pt-6 border-t">
          <button
            type="button"
            onClick={handleSaveDraft}
            disabled={loading}
            className="flex items-center justify-center px-6 py-3 border border-gray-300 rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-50"
          >
            <Save className="w-4 h-4 ml-2" />
            ذخیره پیش‌نویس
          </button>
          
          <button
            type="button"
            onClick={() => setShowPreview(!showPreview)}
            className="flex items-center justify-center px-6 py-3 border border-gray-300 rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            {showPreview ? <EyeOff className="w-4 h-4 ml-2" /> : <Eye className="w-4 h-4 ml-2" />}
            {showPreview ? 'مخفی کردن پیش‌نمایش' : 'پیش‌نمایش'}
          </button>
          
          <button
            type="submit"
            disabled={loading}
            className="flex items-center justify-center px-6 py-3 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-50 flex-1"
          >
            <Send className="w-4 h-4 ml-2" />
            {loading ? 'در حال ارسال...' : 'ارسال شکایت'}
          </button>
        </div>
        
        {/* Draft management */}
        <div className="flex flex-col sm:flex-row sm:justify-between sm:items-center pt-4 text-sm text-gray-500 space-y-2 sm:space-y-0">
          <div className="flex flex-col sm:flex-row sm:items-center space-y-1 sm:space-y-0 sm:space-x-4 sm:space-x-reverse">
            <div className="flex items-center">
              <div className={`w-2 h-2 rounded-full ml-2 ${autoSaveEnabled ? 'bg-green-500' : 'bg-gray-400'}`}></div>
              <span className="text-xs sm:text-sm">{autoSaveEnabled ? 'ذخیره خودکار فعال' : 'ذخیره خودکار غیرفعال'}</span>
            </div>
            {lastSaved && (
              <div className="text-xs text-gray-400">
                آخرین ذخیره: {lastSaved.toLocaleTimeString('fa-IR')}
              </div>
            )}
          </div>
          <button
            type="button"
            onClick={clearDraft}
            className="text-red-600 hover:text-red-800 text-xs sm:text-sm self-start sm:self-auto"
          >
            پاک کردن پیش‌نویس
          </button>
        </div>
      </form>
      
      {/* Preview Modal */}
      {showPreview && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-2 sm:p-4 z-50">
          <div className="bg-white rounded-lg max-w-2xl w-full max-h-[90vh] sm:max-h-[80vh] overflow-y-auto p-4 sm:p-6">
            <div className="flex justify-between items-center mb-4">
              <h3 className="text-lg font-semibold">پیش‌نمایش شکایت</h3>
              <button
                onClick={() => setShowPreview(false)}
                className="text-gray-500 hover:text-gray-700"
              >
                <EyeOff className="w-5 h-5" />
              </button>
            </div>
            
            <div className="space-y-4 text-sm">
              <div><strong>عنوان:</strong> {watchedValues.title || 'وارد نشده'}</div>
              <div><strong>دسته‌بندی:</strong> {categories.find(c => c.value === watchedValues.category)?.label || 'انتخاب نشده'}</div>
              <div><strong>توضیحات:</strong> {watchedValues.description || 'وارد نشده'}</div>
              <div><strong>تاریخ رویداد:</strong> {watchedValues.event_date || 'وارد نشده'}</div>
              {watchedValues.event_time && <div><strong>زمان رویداد:</strong> {watchedValues.event_time}</div>}
              {watchedValues.pharmacy_name && <div><strong>داروخانه:</strong> {watchedValues.pharmacy_name}</div>}
              <div><strong>شدت:</strong> {severityLevels.find(s => s.value === watchedValues.severity)?.label}</div>
              <div><strong>اولویت:</strong> {watchedValues.priority === 'normal' ? 'عادی' : watchedValues.priority === 'urgent' ? 'فوری' : 'بحرانی'}</div>
              <div><strong>نوع تأثیر:</strong> {watchedValues.impact_type === 'individual' ? 'فردی' : 'عمومی'}</div>
              <div><strong>نوع ثبت:</strong> {watchedValues.is_anonymous ? 'ناشناس' : 'با هویت'}</div>
              {!watchedValues.is_anonymous && watchedValues.contact_name && (
                <div><strong>نام تماس:</strong> {watchedValues.contact_name}</div>
              )}
              <div><strong>روش‌های اطلاع‌رسانی:</strong> {watchedValues.notify_via?.map(method => 
                notificationMethods.find(m => m.value === method)?.label
              ).join(', ')}</div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};

export default ComplaintFormV2;