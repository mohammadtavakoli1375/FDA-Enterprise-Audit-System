import React, { useState, useEffect } from 'react'
import { useAuthStore } from '@/store/authStore'
import api from '@/services/apiClient'
import { LoadingSpinner } from '@/components/ui/LoadingSpinner'
import toast from 'react-hot-toast'

interface DashboardStats {
  total_pharmacies: number
  total_inspections: number
  total_complaints: number
  total_users: number
  pending_inspections: number
  resolved_complaints: number
}

interface RecentActivity {
  id: string
  type: 'inspection' | 'complaint' | 'pharmacy'
  title: string
  description: string
  date: string
  status: string
}

const DashboardPage: React.FC = () => {
  const { user } = useAuthStore()
  const [stats, setStats] = useState<DashboardStats | null>(null)
  const [activities, setActivities] = useState<RecentActivity[]>([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    loadDashboardData()
  }, [])

  const loadDashboardData = async () => {
    try {
      setLoading(true)
      
      // Load dashboard stats
      const [pharmaciesRes, inspectionsRes, complaintsRes] = await Promise.all([
        api.get('/pharmacies'),
        api.get('/inspections'),
        api.get('/complaints')
      ])

      const dashboardStats: DashboardStats = {
        total_pharmacies: pharmaciesRes.data?.pharmacies?.length || 0,
        total_inspections: inspectionsRes.data?.inspections?.length || 0,
        total_complaints: complaintsRes.data?.complaints?.length || 0,
        total_users: 12, // Static for now
        pending_inspections: inspectionsRes.data?.inspections?.filter((i: any) => i.status === 'pending')?.length || 0,
        resolved_complaints: complaintsRes.data?.complaints?.filter((c: any) => c.status === 'resolved')?.length || 0
      }

      setStats(dashboardStats)

      // Generate recent activities
      const recentActivities: RecentActivity[] = [
        {
          id: '1',
          type: 'inspection',
          title: 'بازرسی جدید',
          description: 'بازرسی داروخانه مرکزی تهران انجام شد',
          date: new Date().toLocaleDateString('fa-IR'),
          status: 'completed'
        },
        {
          id: '2',
          type: 'complaint',
          title: 'شکایت جدید',
          description: 'شکایت از کیفیت دارو دریافت شد',
          date: new Date(Date.now() - 86400000).toLocaleDateString('fa-IR'),
          status: 'pending'
        },
        {
          id: '3',
          type: 'pharmacy',
          title: 'داروخانه جدید',
          description: 'داروخانه جدید در سیستم ثبت شد',
          date: new Date(Date.now() - 172800000).toLocaleDateString('fa-IR'),
          status: 'active'
        }
      ]

      setActivities(recentActivities)
    } catch (error) {
      console.error('خطا در بارگذاری داده‌های داشبورد:', error)
      toast.error('خطا در بارگذاری داده‌های داشبورد')
    } finally {
      setLoading(false)
    }
  }

  const getActivityIcon = (type: string) => {
    switch (type) {
      case 'inspection': return '🔍'
      case 'complaint': return '📝'
      case 'pharmacy': return '🏪'
      default: return '📊'
    }
  }

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'completed': return 'text-green-600'
      case 'pending': return 'text-yellow-600'
      case 'active': return 'text-blue-600'
      default: return 'text-gray-600'
    }
  }

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-[400px]">
        <LoadingSpinner size="lg" />
      </div>
    )
  }

  // داشبورد مخصوص کاربران معمولی (فقط شکایات)
  if (user?.role === 'user') {
    return (
      <div className="space-y-6">
        <div>
          <h1 className="text-3xl font-bold text-foreground">
            پورتال شکایات
          </h1>
          <p className="text-muted-foreground mt-2">
            خوش آمدید، {user?.first_name} {user?.last_name}
          </p>
        </div>
        
        {/* آمار شکایات */}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
          <div className="bg-card p-4 sm:p-6 rounded-xl border border-border hover:shadow-md transition-shadow">
            <div className="flex items-center justify-between">
              <div>
                <h3 className="text-base sm:text-lg font-semibold mb-2">کل شکایات</h3>
                <p className="text-xl sm:text-2xl font-bold text-primary">{stats?.total_complaints || 0}</p>
                <p className="text-xs sm:text-sm text-muted-foreground">شکایات ثبت شده</p>
              </div>
              <div className="text-2xl sm:text-3xl">📝</div>
            </div>
          </div>
          
          <div className="bg-card p-4 sm:p-6 rounded-xl border border-border hover:shadow-md transition-shadow">
            <div className="flex items-center justify-between">
              <div>
                <h3 className="text-base sm:text-lg font-semibold mb-2">شکایات حل شده</h3>
                <p className="text-xl sm:text-2xl font-bold text-green-600">{stats?.resolved_complaints || 0}</p>
                <p className="text-xs sm:text-sm text-muted-foreground">پاسخ داده شده</p>
              </div>
              <div className="text-2xl sm:text-3xl">✅</div>
            </div>
          </div>
        </div>

        {/* دکمه‌های اصلی */}
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <a 
            href="/complaints/new" 
            className="bg-primary text-primary-foreground p-6 rounded-xl hover:bg-primary/90 transition-colors text-center block"
          >
            <div className="text-3xl mb-3">📝</div>
            <h3 className="text-lg font-semibold mb-2">ثبت شکایت جدید</h3>
            <p className="text-sm opacity-90">شکایت خود را از داروخانه‌ها ثبت کنید</p>
          </a>
          
          <a 
            href="/complaints/track" 
            className="bg-card border border-border p-6 rounded-xl hover:bg-muted/50 transition-colors text-center block"
          >
            <div className="text-3xl mb-3">🔍</div>
            <h3 className="text-lg font-semibold mb-2">رهگیری شکایات</h3>
            <p className="text-sm text-muted-foreground">وضعیت شکایات خود را پیگیری کنید</p>
          </a>
          
          <a 
            href="/complaints" 
            className="bg-card border border-border p-6 rounded-xl hover:bg-muted/50 transition-colors text-center block"
          >
            <div className="text-3xl mb-3">📋</div>
            <h3 className="text-lg font-semibold mb-2">سابقه شکایات</h3>
            <p className="text-sm text-muted-foreground">مشاهده تمام شکایات ثبت شده</p>
          </a>
        </div>
        
        {/* راهنمای استفاده */}
        <div className="bg-card p-6 rounded-lg border border-border">
          <h2 className="text-xl font-semibold mb-4">راهنمای استفاده</h2>
          <div className="space-y-4">
            <div className="flex items-start space-x-4 space-x-reverse">
              <div className="text-2xl">1️⃣</div>
              <div>
                <h4 className="font-semibold">ثبت شکایت</h4>
                <p className="text-muted-foreground text-sm">برای ثبت شکایت جدید، روی دکمه "ثبت شکایت جدید" کلیک کنید و فرم را تکمیل نمایید.</p>
              </div>
            </div>
            <div className="flex items-start space-x-4 space-x-reverse">
              <div className="text-2xl">2️⃣</div>
              <div>
                <h4 className="font-semibold">رهگیری شکایت</h4>
                <p className="text-muted-foreground text-sm">با کد رهگیری که دریافت کرده‌اید، می‌توانید وضعیت شکایت خود را پیگیری کنید.</p>
              </div>
            </div>
            <div className="flex items-start space-x-4 space-x-reverse">
              <div className="text-2xl">3️⃣</div>
              <div>
                <h4 className="font-semibold">دریافت پاسخ</h4>
                <p className="text-muted-foreground text-sm">پس از بررسی شکایت توسط کارشناسان، پاسخ مربوطه به شما اعلام خواهد شد.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    )
  }

  // داشبورد مدیران و بازرسان
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-3xl font-bold text-foreground">
          داشبورد
        </h1>
        <p className="text-muted-foreground mt-2">
          خوش آمدید، {user?.first_name} {user?.last_name}
        </p>
      </div>
      
      {/* آمار کلی */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border hover:shadow-md transition-shadow">
          <div className="flex items-center justify-between">
            <div>
              <h3 className="text-base sm:text-lg font-semibold mb-2">داروخانه‌ها</h3>
              <p className="text-xl sm:text-2xl font-bold text-primary">{stats?.total_pharmacies || 0}</p>
              <p className="text-xs sm:text-sm text-muted-foreground">تعداد کل داروخانه‌ها</p>
            </div>
            <div className="text-2xl sm:text-3xl">🏪</div>
          </div>
        </div>
        
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border hover:shadow-md transition-shadow">
          <div className="flex items-center justify-between">
            <div>
              <h3 className="text-base sm:text-lg font-semibold mb-2">بازرسی‌ها</h3>
              <p className="text-xl sm:text-2xl font-bold text-primary">{stats?.total_inspections || 0}</p>
              <p className="text-xs sm:text-sm text-muted-foreground">بازرسی‌های انجام شده</p>
            </div>
            <div className="text-2xl sm:text-3xl">🔍</div>
          </div>
        </div>
        
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border hover:shadow-md transition-shadow">
          <div className="flex items-center justify-between">
            <div>
              <h3 className="text-base sm:text-lg font-semibold mb-2">شکایات</h3>
              <p className="text-xl sm:text-2xl font-bold text-primary">{stats?.total_complaints || 0}</p>
              <p className="text-xs sm:text-sm text-muted-foreground">شکایات دریافتی</p>
            </div>
            <div className="text-2xl sm:text-3xl">📝</div>
          </div>
        </div>
        
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border hover:shadow-md transition-shadow">
          <div className="flex items-center justify-between">
            <div>
              <h3 className="text-base sm:text-lg font-semibold mb-2">کاربران</h3>
              <p className="text-xl sm:text-2xl font-bold text-primary">{stats?.total_users || 0}</p>
              <p className="text-xs sm:text-sm text-muted-foreground">کاربران فعال</p>
            </div>
            <div className="text-2xl sm:text-3xl">👥</div>
          </div>
        </div>
      </div>

      {/* آمار تکمیلی */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div className="bg-card p-6 rounded-lg border border-border">
          <h3 className="text-lg font-semibold mb-4">وضعیت بازرسی‌ها</h3>
          <div className="space-y-3">
            <div className="flex justify-between items-center">
              <span className="text-muted-foreground">در انتظار</span>
              <span className="font-semibold text-yellow-600">{stats?.pending_inspections || 0}</span>
            </div>
            <div className="flex justify-between items-center">
              <span className="text-muted-foreground">تکمیل شده</span>
              <span className="font-semibold text-green-600">{(stats?.total_inspections || 0) - (stats?.pending_inspections || 0)}</span>
            </div>
          </div>
        </div>

        <div className="bg-card p-6 rounded-lg border border-border">
          <h3 className="text-lg font-semibold mb-4">وضعیت شکایات</h3>
          <div className="space-y-3">
            <div className="flex justify-between items-center">
              <span className="text-muted-foreground">حل شده</span>
              <span className="font-semibold text-green-600">{stats?.resolved_complaints || 0}</span>
            </div>
            <div className="flex justify-between items-center">
              <span className="text-muted-foreground">در انتظار</span>
              <span className="font-semibold text-yellow-600">{(stats?.total_complaints || 0) - (stats?.resolved_complaints || 0)}</span>
            </div>
          </div>
        </div>
      </div>
      
      {/* فعالیت‌های اخیر */}
      <div className="bg-card p-6 rounded-lg border border-border">
        <h2 className="text-xl font-semibold mb-4">فعالیت‌های اخیر</h2>
        <div className="space-y-4">
          {activities.length > 0 ? (
            activities.map((activity) => (
              <div key={activity.id} className="flex items-start space-x-4 space-x-reverse p-4 bg-muted/50 rounded-lg">
                <div className="text-2xl">{getActivityIcon(activity.type)}</div>
                <div className="flex-1">
                  <h4 className="font-semibold">{activity.title}</h4>
                  <p className="text-muted-foreground text-sm">{activity.description}</p>
                  <div className="flex items-center justify-between mt-2">
                    <span className="text-xs text-muted-foreground">{activity.date}</span>
                    <span className={`text-xs font-medium ${getStatusColor(activity.status)}`}>
                      {activity.status === 'completed' ? 'تکمیل شده' : 
                       activity.status === 'pending' ? 'در انتظار' : 'فعال'}
                    </span>
                  </div>
                </div>
              </div>
            ))
          ) : (
            <p className="text-muted-foreground text-center py-8">فعالیت اخیری وجود ندارد</p>
          )}
        </div>
      </div>
    </div>
  )
}

export default DashboardPage