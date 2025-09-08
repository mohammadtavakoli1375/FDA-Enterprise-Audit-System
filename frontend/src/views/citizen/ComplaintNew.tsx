import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuthStore } from '../../store/authStore';

interface ComplaintFormData {
  title: string;
  description: string;
  category: string;
  attachments: string[];
}

const ComplaintNew: React.FC = () => {
  const navigate = useNavigate();
  const { token } = useAuthStore();
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [trackingCode, setTrackingCode] = useState<string | null>(null);
  const [formData, setFormData] = useState<ComplaintFormData>({
    title: '',
    description: '',
    category: '',
    attachments: []
  });

  const categories = [
    { value: '', label: 'انتخاب دسته‌بندی' },
    { value: 'expired_medicine', label: 'فروش داروی منقضی شده' },
    { value: 'hygiene_violation', label: 'عدم رعایت بهداشت' },
    { value: 'wrong_pricing', label: 'قیمت‌گذاری نادرست' },
    { value: 'medicine_shortage', label: 'عدم موجودی داروهای ضروری' },
    { value: 'inappropriate_hours', label: 'ساعات کاری نامناسب' },
    { value: 'staff_behavior', label: 'رفتار نامناسب پرسنل' },
    { value: 'prescription_violation', label: 'فروش دارو بدون نسخه' },
    { value: 'delivery_delay', label: 'تأخیر در تحویل دارو' },
    { value: 'other', label: 'سایر موارد' }
  ];

  const handleInputChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) => {
    const { name, value } = e.target;
    setFormData(prev => ({
      ...prev,
      [name]: value
    }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    
    if (!formData.title.trim() || !formData.description.trim()) {
      alert('لطفاً عنوان و توضیحات شکایت را وارد کنید.');
      return;
    }

    setIsSubmitting(true);

    try {
      const response = await fetch('http://127.0.0.1:8000/api/complaints/create.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify({
          title: formData.title.trim(),
          description: formData.description.trim(),
          category: formData.category || null,
          attachments: formData.attachments
        })
      });

      const result = await response.json();

      if (result.ok) {
        setTrackingCode(result.data.tracking_code);
        // Reset form
        setFormData({
          title: '',
          description: '',
          category: '',
          attachments: []
        });
      } else {
        alert(`خطا در ثبت شکایت: ${result.error}`);
      }
    } catch (error) {
      console.error('Error submitting complaint:', error);
      alert('خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.');
    } finally {
      setIsSubmitting(false);
    }
  };

  if (trackingCode) {
    return (
      <div className="max-w-2xl mx-auto">
        <div className="bg-green-50 border border-green-200 rounded-lg p-6 text-center">
          <div className="text-green-600 text-4xl mb-4">✅</div>
          <h2 className="text-xl font-semibold text-green-800 mb-2">
            شکایت شما با موفقیت ثبت شد
          </h2>
          <p className="text-green-700 mb-4">
            کد رهگیری شکایت شما:
          </p>
          <div className="bg-white border-2 border-green-300 rounded-lg p-4 mb-4">
            <span className="text-2xl font-mono font-bold text-green-800">
              {trackingCode}
            </span>
          </div>
          <p className="text-sm text-green-600 mb-6">
            لطفاً این کد را یادداشت کنید. می‌توانید از طریق بخش "رهگیری شکایات" وضعیت شکایت خود را پیگیری کنید.
          </p>
          <div className="space-x-4 space-x-reverse">
            <button
              onClick={() => setTrackingCode(null)}
              className="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition-colors"
            >
              ثبت شکایت جدید
            </button>
            <button
              onClick={() => navigate('/citizen/complaints/track')}
              className="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors"
            >
              رهگیری شکایات
            </button>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="max-w-2xl mx-auto">
      <div className="bg-white rounded-lg shadow-sm border p-6">
        <h2 className="text-xl font-semibold text-gray-900 mb-6">
          ثبت شکایت جدید
        </h2>

        <form onSubmit={handleSubmit} className="space-y-6">
          <div>
            <label htmlFor="title" className="block text-sm font-medium text-gray-700 mb-2">
              عنوان شکایت *
            </label>
            <input
              type="text"
              id="title"
              name="title"
              value={formData.title}
              onChange={handleInputChange}
              required
              className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              placeholder="عنوان مختصری از شکایت خود وارد کنید"
            />
          </div>

          <div>
            <label htmlFor="category" className="block text-sm font-medium text-gray-700 mb-2">
              دسته‌بندی
            </label>
            <select
              id="category"
              name="category"
              value={formData.category}
              onChange={handleInputChange}
              className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            >
              {categories.map(cat => (
                <option key={cat.value} value={cat.value}>
                  {cat.label}
                </option>
              ))}
            </select>
          </div>

          <div>
            <label htmlFor="description" className="block text-sm font-medium text-gray-700 mb-2">
              توضیحات شکایت *
            </label>
            <textarea
              id="description"
              name="description"
              value={formData.description}
              onChange={handleInputChange}
              required
              rows={6}
              className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              placeholder="توضیحات کاملی از شکایت خود ارائه دهید..."
            />
          </div>

          <div className="flex justify-end space-x-4 space-x-reverse">
            <button
              type="button"
              onClick={() => navigate('/citizen/complaints/track')}
              className="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors"
            >
              انصراف
            </button>
            <button
              type="submit"
              disabled={isSubmitting}
              className="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            >
              {isSubmitting ? 'در حال ثبت...' : 'ثبت شکایت'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default ComplaintNew;