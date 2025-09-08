import React, { useState, useEffect } from 'react';
import { useAuthStore } from '../../store/authStore';

interface Complaint {
  id: string;
  citizen_id: string;
  title: string;
  description: string;
  category: string | null;
  attachments: string[];
  status: string;
  tracking_code: string;
  created_at: string;
  updated_at: string;
}

const ComplaintTrack: React.FC = () => {
  const { token } = useAuthStore();
  const [complaints, setComplaints] = useState<Complaint[]>([]);
  const [loading, setLoading] = useState(true);
  const [searchTerm, setSearchTerm] = useState('');
  const [selectedComplaint, setSelectedComplaint] = useState<Complaint | null>(null);

  const statusLabels: Record<string, string> = {
    'submitted': 'ارسال شده',
    'in_review': 'در حال بررسی',
    'resolved': 'حل شده',
    'closed': 'بسته شده'
  };

  const statusColors: Record<string, string> = {
    'submitted': 'bg-yellow-100 text-yellow-800',
    'in_review': 'bg-blue-100 text-blue-800',
    'resolved': 'bg-green-100 text-green-800',
    'closed': 'bg-gray-100 text-gray-800'
  };

  const categoryLabels: Record<string, string> = {
    'expired_medicine': 'فروش داروی منقضی شده',
    'hygiene_violation': 'عدم رعایت بهداشت',
    'wrong_pricing': 'قیمت‌گذاری نادرست',
    'medicine_shortage': 'عدم موجودی داروهای ضروری',
    'inappropriate_hours': 'ساعات کاری نامناسب',
    'staff_behavior': 'رفتار نامناسب پرسنل',
    'prescription_violation': 'فروش دارو بدون نسخه',
    'delivery_delay': 'تأخیر در تحویل دارو',
    'other': 'سایر موارد'
  };

  useEffect(() => {
    fetchComplaints();
  }, []);

  const fetchComplaints = async () => {
    try {
      const response = await fetch('http://127.0.0.1:8000/api/complaints/mine.php', {
        headers: {
          'Authorization': `Bearer ${token}`
        }
      });

      const result = await response.json();
      if (result.ok) {
        setComplaints(result.data);
      } else {
        console.error('Error fetching complaints:', result.error);
      }
    } catch (error) {
      console.error('Error fetching complaints:', error);
    } finally {
      setLoading(false);
    }
  };

  const searchByTracking = async () => {
    if (!searchTerm.trim()) {
      alert('لطفاً کد رهگیری را وارد کنید.');
      return;
    }

    try {
      const response = await fetch(`http://127.0.0.1:8000/api/complaints/show.php?tracking=${encodeURIComponent(searchTerm.trim())}`, {
        headers: {
          'Authorization': `Bearer ${token}`
        }
      });

      const result = await response.json();
      if (result.ok) {
        setSelectedComplaint(result.data);
      } else {
        alert('شکایتی با این کد رهگیری یافت نشد.');
      }
    } catch (error) {
      console.error('Error searching complaint:', error);
      alert('خطا در جستجو. لطفاً دوباره تلاش کنید.');
    }
  };

  const formatDate = (dateString: string) => {
    try {
      return new Date(dateString).toLocaleDateString('fa-IR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      });
    } catch {
      return dateString;
    }
  };

  if (loading) {
    return (
      <div className="flex justify-center items-center h-64">
        <div className="text-gray-600">در حال بارگذاری...</div>
      </div>
    );
  }

  return (
    <div className="max-w-4xl mx-auto space-y-6">
      {/* Search Section */}
      <div className="bg-white rounded-lg shadow-sm border p-6">
        <h2 className="text-xl font-semibold text-gray-900 mb-4">
          جستجو با کد رهگیری
        </h2>
        <div className="flex space-x-4 space-x-reverse">
          <input
            type="text"
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
            placeholder="کد رهگیری (مثال: FD-A1B2C3D4)"
            className="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            onKeyPress={(e) => e.key === 'Enter' && searchByTracking()}
          />
          <button
            onClick={searchByTracking}
            className="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
          >
            جستجو
          </button>
        </div>
      </div>

      {/* Search Result */}
      {selectedComplaint && (
        <div className="bg-white rounded-lg shadow-sm border p-6">
          <div className="flex justify-between items-start mb-4">
            <h3 className="text-lg font-semibold text-gray-900">
              نتیجه جستجو
            </h3>
            <button
              onClick={() => setSelectedComplaint(null)}
              className="text-gray-400 hover:text-gray-600"
            >
              ✕
            </button>
          </div>
          <div className="space-y-3">
            <div className="flex justify-between items-center">
              <span className="font-medium">کد رهگیری:</span>
              <span className="font-mono bg-gray-100 px-2 py-1 rounded">
                {selectedComplaint.tracking_code}
              </span>
            </div>
            <div className="flex justify-between items-center">
              <span className="font-medium">وضعیت:</span>
              <span className={`px-2 py-1 rounded-full text-xs font-medium ${
                statusColors[selectedComplaint.status] || 'bg-gray-100 text-gray-800'
              }`}>
                {statusLabels[selectedComplaint.status] || selectedComplaint.status}
              </span>
            </div>
            <div>
              <span className="font-medium">عنوان:</span>
              <p className="mt-1 text-gray-700">{selectedComplaint.title}</p>
            </div>
            <div>
              <span className="font-medium">توضیحات:</span>
              <p className="mt-1 text-gray-700">{selectedComplaint.description}</p>
            </div>
            {selectedComplaint.category && (
              <div className="flex justify-between items-center">
                <span className="font-medium">دسته‌بندی:</span>
                <span className="text-gray-600">
                  {categoryLabels[selectedComplaint.category] || selectedComplaint.category}
                </span>
              </div>
            )}
            <div className="flex justify-between items-center text-sm text-gray-500">
              <span>تاریخ ثبت: {formatDate(selectedComplaint.created_at)}</span>
              <span>آخرین بروزرسانی: {formatDate(selectedComplaint.updated_at)}</span>
            </div>
          </div>
        </div>
      )}

      {/* My Complaints List */}
      <div className="bg-white rounded-lg shadow-sm border p-6">
        <h2 className="text-xl font-semibold text-gray-900 mb-4">
          شکایات من ({complaints.length})
        </h2>
        
        {complaints.length === 0 ? (
          <div className="text-center py-8 text-gray-500">
            <div className="text-4xl mb-4">📝</div>
            <p>هنوز شکایتی ثبت نکرده‌اید.</p>
            <p className="mt-2">
              <a href="/citizen/complaints/new" className="text-blue-600 hover:text-blue-800">
                اولین شکایت خود را ثبت کنید
              </a>
            </p>
          </div>
        ) : (
          <div className="space-y-4">
            {complaints.map((complaint) => (
              <div key={complaint.id} className="border border-gray-200 rounded-lg p-4 hover:bg-gray-50 transition-colors">
                <div className="flex justify-between items-start mb-2">
                  <h3 className="font-medium text-gray-900">{complaint.title}</h3>
                  <span className={`px-2 py-1 rounded-full text-xs font-medium ${
                    statusColors[complaint.status] || 'bg-gray-100 text-gray-800'
                  }`}>
                    {statusLabels[complaint.status] || complaint.status}
                  </span>
                </div>
                
                <p className="text-gray-600 text-sm mb-3 line-clamp-2">
                  {complaint.description}
                </p>
                
                <div className="flex justify-between items-center text-sm text-gray-500">
                  <div className="flex items-center space-x-4 space-x-reverse">
                    <span className="font-mono bg-gray-100 px-2 py-1 rounded">
                      {complaint.tracking_code}
                    </span>
                    {complaint.category && (
                      <span>
                        {categoryLabels[complaint.category] || complaint.category}
                      </span>
                    )}
                  </div>
                  <span>{formatDate(complaint.created_at)}</span>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};

export default ComplaintTrack;