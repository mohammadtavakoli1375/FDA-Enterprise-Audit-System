import React, { useState, useEffect } from 'react'
import { Search, AlertCircle, CheckCircle, Clock, XCircle, Calendar, User, Building, MessageSquare, FileText } from 'lucide-react'
import api from '@/services/apiClient'

import { toast } from 'react-hot-toast'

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

const ComplaintTrackingPage: React.FC = () => {
  const [complaints, setComplaints] = useState<Complaint[]>([])
  const [loading, setLoading] = useState(true)
  const [searchTerm, setSearchTerm] = useState('')
  const [statusFilter, setStatusFilter] = useState<string>('all')

  useEffect(() => {
    fetchUserComplaints()
  }, [])

  const fetchUserComplaints = async () => {
    try {
      const response = await api.get('/complaints')
      setComplaints(response.data.complaints || [])
    } catch (error) {
      console.error('خطا در دریافت شکایات:', error)
      toast.error('خطا در دریافت شکایات')
    } finally {
      setLoading(false)
    }
  }

  const filteredComplaints = complaints.filter(complaint => {
    const matchesSearch = complaint.complaint_code.includes(searchTerm) ||
                         complaint.subject.toLowerCase().includes(searchTerm.toLowerCase()) ||
                         complaint.pharmacy_name.toLowerCase().includes(searchTerm.toLowerCase())
    const matchesStatus = statusFilter === 'all' || complaint.status === statusFilter
    return matchesSearch && matchesStatus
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
        return <AlertCircle className="h-4 w-4 text-gray-500" />
    }
  }

  const getStatusText = (status: string) => {
    switch (status) {
      case 'open': return 'باز'
      case 'in_review': return 'در حال بررسی'
      case 'resolved': return 'حل شده'
      case 'closed': return 'بسته شده'
      default: return status
    }
  }

  const getPriorityColor = (priority: string) => {
    switch (priority) {
      case 'high': return 'bg-red-100 text-red-800'
      case 'medium': return 'bg-yellow-100 text-yellow-800'
      case 'low': return 'bg-blue-100 text-blue-800'
      default: return 'bg-gray-100 text-gray-800'
    }
  }

  const getPriorityText = (priority: string) => {
    switch (priority) {
      case 'high': return 'بالا'
      case 'medium': return 'متوسط'
      case 'low': return 'پایین'
      default: return priority
    }
  }

  if (loading) {
    return (
      <div className="space-y-6">
        <h1 className="text-3xl font-bold text-foreground">رهگیری شکایات</h1>
        <div className="flex items-center justify-center h-64">
          <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
        </div>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="text-center space-y-2">
        <h1 className="text-3xl font-bold text-foreground">
          رهگیری شکایات
        </h1>
        <p className="text-muted-foreground">
          وضعیت و پیشرفت شکایات ثبت شده خود را مشاهده کنید
        </p>
      </div>

      {/* Stats */}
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

      {/* Filters */}
      <div className="flex flex-col sm:flex-row gap-4">
        <div className="relative flex-1">
          <Search className="absolute right-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
          <input
            type="text"
            placeholder="جستجو در کد شکایت، موضوع یا داروخانه..."
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
            className="w-full pr-10 pl-4 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
          />
        </div>
        
        <select
          value={statusFilter}
          onChange={(e) => setStatusFilter(e.target.value)}
          className="px-4 py-2 border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
        >
          <option value="all">همه وضعیت‌ها</option>
          <option value="open">باز</option>
          <option value="in_review">در حال بررسی</option>
          <option value="resolved">حل شده</option>
          <option value="closed">بسته شده</option>
        </select>
      </div>

      {/* Complaints List */}
      <div className="space-y-4">
        {filteredComplaints.length > 0 ? (
          filteredComplaints.map((complaint) => (
            <div key={complaint.id} className="bg-card p-6 rounded-lg border border-border hover:shadow-md transition-shadow">
              {/* Header */}
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
                <div className="flex items-center gap-3">
                  {getStatusIcon(complaint.status)}
                  <div>
                    <h3 className="text-lg font-semibold text-foreground">{complaint.subject}</h3>
                    <p className="text-sm text-muted-foreground font-mono">{complaint.complaint_code}</p>
                  </div>
                </div>
                
                <div className="flex flex-wrap gap-2">
                  <span className={`px-3 py-1 rounded-full text-xs font-medium ${
                    complaint.status === 'resolved' ? 'bg-green-100 text-green-800' :
                    complaint.status === 'in_review' ? 'bg-yellow-100 text-yellow-800' :
                    complaint.status === 'open' ? 'bg-red-100 text-red-800' :
                    'bg-gray-100 text-gray-800'
                  }`}>
                    {getStatusText(complaint.status)}
                  </span>
                  
                  <span className={`px-3 py-1 rounded-full text-xs font-medium ${getPriorityColor(complaint.priority)}`}>
                    اولویت {getPriorityText(complaint.priority)}
                  </span>
                </div>
              </div>

              {/* Description */}
              <div className="bg-muted/30 rounded-lg p-4 mb-4">
                <p className="text-base text-foreground leading-relaxed">{complaint.description}</p>
              </div>

              {/* Details */}
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div className="flex items-center gap-3">
                  <Building className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <div>
                    <p className="text-sm text-muted-foreground">داروخانه مورد شکایت</p>
                    <p className="text-base font-medium text-foreground">{complaint.pharmacy_name}</p>
                  </div>
                </div>
                
                <div className="flex items-center gap-3">
                  <Calendar className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <div>
                    <p className="text-sm text-muted-foreground">تاریخ ثبت</p>
                    <p className="text-base font-medium text-foreground">{new Date(complaint.created_at).toLocaleDateString('fa-IR')}</p>
                  </div>
                </div>
              </div>

              {complaint.assigned_to && (
                <div className="mt-4 pt-4 border-t border-border">
                  <div className="flex items-center gap-3">
                    <User className="h-5 w-5 text-muted-foreground" />
                    <div>
                      <p className="text-sm text-muted-foreground">تخصیص یافته به</p>
                      <p className="text-base font-medium text-foreground">{complaint.assigned_to}</p>
                    </div>
                  </div>
                </div>
              )}
            </div>
          ))
        ) : (
          <div className="text-center py-12">
            <FileText className="h-12 w-12 text-muted-foreground mx-auto mb-4" />
            <h3 className="text-lg font-semibold text-foreground mb-2">شکایتی یافت نشد</h3>
            <p className="text-muted-foreground">
              {searchTerm || statusFilter !== 'all' 
                ? 'هیچ شکایتی با فیلترهای انتخاب شده یافت نشد'
                : 'هنوز شکایتی ثبت نکرده‌اید'
              }
            </p>
          </div>
        )}
      </div>
    </div>
  )
}

export default ComplaintTrackingPage