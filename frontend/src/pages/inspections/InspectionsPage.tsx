import React, { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import { Plus, Search, Calendar, User, FileText, CheckCircle, XCircle, AlertTriangle, Clock } from 'lucide-react'
import api from '@/services/apiClient'
import AddInspectionForm from '@/components/forms/AddInspectionForm'

interface Inspection {
  id: string
  pharmacy_id: string
  pharmacy_name: string
  inspector_name: string
  inspection_date: string
  status: 'scheduled' | 'in_progress' | 'completed' | 'cancelled'
  result: 'passed' | 'failed' | 'conditional' | null
  score: number | null
  notes: string
  created_at: string
}

const InspectionsPage: React.FC = () => {
  const navigate = useNavigate()
  const [inspections, setInspections] = useState<Inspection[]>([])
  const [loading, setLoading] = useState(true)
  const [searchTerm, setSearchTerm] = useState('')
  const [statusFilter, setStatusFilter] = useState<string>('all')
  const [showAddModal, setShowAddModal] = useState(false)

  useEffect(() => {
    fetchInspections()
  }, [])

  const fetchInspections = async () => {
    try {
      const response = await api.get('/inspections')
      console.log('Inspections API Response:', response.data)
      setInspections(response.data.inspections || response.data || [])
    } catch (error) {
      console.error('خطا در دریافت بازرسی‌ها:', error)
    } finally {
      setLoading(false)
    }
  }

  const filteredInspections = inspections.filter(inspection => {
    const matchesSearch = inspection.pharmacy_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
                         inspection.inspector_name.toLowerCase().includes(searchTerm.toLowerCase())
    const matchesStatus = statusFilter === 'all' || inspection.status === statusFilter
    return matchesSearch && matchesStatus
  })

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'scheduled':
        return <Clock className="h-4 w-4 text-blue-500" />
      case 'in_progress':
        return <AlertTriangle className="h-4 w-4 text-yellow-500" />
      case 'completed':
        return <CheckCircle className="h-4 w-4 text-green-500" />
      case 'cancelled':
        return <XCircle className="h-4 w-4 text-red-500" />
      default:
        return null
    }
  }

  const getStatusText = (status: string) => {
    switch (status) {
      case 'scheduled':
        return 'برنامه‌ریزی شده'
      case 'in_progress':
        return 'در حال انجام'
      case 'completed':
        return 'تکمیل شده'
      case 'cancelled':
        return 'لغو شده'
      default:
        return status
    }
  }

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'scheduled':
        return 'bg-blue-100 text-blue-800'
      case 'in_progress':
        return 'bg-yellow-100 text-yellow-800'
      case 'completed':
        return 'bg-green-100 text-green-800'
      case 'cancelled':
        return 'bg-red-100 text-red-800'
      default:
        return 'bg-gray-100 text-gray-800'
    }
  }

  const getResultIcon = (result: string | null) => {
    switch (result) {
      case 'passed':
        return <CheckCircle className="h-4 w-4 text-green-500" />
      case 'failed':
        return <XCircle className="h-4 w-4 text-red-500" />
      case 'conditional':
        return <AlertTriangle className="h-4 w-4 text-yellow-500" />
      default:
        return null
    }
  }

  const getResultText = (result: string | null) => {
    switch (result) {
      case 'passed':
        return 'قبول'
      case 'failed':
        return 'رد'
      case 'conditional':
        return 'مشروط'
      default:
        return '-'
    }
  }

  const getResultColor = (result: string | null) => {
    switch (result) {
      case 'passed':
        return 'bg-green-100 text-green-800'
      case 'failed':
        return 'bg-red-100 text-red-800'
      case 'conditional':
        return 'bg-yellow-100 text-yellow-800'
      default:
        return 'bg-gray-100 text-gray-800'
    }
  }

  if (loading) {
    return (
      <div className="space-y-6">
        <h1 className="text-3xl font-bold text-foreground">بازرسی‌ها</h1>
        <div className="flex items-center justify-center h-64">
          <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
        </div>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <h1 className="text-2xl sm:text-3xl font-bold text-foreground">بازرسی‌ها</h1>
        <button
          onClick={() => setShowAddModal(true)}
          className="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary text-primary-foreground px-4 py-2 rounded-lg hover:bg-primary/90 transition-colors"
        >
          <Plus className="h-4 w-4" />
          بازرسی جدید
        </button>
      </div>

      {/* Stats Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-blue-100 rounded-lg">
              <FileText className="h-5 w-5 text-blue-600" />
            </div>
            <div>
              <p className="text-xs sm:text-sm text-muted-foreground">کل بازرسی‌ها</p>
              <p className="text-xl sm:text-2xl font-bold">{inspections.length}</p>
            </div>
          </div>
        </div>
        
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-green-100 rounded-lg">
              <CheckCircle className="h-5 w-5 text-green-600" />
            </div>
            <div>
              <p className="text-xs sm:text-sm text-muted-foreground">تکمیل شده</p>
              <p className="text-xl sm:text-2xl font-bold">{inspections.filter(i => i.status === 'completed').length}</p>
            </div>
          </div>
        </div>
        
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-yellow-100 rounded-lg">
              <AlertTriangle className="h-5 w-5 text-yellow-600" />
            </div>
            <div>
              <p className="text-xs sm:text-sm text-muted-foreground">در حال انجام</p>
              <p className="text-xl sm:text-2xl font-bold">{inspections.filter(i => i.status === 'in_progress').length}</p>
            </div>
          </div>
        </div>
        
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-blue-100 rounded-lg">
              <Clock className="h-5 w-5 text-blue-600" />
            </div>
            <div>
              <p className="text-xs sm:text-sm text-muted-foreground">برنامه‌ریزی شده</p>
              <p className="text-xl sm:text-2xl font-bold">{inspections.filter(i => i.status === 'scheduled').length}</p>
            </div>
          </div>
        </div>
      </div>

      {/* Search and Filter */}
      <div className="bg-card p-4 rounded-lg border border-border">
        <div className="flex flex-col gap-4">
          <div className="w-full">
            <div className="relative">
              <Search className="absolute right-3 top-1/2 transform -translate-y-1/2 text-muted-foreground h-4 w-4" />
              <input
                type="text"
                placeholder="جستجو در بازرسی‌ها..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className="w-full pr-10 pl-4 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
              />
            </div>
          </div>
          <div className="w-full sm:w-auto">
            <select
              value={statusFilter}
              onChange={(e) => setStatusFilter(e.target.value)}
              className="w-full px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
            >
              <option value="all">همه وضعیت‌ها</option>
              <option value="scheduled">برنامه‌ریزی شده</option>
              <option value="in_progress">در حال انجام</option>
              <option value="completed">تکمیل شده</option>
              <option value="cancelled">لغو شده</option>
            </select>
          </div>
        </div>
      </div>

      {/* Desktop Table */}
      <div className="hidden lg:block bg-card rounded-lg border border-border overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full">
            <thead className="bg-muted/50">
              <tr>
                <th className="text-right p-4 font-medium text-muted-foreground">داروخانه</th>
                <th className="text-right p-4 font-medium text-muted-foreground">بازرس</th>
                <th className="text-right p-4 font-medium text-muted-foreground">تاریخ بازرسی</th>
                <th className="text-right p-4 font-medium text-muted-foreground">وضعیت</th>
                <th className="text-right p-4 font-medium text-muted-foreground">نتیجه</th>
                <th className="text-right p-4 font-medium text-muted-foreground">امتیاز</th>
                <th className="text-right p-4 font-medium text-muted-foreground">یادداشت</th>
                <th className="text-right p-4 font-medium text-muted-foreground">عملیات</th>
              </tr>
            </thead>
            <tbody>
              {filteredInspections.length === 0 ? (
                <tr>
                  <td colSpan={8} className="text-center p-8 text-muted-foreground">
                    {searchTerm || statusFilter !== 'all' ? 'بازرسی‌ای با این مشخصات یافت نشد' : 'هیچ بازرسی‌ای ثبت نشده است'}
                  </td>
                </tr>
              ) : (
                filteredInspections.map((inspection) => (
                  <tr key={inspection.id} className="border-t border-border hover:bg-muted/30 transition-colors">
                    <td className="p-4">
                      <div className="font-medium">{inspection.pharmacy_name}</div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        <User className="h-4 w-4 text-muted-foreground" />
                        <span>{inspection.inspector_name}</span>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        <Calendar className="h-4 w-4 text-muted-foreground" />
                        <span className="text-sm">{new Date(inspection.inspection_date).toLocaleDateString('fa-IR')}</span>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        {getStatusIcon(inspection.status)}
                        <span className={`px-2 py-1 rounded-full text-xs font-medium ${getStatusColor(inspection.status)}`}>
                          {getStatusText(inspection.status)}
                        </span>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        {getResultIcon(inspection.result)}
                        <span className={`px-2 py-1 rounded-full text-xs font-medium ${getResultColor(inspection.result)}`}>
                          {getResultText(inspection.result)}
                        </span>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="text-center">
                        {inspection.score !== null ? (
                          <span className={`font-bold ${
                            inspection.score >= 80 ? 'text-green-600' :
                            inspection.score >= 60 ? 'text-yellow-600' : 'text-red-600'
                          }`}>
                            {inspection.score}/100
                          </span>
                        ) : (
                          <span className="text-muted-foreground">-</span>
                        )}
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="max-w-xs">
                        {inspection.notes ? (
                          <span className="text-sm text-muted-foreground line-clamp-2">{inspection.notes}</span>
                        ) : (
                          <span className="text-muted-foreground">-</span>
                        )}
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        <button 
                          onClick={() => navigate(`/inspections/${inspection.id}`)}
                          className="text-primary hover:text-primary/80 text-sm font-medium"
                        >
                          مشاهده
                        </button>
                        {inspection.status !== 'completed' && (
                          <button 
                            onClick={() => navigate(`/inspections/${inspection.id}/form`)}
                            className="text-blue-600 hover:text-blue-500 text-sm font-medium"
                          >
                            ویرایش
                          </button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Mobile Cards */}
      <div className="lg:hidden space-y-6">
        {filteredInspections.length === 0 ? (
          <div className="bg-card rounded-xl border border-border p-8 text-center">
            <p className="text-muted-foreground text-lg">
              {searchTerm || statusFilter !== 'all' ? 'بازرسی‌ای با این مشخصات یافت نشد' : 'هیچ بازرسی‌ای ثبت نشده است'}
            </p>
          </div>
        ) : (
          filteredInspections.map((inspection) => (
            <div key={inspection.id} className="bg-card rounded-xl border border-border p-6 space-y-5 shadow-sm">
              {/* Header */}
              <div className="space-y-3">
                <div className="flex items-start justify-between">
                  <div className="flex-1">
                    <h3 className="text-xl font-bold text-foreground leading-tight">{inspection.pharmacy_name}</h3>
                    <p className="text-base text-muted-foreground mt-1">{new Date(inspection.inspection_date).toLocaleDateString('fa-IR')}</p>
                  </div>
                  <div className="flex flex-col items-end gap-2">
                    <span className={`inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold ${
                      getStatusColor(inspection.status)
                    }`}>
                      {getStatusIcon(inspection.status)}
                      <span className="mr-1">{getStatusText(inspection.status)}</span>
                    </span>
                    {inspection.result && (
                      <span className={`inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold ${
                        getResultColor(inspection.result)
                      }`}>
                        {getResultIcon(inspection.result)}
                        <span className="mr-1">{getResultText(inspection.result)}</span>
                      </span>
                    )}
                  </div>
                </div>
              </div>

              {/* Score */}
              {inspection.score !== null && (
                <div className="bg-muted/30 rounded-lg p-4">
                  <div className="flex items-center justify-between">
                    <span className="text-base font-medium text-muted-foreground">امتیاز بازرسی</span>
                    <span className={`text-2xl font-bold ${
                      inspection.score >= 80 ? 'text-green-600' :
                      inspection.score >= 60 ? 'text-yellow-600' : 'text-red-600'
                    }`}>
                      {inspection.score}/100
                    </span>
                  </div>
                </div>
              )}

              {/* Details */}
              <div className="space-y-4">
                <div className="flex items-center gap-3">
                  <User className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <div>
                    <p className="text-sm text-muted-foreground">بازرس</p>
                    <p className="text-base font-semibold text-foreground">{inspection.inspector_name}</p>
                  </div>
                </div>
                
                <div className="flex items-center gap-3">
                  <Calendar className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <div>
                    <p className="text-sm text-muted-foreground">تاریخ بازرسی</p>
                    <p className="text-base font-semibold text-foreground">{new Date(inspection.inspection_date).toLocaleDateString('fa-IR')}</p>
                  </div>
                </div>
                
                {inspection.notes && (
                  <div className="flex items-start gap-3">
                    <FileText className="h-5 w-5 text-muted-foreground flex-shrink-0 mt-0.5" />
                    <div>
                      <p className="text-sm text-muted-foreground">یادداشت</p>
                      <p className="text-base text-foreground leading-relaxed">{inspection.notes}</p>
                    </div>
                  </div>
                )}
              </div>

              {/* Actions */}
              <div className="flex gap-3 pt-4 border-t border-border">
                <button 
                  onClick={() => navigate(`/inspections/${inspection.id}`)}
                  className="flex-1 flex items-center justify-center gap-2 px-4 py-3 text-base font-medium bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 transition-colors"
                >
                  <FileText className="h-5 w-5" />
                  مشاهده جزئیات
                </button>
                {inspection.status !== 'completed' && (
                  <button 
                    onClick={() => navigate(`/inspections/${inspection.id}/form`)}
                    className="flex-1 flex items-center justify-center gap-2 px-4 py-3 text-base font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                  >
                    <User className="h-5 w-5" />
                    ویرایش
                  </button>
                )}
              </div>
            </div>
          ))
        )}
      </div>

      {/* Add Inspection Form */}
      <AddInspectionForm
        isOpen={showAddModal}
        onClose={() => setShowAddModal(false)}
        onSuccess={fetchInspections}
      />
    </div>
  )
}

export default InspectionsPage