import React, { useState, useEffect } from 'react'
import { Plus, Search, User, Mail, Phone, Trash2, UserCheck, UserX } from 'lucide-react'
import api from '@/services/apiClient'
import { useAuthStore } from '@/store/authStore'
import { LoadingSpinner } from '@/components/ui/LoadingSpinner'
import AddInspectorForm from '@/components/forms/AddInspectorForm'
import toast from 'react-hot-toast'

interface Inspector {
  id: string
  first_name: string
  last_name: string
  username: string
  email: string
  phone: string
  national_id: string
  status: 'active' | 'inactive'
  last_login: string | null
  created_at: string
  updated_at: string
}

const InspectorsPage: React.FC = () => {
  const { user } = useAuthStore()
  const [inspectors, setInspectors] = useState<Inspector[]>([])
  const [loading, setLoading] = useState(true)
  const [searchTerm, setSearchTerm] = useState('')
  const [statusFilter, setStatusFilter] = useState('all')
  const [showAddForm, setShowAddForm] = useState(false)

  // بارگذاری لیست بازرسان
  const loadInspectors = async () => {
    try {
      setLoading(true)
      const response = await api.get('/users')
      
      // فیلتر کردن فقط بازرسان
      const inspectorsList = Object.values(response.data)
        .filter((user: any) => user.role === 'inspector')
        .map((user: any) => ({
          id: user.id,
          first_name: user.first_name,
          last_name: user.last_name,
          username: user.username,
          email: user.email,
          phone: user.phone,
          national_id: user.national_id,
          status: user.status,
          last_login: user.last_login,
          created_at: user.created_at,
          updated_at: user.updated_at
        }))
      
      setInspectors(inspectorsList)
    } catch (error) {
      console.error('خطا در بارگذاری بازرسان:', error)
      toast.error('خطا در بارگذاری لیست بازرسان')
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadInspectors()
  }, [])

  // فیلتر کردن بازرسان
  const filteredInspectors = inspectors.filter(inspector => {
    const matchesSearch = 
      inspector.first_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
      inspector.last_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
      inspector.username.toLowerCase().includes(searchTerm.toLowerCase()) ||
      inspector.email.toLowerCase().includes(searchTerm.toLowerCase())
    
    const matchesStatus = statusFilter === 'all' || inspector.status === statusFilter
    
    return matchesSearch && matchesStatus
  })

  // تغییر وضعیت بازرس
  const toggleInspectorStatus = async (inspectorId: string, currentStatus: string) => {
    try {
      const newStatus = currentStatus === 'active' ? 'inactive' : 'active'
      
      await api.put(`/users/${inspectorId}`, {
        status: newStatus
      })
      
      // به‌روزرسانی لیست محلی
      setInspectors(prev => 
        prev.map(inspector => 
          inspector.id === inspectorId 
            ? { ...inspector, status: newStatus as 'active' | 'inactive' }
            : inspector
        )
      )
      
      toast.success(`وضعیت بازرس با موفقیت ${newStatus === 'active' ? 'فعال' : 'غیرفعال'} شد`)
    } catch (error) {
      console.error('خطا در تغییر وضعیت بازرس:', error)
      toast.error('خطا در تغییر وضعیت بازرس')
    }
  }

  // حذف بازرس
  const deleteInspector = async (inspectorId: string) => {
    if (!confirm('آیا از حذف این بازرس اطمینان دارید؟')) {
      return
    }
    
    try {
      await api.delete(`/users/${inspectorId}`)
      
      // حذف از لیست محلی
      setInspectors(prev => prev.filter(inspector => inspector.id !== inspectorId))
      
      toast.success('بازرس با موفقیت حذف شد')
    } catch (error) {
      console.error('خطا در حذف بازرس:', error)
      toast.error('خطا در حذف بازرس')
    }
  }

  // بررسی دسترسی ادمین
  if (user?.role !== 'admin') {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <div className="text-center">
          <h2 className="text-2xl font-bold text-red-600 mb-4">دسترسی غیرمجاز</h2>
          <p className="text-muted-foreground">شما دسترسی لازم برای مشاهده این صفحه را ندارید.</p>
        </div>
      </div>
    )
  }

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <LoadingSpinner />
      </div>
    )
  }

  return (
    <div className="container mx-auto px-4 py-8 space-y-6">
      {/* Header */}
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl sm:text-3xl font-bold text-foreground">مدیریت بازرسان</h1>
          <p className="text-muted-foreground">مدیریت و نظارت بر بازرسان سیستم</p>
        </div>
        <button
          onClick={() => setShowAddForm(true)}
          className="w-full sm:w-auto flex items-center justify-center gap-2 px-4 py-2 bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 transition-colors"
        >
          <Plus className="h-4 w-4" />
          بازرس جدید
        </button>
      </div>

      {/* Stats Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border shadow-sm">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-xs sm:text-sm text-muted-foreground">کل بازرسان</p>
              <p className="text-xl sm:text-2xl font-bold text-foreground">{inspectors.length}</p>
            </div>
            <User className="h-6 w-6 sm:h-8 sm:w-8 text-primary" />
          </div>
        </div>
        
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border shadow-sm">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-xs sm:text-sm text-muted-foreground">بازرسان فعال</p>
              <p className="text-xl sm:text-2xl font-bold text-green-600">
                {inspectors.filter(i => i.status === 'active').length}
              </p>
            </div>
            <UserCheck className="h-6 w-6 sm:h-8 sm:w-8 text-green-600" />
          </div>
        </div>
        
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border shadow-sm">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-xs sm:text-sm text-muted-foreground">بازرسان غیرفعال</p>
              <p className="text-xl sm:text-2xl font-bold text-red-600">
                {inspectors.filter(i => i.status === 'inactive').length}
              </p>
            </div>
            <UserX className="h-6 w-6 sm:h-8 sm:w-8 text-red-600" />
          </div>
        </div>
        
        <div className="bg-card p-4 sm:p-6 rounded-xl border border-border shadow-sm">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-xs sm:text-sm text-muted-foreground">بازرسان آنلاین</p>
              <p className="text-xl sm:text-2xl font-bold text-blue-600">
                {inspectors.filter(i => i.last_login && new Date(i.last_login) > new Date(Date.now() - 24*60*60*1000)).length}
              </p>
            </div>
            <User className="h-6 w-6 sm:h-8 sm:w-8 text-blue-600" />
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
                placeholder="جستجو در بازرسان..."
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
              <option value="active">فعال</option>
              <option value="inactive">غیرفعال</option>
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
                <th className="text-right p-4 font-medium text-muted-foreground">نام و نام خانوادگی</th>
                <th className="text-right p-4 font-medium text-muted-foreground">نام کاربری</th>
                <th className="text-right p-4 font-medium text-muted-foreground">ایمیل</th>
                <th className="text-right p-4 font-medium text-muted-foreground">تلفن</th>
                <th className="text-right p-4 font-medium text-muted-foreground">وضعیت</th>
                <th className="text-right p-4 font-medium text-muted-foreground">آخرین ورود</th>
                <th className="text-right p-4 font-medium text-muted-foreground">عملیات</th>
              </tr>
            </thead>
            <tbody>
              {filteredInspectors.length === 0 ? (
                <tr>
                  <td colSpan={7} className="p-8 text-center text-muted-foreground">
                    {searchTerm || statusFilter !== 'all' ? 'بازرسی با این مشخصات یافت نشد' : 'هیچ بازرسی ثبت نشده است'}
                  </td>
                </tr>
              ) : (
                filteredInspectors.map((inspector) => (
                  <tr key={inspector.id} className="border-b border-border hover:bg-muted/30">
                    <td className="p-4">
                      <div className="flex items-center gap-3">
                        <div className="w-8 h-8 bg-primary/10 rounded-full flex items-center justify-center">
                          <User className="h-4 w-4 text-primary" />
                        </div>
                        <div>
                          <div className="font-medium text-foreground">
                            {inspector.first_name} {inspector.last_name}
                          </div>
                          <div className="text-sm text-muted-foreground">
                            {inspector.national_id}
                          </div>
                        </div>
                      </div>
                    </td>
                    <td className="p-4">
                      <span className="text-foreground">{inspector.username}</span>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        <Mail className="h-4 w-4 text-muted-foreground" />
                        <span className="text-foreground">{inspector.email}</span>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        <Phone className="h-4 w-4 text-muted-foreground" />
                        <span className="text-foreground">{inspector.phone}</span>
                      </div>
                    </td>
                    <td className="p-4">
                      <span className={`inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${
                        inspector.status === 'active' 
                          ? 'bg-green-100 text-green-800' 
                          : 'bg-red-100 text-red-800'
                      }`}>
                        {inspector.status === 'active' ? 'فعال' : 'غیرفعال'}
                      </span>
                    </td>
                    <td className="p-4">
                      <span className="text-sm text-muted-foreground">
                        {inspector.last_login 
                          ? new Date(inspector.last_login).toLocaleDateString('fa-IR')
                          : 'هرگز'
                        }
                      </span>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        <button
                          onClick={() => toggleInspectorStatus(inspector.id, inspector.status)}
                          className={`p-2 rounded-lg transition-colors ${
                            inspector.status === 'active'
                              ? 'text-red-600 hover:bg-red-50'
                              : 'text-green-600 hover:bg-green-50'
                          }`}
                          title={inspector.status === 'active' ? 'غیرفعال کردن' : 'فعال کردن'}
                        >
                          {inspector.status === 'active' ? <UserX className="h-4 w-4" /> : <UserCheck className="h-4 w-4" />}
                        </button>
                        <button
                          onClick={() => deleteInspector(inspector.id)}
                          className="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                          title="حذف"
                        >
                          <Trash2 className="h-4 w-4" />
                        </button>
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
        {filteredInspectors.length === 0 ? (
          <div className="bg-card rounded-xl border border-border p-8 text-center">
            <p className="text-muted-foreground text-lg">
              {searchTerm || statusFilter !== 'all' ? 'بازرسی با این مشخصات یافت نشد' : 'هیچ بازرسی ثبت نشده است'}
            </p>
          </div>
        ) : (
          filteredInspectors.map((inspector) => (
            <div key={inspector.id} className="bg-card rounded-xl border border-border p-6 space-y-5 shadow-sm">
              {/* Header */}
              <div className="flex items-start justify-between">
                <div className="flex items-center gap-3">
                  <div className="w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center">
                    <User className="h-6 w-6 text-primary" />
                  </div>
                  <div>
                    <h3 className="text-xl font-bold text-foreground">
                      {inspector.first_name} {inspector.last_name}
                    </h3>
                    <p className="text-base text-muted-foreground">{inspector.username}</p>
                  </div>
                </div>
                <span className={`inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold ${
                  inspector.status === 'active' 
                    ? 'bg-green-100 text-green-800' 
                    : 'bg-red-100 text-red-800'
                }`}>
                  {inspector.status === 'active' ? 'فعال' : 'غیرفعال'}
                </span>
              </div>

              {/* Details */}
              <div className="space-y-4">
                <div className="flex items-center gap-3">
                  <Mail className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <div>
                    <p className="text-sm text-muted-foreground">ایمیل</p>
                    <p className="text-base font-semibold text-foreground">{inspector.email}</p>
                  </div>
                </div>
                
                <div className="flex items-center gap-3">
                  <Phone className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <div>
                    <p className="text-sm text-muted-foreground">تلفن</p>
                    <p className="text-base font-semibold text-foreground">{inspector.phone}</p>
                  </div>
                </div>
                
                <div className="flex items-center gap-3">
                  <User className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <div>
                    <p className="text-sm text-muted-foreground">آخرین ورود</p>
                    <p className="text-base font-semibold text-foreground">
                      {inspector.last_login 
                        ? new Date(inspector.last_login).toLocaleDateString('fa-IR')
                        : 'هرگز'
                      }
                    </p>
                  </div>
                </div>
              </div>

              {/* Actions */}
              <div className="flex gap-3 pt-4 border-t border-border">
                <button
                  onClick={() => toggleInspectorStatus(inspector.id, inspector.status)}
                  className={`flex-1 flex items-center justify-center gap-2 px-4 py-3 text-base font-medium rounded-lg transition-colors ${
                    inspector.status === 'active'
                      ? 'bg-red-600 text-white hover:bg-red-700'
                      : 'bg-green-600 text-white hover:bg-green-700'
                  }`}
                >
                  {inspector.status === 'active' ? <UserX className="h-5 w-5" /> : <UserCheck className="h-5 w-5" />}
                  {inspector.status === 'active' ? 'غیرفعال کردن' : 'فعال کردن'}
                </button>
                <button
                  onClick={() => deleteInspector(inspector.id)}
                  className="flex-1 flex items-center justify-center gap-2 px-4 py-3 text-base font-medium bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors"
                >
                  <Trash2 className="h-5 w-5" />
                  حذف
                </button>
              </div>
            </div>
          ))
        )}
      </div>

      {/* Add Inspector Form */}
      <AddInspectorForm
        isOpen={showAddForm}
        onClose={() => setShowAddForm(false)}
        onSuccess={loadInspectors}
      />
    </div>
  )
}

export default InspectorsPage