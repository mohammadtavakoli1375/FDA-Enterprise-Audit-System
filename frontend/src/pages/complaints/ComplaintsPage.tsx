import React, { useState, useEffect } from 'react'
import { Plus, Search, MessageSquare, Calendar, AlertCircle, CheckCircle, Clock, XCircle, User, Building } from 'lucide-react'
import api from '@/services/apiClient'
import AddComplaintForm from '@/components/forms/AddComplaintForm'
import { useAuthStore } from '@/store/authStore'

interface Complaint {
  id: string
  complaint_code: string
  complainant_name: string
  complainant_phone: string
  pharmacy_id: string
  pharmacy_name: string
  subject: string
  description: string
  status: 'open' | 'in_review' | 'resolved' | 'closed'
  priority: 'low' | 'medium' | 'high'
  assigned_to: string | null
  user_id: string
  created_at: string
  updated_at: string
}

const ComplaintsPage: React.FC = () => {
  const { user } = useAuthStore()
  const [complaints, setComplaints] = useState<Complaint[]>([])
  const [loading, setLoading] = useState(true)
  const [searchTerm, setSearchTerm] = useState('')
  const [statusFilter, setStatusFilter] = useState<string>('all')
  const [priorityFilter, setPriorityFilter] = useState<string>('all')
  const [showAddModal, setShowAddModal] = useState(false)

  useEffect(() => {
    fetchComplaints()
  }, [])

  const fetchComplaints = async () => {
    try {
      const response = await api.get('/complaints')
      console.log('Complaints API Response:', response.data)
      setComplaints(response.data.complaints || response.data || [])
    } catch (error) {
      console.error('خطا در دریافت شکایات:', error)
    } finally {
      setLoading(false)
    }
  }

  const filteredComplaints = complaints.filter(complaint => {
    // برای کاربران عادی فقط شکایات خودشان را نمایش بده
    const matchesUser = user?.role === 'user' ? complaint.user_id === user.user_id : true
    
    const matchesSearch = (complaint.complainant_name?.toLowerCase() || '').includes(searchTerm.toLowerCase()) ||
                         (complaint.complaint_code || '').includes(searchTerm) ||
                         (complaint.subject?.toLowerCase() || '').includes(searchTerm.toLowerCase()) ||
                         (complaint.pharmacy_name?.toLowerCase() || '').includes(searchTerm.toLowerCase())
    const matchesStatus = statusFilter === 'all' || complaint.status === statusFilter
    const matchesPriority = priorityFilter === 'all' || complaint.priority === priorityFilter
    return matchesUser && matchesSearch && matchesStatus && matchesPriority
  })

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'open':
        return <AlertCircle className="h-4 w-4 text-red-500" />
      case 'in_review':
        return <Clock className="h-4 w-4 text-yellow-500" />
      case 'resolved':
        return <CheckCircle className="h-4 w-4 text-green-500" />
      case 'closed':
        return <XCircle className="h-4 w-4 text-gray-500" />
      default:
        return null
    }
  }

  const getStatusText = (status: string) => {
    switch (status) {
      case 'open':
        return 'باز'
      case 'in_review':
        return 'در حال بررسی'
      case 'resolved':
        return 'حل شده'
      case 'closed':
        return 'بسته شده'
      default:
        return status
    }
  }

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'open':
        return 'bg-red-100 text-red-800'
      case 'in_review':
        return 'bg-yellow-100 text-yellow-800'
      case 'resolved':
        return 'bg-green-100 text-green-800'
      case 'closed':
        return 'bg-gray-100 text-gray-800'
      default:
        return 'bg-gray-100 text-gray-800'
    }
  }

  const getPriorityIcon = (priority: string) => {
    switch (priority) {
      case 'high':
        return <AlertCircle className="h-4 w-4 text-red-500" />
      case 'medium':
        return <AlertCircle className="h-4 w-4 text-yellow-500" />
      case 'low':
        return <AlertCircle className="h-4 w-4 text-green-500" />
      default:
        return null
    }
  }

  const getPriorityText = (priority: string) => {
    switch (priority) {
      case 'high':
        return 'بالا'
      case 'medium':
        return 'متوسط'
      case 'low':
        return 'پایین'
      default:
        return priority
    }
  }

  const getPriorityColor = (priority: string) => {
    switch (priority) {
      case 'high':
        return 'bg-red-100 text-red-800'
      case 'medium':
        return 'bg-yellow-100 text-yellow-800'
      case 'low':
        return 'bg-green-100 text-green-800'
      default:
        return 'bg-gray-100 text-gray-800'
    }
  }

  if (loading) {
    return (
      <div className="space-y-6">
        <h1 className="text-3xl font-bold text-foreground">شکایات</h1>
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
        <h1 className="text-2xl sm:text-3xl font-bold text-foreground">شکایات</h1>
        <button
          onClick={() => setShowAddModal(true)}
          className="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary text-primary-foreground px-4 py-2 rounded-lg hover:bg-primary/90 transition-colors"
        >
          <Plus className="h-4 w-4" />
          ثبت شکایت
        </button>
      </div>

      {/* Stats Cards */}
      <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div className="bg-card p-4 rounded-lg border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-blue-100 rounded-lg">
              <MessageSquare className="h-5 w-5 text-blue-600" />
            </div>
            <div>
              <p className="text-sm text-muted-foreground">کل شکایات</p>
              <p className="text-2xl font-bold">{complaints.length}</p>
            </div>
          </div>
        </div>
        
        <div className="bg-card p-4 rounded-lg border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-red-100 rounded-lg">
              <AlertCircle className="h-5 w-5 text-red-600" />
            </div>
            <div>
              <p className="text-sm text-muted-foreground">باز</p>
              <p className="text-2xl font-bold">{complaints.filter(c => c.status === 'open').length}</p>
            </div>
          </div>
        </div>
        
        <div className="bg-card p-4 rounded-lg border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-yellow-100 rounded-lg">
              <Clock className="h-5 w-5 text-yellow-600" />
            </div>
            <div>
              <p className="text-sm text-muted-foreground">در حال بررسی</p>
              <p className="text-2xl font-bold">{complaints.filter(c => c.status === 'in_review').length}</p>
            </div>
          </div>
        </div>
        
        <div className="bg-card p-4 rounded-lg border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-green-100 rounded-lg">
              <CheckCircle className="h-5 w-5 text-green-600" />
            </div>
            <div>
              <p className="text-sm text-muted-foreground">حل شده</p>
              <p className="text-2xl font-bold">{complaints.filter(c => c.status === 'resolved').length}</p>
            </div>
          </div>
        </div>
      </div>

      {/* Search and Filters */}
      <div className="bg-card p-4 rounded-lg border border-border">
        <div className="flex flex-col gap-4">
          <div className="w-full">
            <div className="relative">
              <Search className="absolute right-3 top-1/2 transform -translate-y-1/2 text-muted-foreground h-4 w-4" />
              <input
                type="text"
                placeholder="جستجو در شکایات..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className="w-full pr-10 pl-4 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
              />
            </div>
          </div>
          <div className="flex flex-col sm:flex-row gap-2">
            <select
              value={statusFilter}
              onChange={(e) => setStatusFilter(e.target.value)}
              className="w-full sm:flex-1 px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
            >
              <option value="all">همه وضعیت‌ها</option>
              <option value="open">باز</option>
              <option value="in_review">در حال بررسی</option>
              <option value="resolved">حل شده</option>
              <option value="closed">بسته شده</option>
            </select>
            <select
              value={priorityFilter}
              onChange={(e) => setPriorityFilter(e.target.value)}
              className="w-full sm:flex-1 px-3 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
            >
              <option value="all">همه اولویت‌ها</option>
              <option value="high">بالا</option>
              <option value="medium">متوسط</option>
              <option value="low">پایین</option>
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
                <th className="text-right p-4 font-medium text-muted-foreground">کد شکایت</th>
                <th className="text-right p-4 font-medium text-muted-foreground">شاکی</th>
                <th className="text-right p-4 font-medium text-muted-foreground">داروخانه</th>
                <th className="text-right p-4 font-medium text-muted-foreground">موضوع</th>
                <th className="text-right p-4 font-medium text-muted-foreground">اولویت</th>
                <th className="text-right p-4 font-medium text-muted-foreground">وضعیت</th>
                <th className="text-right p-4 font-medium text-muted-foreground">تاریخ ثبت</th>
                <th className="text-right p-4 font-medium text-muted-foreground">عملیات</th>
              </tr>
            </thead>
            <tbody>
              {filteredComplaints.length === 0 ? (
                <tr>
                  <td colSpan={8} className="text-center p-8 text-muted-foreground">
                    {searchTerm || statusFilter !== 'all' || priorityFilter !== 'all' ? 'شکایتی با این مشخصات یافت نشد' : 'هیچ شکایتی ثبت نشده است'}
                  </td>
                </tr>
              ) : (
                filteredComplaints.map((complaint) => (
                  <tr key={complaint.id} className="border-t border-border hover:bg-muted/30 transition-colors">
                    <td className="p-4">
                      <div className="font-mono text-sm font-medium">{complaint.complaint_code}</div>
                    </td>
                    <td className="p-4">
                      <div>
                        <div className="font-medium">{complaint.complainant_name}</div>
                        <div className="text-sm text-muted-foreground">{complaint.complainant_phone}</div>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="font-medium">{complaint.pharmacy_name}</div>
                    </td>
                    <td className="p-4">
                      <div className="max-w-xs">
                        <div className="font-medium line-clamp-1">{complaint.subject}</div>
                        <div className="text-sm text-muted-foreground line-clamp-2 mt-1">{complaint.description}</div>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        {getPriorityIcon(complaint.priority)}
                        <span className={`px-2 py-1 rounded-full text-xs font-medium ${getPriorityColor(complaint.priority)}`}>
                          {getPriorityText(complaint.priority)}
                        </span>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        {getStatusIcon(complaint.status)}
                        <span className={`px-2 py-1 rounded-full text-xs font-medium ${getStatusColor(complaint.status)}`}>
                          {getStatusText(complaint.status)}
                        </span>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2 text-sm text-muted-foreground">
                        <Calendar className="h-4 w-4" />
                        {new Date(complaint.created_at).toLocaleDateString('fa-IR')}
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        <button className="text-primary hover:text-primary/80 text-sm font-medium">
                          مشاهده
                        </button>
                        {complaint.status !== 'closed' && (
                          <button className="text-blue-600 hover:text-blue-500 text-sm font-medium">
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
        {filteredComplaints.length === 0 ? (
          <div className="bg-card rounded-xl border border-border p-8 text-center">
            <p className="text-muted-foreground text-lg">
              {searchTerm || statusFilter !== 'all' || priorityFilter !== 'all' ? 'شکایتی با این مشخصات یافت نشد' : 'هیچ شکایتی ثبت نشده است'}
            </p>
          </div>
        ) : (
          filteredComplaints.map((complaint) => (
            <div key={complaint.id} className="bg-card rounded-xl border border-border p-6 space-y-5 shadow-sm">
              {/* Header */}
              <div className="space-y-3">
                <div className="flex items-start justify-between">
                  <div className="flex-1">
                    <h3 className="text-xl font-bold text-foreground leading-tight">{complaint.subject}</h3>
                    <p className="text-base text-muted-foreground font-mono mt-1">{complaint.complaint_code}</p>
                  </div>
                  <div className="flex flex-col items-end gap-2">
                    <span className={`inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold ${
                      complaint.status === 'open' ? 'bg-red-100 text-red-800' :
                      complaint.status === 'in_review' ? 'bg-yellow-100 text-yellow-800' :
                      complaint.status === 'resolved' ? 'bg-green-100 text-green-800' :
                      'bg-gray-100 text-gray-800'
                    }`}>
                      {complaint.status === 'open' ? 'باز' :
                       complaint.status === 'in_review' ? 'در حال بررسی' :
                       complaint.status === 'resolved' ? 'حل شده' : 'بسته شده'}
                    </span>
                    <span className={`inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold ${
                      complaint.priority === 'high' ? 'bg-red-100 text-red-800' :
                      complaint.priority === 'medium' ? 'bg-yellow-100 text-yellow-800' :
                      'bg-blue-100 text-blue-800'
                    }`}>
                      اولویت {complaint.priority === 'high' ? 'بالا' :
                       complaint.priority === 'medium' ? 'متوسط' : 'پایین'}
                    </span>
                  </div>
                </div>
              </div>

              {/* Description */}
              <div className="bg-muted/30 rounded-lg p-4">
                <p className="text-base text-foreground leading-relaxed">{complaint.description}</p>
              </div>

              {/* Details */}
              <div className="space-y-4">
                <div className="flex items-center gap-3">
                  <User className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <div>
                    <p className="text-base font-semibold text-foreground">{complaint.complainant_name}</p>
                    <p className="text-sm text-muted-foreground font-mono" dir="ltr">{complaint.complainant_phone}</p>
                  </div>
                </div>
                
                <div className="flex items-center gap-3">
                  <Building className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <p className="text-base text-foreground">{complaint.pharmacy_name}</p>
                </div>
                
                <div className="flex items-center gap-3">
                  <Calendar className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <p className="text-base text-foreground">{new Date(complaint.created_at).toLocaleDateString('fa-IR')}</p>
                </div>
                
                {complaint.assigned_to && (
                  <div className="flex items-center gap-3">
                    <MessageSquare className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                    <div>
                      <p className="text-sm text-muted-foreground">مسئول رسیدگی</p>
                      <p className="text-base font-semibold text-foreground">{complaint.assigned_to}</p>
                    </div>
                  </div>
                )}
              </div>

              {/* Actions */}
              <div className="flex gap-3 pt-4 border-t border-border">
                <button className="flex-1 flex items-center justify-center gap-2 px-4 py-3 text-base font-medium bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 transition-colors">
                  <MessageSquare className="h-5 w-5" />
                  مشاهده جزئیات
                </button>
                {complaint.status !== 'resolved' && complaint.status !== 'closed' && (
                  <button className="flex-1 flex items-center justify-center gap-2 px-4 py-3 text-base font-medium bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                    <CheckCircle className="h-5 w-5" />
                    حل شده
                  </button>
                )}
              </div>
            </div>
          ))
        )}
      </div>

      {/* Add Complaint Form */}
      <AddComplaintForm
        isOpen={showAddModal}
        onClose={() => setShowAddModal(false)}
        onSuccess={fetchComplaints}
      />
    </div>
  )
}

export default ComplaintsPage