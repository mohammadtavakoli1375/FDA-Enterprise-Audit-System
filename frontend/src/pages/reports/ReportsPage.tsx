import React, { useState, useEffect } from 'react'
import { BarChart3, PieChart, TrendingUp, FileText, Download, Building, ClipboardList, AlertTriangle } from 'lucide-react'
import api from '@/services/apiClient'

interface ReportStats {
  totalPharmacies: number
  totalInspections: number
  totalComplaints: number
  totalViolations: number
  completedInspections: number
  pendingInspections: number
  resolvedComplaints: number
  pendingComplaints: number
}

interface ChartData {
  name: string
  value: number
  color: string
}

const ReportsPage: React.FC = () => {
  const [stats, setStats] = useState<ReportStats>({
    totalPharmacies: 0,
    totalInspections: 0,
    totalComplaints: 0,
    totalViolations: 0,
    completedInspections: 0,
    pendingInspections: 0,
    resolvedComplaints: 0,
    pendingComplaints: 0
  })
  const [loading, setLoading] = useState(true)
  const [selectedPeriod, setSelectedPeriod] = useState('month')

  useEffect(() => {
    fetchReportData()
  }, [selectedPeriod])

  const fetchReportData = async () => {
    try {
      setLoading(true)
      const [pharmaciesRes, inspectionsRes, complaintsRes] = await Promise.all([
        api.get('/pharmacies'),
        api.get('/inspections'),
        api.get('/complaints')
      ])

      const pharmacies = pharmaciesRes.data.pharmacies || pharmaciesRes.data || []
      const inspections = inspectionsRes.data.inspections || inspectionsRes.data || []
      const complaints = complaintsRes.data.complaints || complaintsRes.data || []

      const completedInspections = inspections.filter((i: any) => i.status === 'completed').length
      const pendingInspections = inspections.filter((i: any) => i.status === 'scheduled' || i.status === 'in_progress').length
      const resolvedComplaints = complaints.filter((c: any) => c.status === 'resolved').length
      const pendingComplaints = complaints.filter((c: any) => c.status === 'pending' || c.status === 'in_progress').length

      setStats({
        totalPharmacies: pharmacies.length,
        totalInspections: inspections.length,
        totalComplaints: complaints.length,
        totalViolations: 0, // Will be implemented later
        completedInspections,
        pendingInspections,
        resolvedComplaints,
        pendingComplaints
      })
    } catch (error) {
      console.error('خطا در دریافت داده‌های گزارش:', error)
    } finally {
      setLoading(false)
    }
  }

  const inspectionChartData: ChartData[] = [
    { name: 'تکمیل شده', value: stats.completedInspections, color: '#10b981' },
    { name: 'در انتظار', value: stats.pendingInspections, color: '#f59e0b' }
  ]

  const complaintChartData: ChartData[] = [
    { name: 'حل شده', value: stats.resolvedComplaints, color: '#10b981' },
    { name: 'در انتظار', value: stats.pendingComplaints, color: '#ef4444' }
  ]

  const StatCard: React.FC<{ title: string; value: number; icon: React.ReactNode; color: string; trend?: string }> = ({ title, value, icon, color, trend }) => (
    <div className="bg-card p-6 rounded-lg border border-border hover:shadow-md transition-shadow">
      <div className="flex items-center justify-between">
        <div>
          <p className="text-sm font-medium text-muted-foreground">{title}</p>
          <p className="text-2xl font-bold text-foreground mt-2">{value.toLocaleString('fa-IR')}</p>
          {trend && (
            <p className="text-sm text-green-600 mt-1 flex items-center gap-1">
              <TrendingUp className="h-3 w-3" />
              {trend}
            </p>
          )}
        </div>
        <div className={`p-3 rounded-full ${color}`}>
          {icon}
        </div>
      </div>
    </div>
  )

  const SimpleChart: React.FC<{ data: ChartData[]; title: string }> = ({ data, title }) => {
    const total = data.reduce((sum, item) => sum + item.value, 0)
    
    return (
      <div className="bg-card p-6 rounded-lg border border-border">
        <h3 className="text-lg font-semibold text-foreground mb-4">{title}</h3>
        <div className="space-y-3">
          {data.map((item, index) => {
            const percentage = total > 0 ? (item.value / total) * 100 : 0
            return (
              <div key={index} className="space-y-2">
                <div className="flex justify-between items-center">
                  <span className="text-sm font-medium text-foreground">{item.name}</span>
                  <span className="text-sm text-muted-foreground">{item.value} ({percentage.toFixed(1)}%)</span>
                </div>
                <div className="w-full bg-muted rounded-full h-2">
                  <div 
                    className="h-2 rounded-full transition-all duration-300" 
                    style={{ width: `${percentage}%`, backgroundColor: item.color }}
                  />
                </div>
              </div>
            )
          })}
        </div>
      </div>
    )
  }

  if (loading) {
    return (
      <div className="space-y-6">
        <h1 className="text-3xl font-bold text-foreground">گزارش‌ها</h1>
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
          {[...Array(4)].map((_, i) => (
            <div key={i} className="bg-card p-6 rounded-lg border border-border animate-pulse">
              <div className="h-4 bg-muted rounded w-3/4 mb-2"></div>
              <div className="h-8 bg-muted rounded w-1/2"></div>
            </div>
          ))}
        </div>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <h1 className="text-3xl font-bold text-foreground">گزارش‌ها و آمار</h1>
        <div className="flex items-center gap-3">
          <select 
            value={selectedPeriod} 
            onChange={(e) => setSelectedPeriod(e.target.value)}
            className="px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
          >
            <option value="week">هفته گذشته</option>
            <option value="month">ماه گذشته</option>
            <option value="quarter">سه ماه گذشته</option>
            <option value="year">سال گذشته</option>
          </select>
          <button className="flex items-center gap-2 px-4 py-2 bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 transition-colors">
            <Download className="h-4 w-4" />
            دانلود گزارش
          </button>
        </div>
      </div>

      {/* Stats Cards */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <StatCard
          title="کل داروخانه‌ها"
          value={stats.totalPharmacies}
          icon={<Building className="h-6 w-6 text-white" />}
          color="bg-blue-500"
          trend="+5% از ماه قبل"
        />
        <StatCard
          title="کل بازرسی‌ها"
          value={stats.totalInspections}
          icon={<ClipboardList className="h-6 w-6 text-white" />}
          color="bg-green-500"
          trend="+12% از ماه قبل"
        />
        <StatCard
          title="کل شکایات"
          value={stats.totalComplaints}
          icon={<FileText className="h-6 w-6 text-white" />}
          color="bg-orange-500"
          trend="-3% از ماه قبل"
        />
        <StatCard
          title="تخلفات شناسایی شده"
          value={stats.totalViolations}
          icon={<AlertTriangle className="h-6 w-6 text-white" />}
          color="bg-red-500"
          trend="-8% از ماه قبل"
        />
      </div>

      {/* Charts */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <SimpleChart data={inspectionChartData} title="وضعیت بازرسی‌ها" />
        <SimpleChart data={complaintChartData} title="وضعیت شکایات" />
      </div>

      {/* Recent Activities */}
      <div className="bg-card p-6 rounded-lg border border-border">
        <h3 className="text-lg font-semibold text-foreground mb-4">فعالیت‌های اخیر</h3>
        <div className="space-y-4">
          <div className="flex items-center gap-4 p-4 bg-muted/50 rounded-lg">
            <div className="p-2 bg-green-100 rounded-full">
              <ClipboardList className="h-4 w-4 text-green-600" />
            </div>
            <div className="flex-1">
              <p className="text-sm font-medium text-foreground">بازرسی جدید در داروخانه دکتر احمدی</p>
              <p className="text-xs text-muted-foreground">2 ساعت پیش</p>
            </div>
          </div>
          <div className="flex items-center gap-4 p-4 bg-muted/50 rounded-lg">
            <div className="p-2 bg-blue-100 rounded-full">
              <FileText className="h-4 w-4 text-blue-600" />
            </div>
            <div className="flex-1">
              <p className="text-sm font-medium text-foreground">شکایت جدید از داروخانه مهر</p>
              <p className="text-xs text-muted-foreground">5 ساعت پیش</p>
            </div>
          </div>
          <div className="flex items-center gap-4 p-4 bg-muted/50 rounded-lg">
            <div className="p-2 bg-orange-100 rounded-full">
              <AlertTriangle className="h-4 w-4 text-orange-600" />
            </div>
            <div className="flex-1">
              <p className="text-sm font-medium text-foreground">تخلف جدید شناسایی شد</p>
              <p className="text-xs text-muted-foreground">1 روز پیش</p>
            </div>
          </div>
        </div>
      </div>

      {/* Quick Actions */}
      <div className="bg-card p-6 rounded-lg border border-border">
        <h3 className="text-lg font-semibold text-foreground mb-4">عملیات سریع</h3>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          <button className="flex items-center gap-3 p-4 border border-border rounded-lg hover:bg-muted/50 transition-colors">
            <BarChart3 className="h-5 w-5 text-primary" />
            <span className="text-sm font-medium">گزارش تفصیلی بازرسی‌ها</span>
          </button>
          <button className="flex items-center gap-3 p-4 border border-border rounded-lg hover:bg-muted/50 transition-colors">
            <PieChart className="h-5 w-5 text-primary" />
            <span className="text-sm font-medium">آمار عملکرد داروخانه‌ها</span>
          </button>
          <button className="flex items-center gap-3 p-4 border border-border rounded-lg hover:bg-muted/50 transition-colors">
            <FileText className="h-5 w-5 text-primary" />
            <span className="text-sm font-medium">گزارش شکایات</span>
          </button>
        </div>
      </div>
    </div>
  )
}

export default ReportsPage