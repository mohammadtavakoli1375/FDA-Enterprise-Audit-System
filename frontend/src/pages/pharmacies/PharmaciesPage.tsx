import React, { useState, useEffect } from 'react'
import { Plus, Search, MapPin, Phone, CheckCircle, XCircle, Eye, Edit, User, FileText } from 'lucide-react'
import { useNavigate } from 'react-router-dom'
import api from '@/services/apiClient'
import AddPharmacyForm from '@/components/forms/AddPharmacyForm'

interface Pharmacy {
  id: string
  name: string
  license_number: string
  address: string
  phone: string
  manager_name: string
  owner_name?: string
  email?: string
  city: string
  status: 'active' | 'inactive' | 'suspended'
  type?: string
  established_date?: string
  last_inspection?: string
  inspection_score?: number
  hix_code?: string
  license_issue_date?: string
  license_expiry_date?: string
  postal_code?: string
  mobile_phone?: string
  total_staff?: number
  created_at: string
  updated_at?: string
}

const PharmaciesPage: React.FC = () => {
  const navigate = useNavigate()
  const [pharmacies, setPharmacies] = useState<Pharmacy[]>([])
  const [loading, setLoading] = useState(true)
  const [searchTerm, setSearchTerm] = useState('')
  const [statusFilter, setStatusFilter] = useState<string>('all')
  const [showAddModal, setShowAddModal] = useState(false)

  useEffect(() => {
    fetchPharmacies()
  }, [])

  const fetchPharmacies = async () => {
    try {
      const response = await api.get('/pharmacies')
      console.log('API Response:', response.data)
      setPharmacies(response.data.pharmacies || response.data || [])
    } catch (error) {
      console.error('خطا در دریافت داروخانه‌ها:', error)
    } finally {
      setLoading(false)
    }
  }

  const filteredPharmacies = pharmacies.filter(pharmacy => {
    const matchesSearch = pharmacy.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
                         pharmacy.license_number.includes(searchTerm) ||
                         (pharmacy.hix_code && pharmacy.hix_code.includes(searchTerm)) ||
                         (pharmacy.owner_name && pharmacy.owner_name.toLowerCase().includes(searchTerm.toLowerCase())) ||
                         pharmacy.manager_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
                         pharmacy.city.toLowerCase().includes(searchTerm.toLowerCase()) ||
                         pharmacy.phone.includes(searchTerm) ||
                         (pharmacy.mobile_phone && pharmacy.mobile_phone.includes(searchTerm))
    const matchesStatus = statusFilter === 'all' || pharmacy.status === statusFilter
    return matchesSearch && matchesStatus
  })

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'active':
        return <CheckCircle className="h-4 w-4 text-green-500" />
      case 'inactive':
        return <XCircle className="h-4 w-4 text-gray-500" />
      case 'suspended':
        return <XCircle className="h-4 w-4 text-red-500" />
      default:
        return null
    }
  }

  const getStatusText = (status: string) => {
    switch (status) {
      case 'active':
        return 'فعال'
      case 'inactive':
        return 'غیرفعال'
      case 'suspended':
        return 'تعلیق شده'
      default:
        return status
    }
  }

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'active':
        return 'bg-green-100 text-green-800'
      case 'inactive':
        return 'bg-gray-100 text-gray-800'
      case 'suspended':
        return 'bg-red-100 text-red-800'
      default:
        return 'bg-gray-100 text-gray-800'
    }
  }

  if (loading) {
    return (
      <div className="space-y-6">
        <h1 className="text-3xl font-bold text-foreground">مدیریت داروخانه‌ها</h1>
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
        <h1 className="text-2xl sm:text-3xl font-bold text-foreground">مدیریت داروخانه‌ها</h1>
        <button
          onClick={() => setShowAddModal(true)}
          className="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary text-primary-foreground px-4 py-2 rounded-lg hover:bg-primary/90 transition-colors"
        >
          <Plus className="h-4 w-4" />
          افزودن داروخانه
        </button>
      </div>

      {/* Stats Cards */}
      <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div className="bg-card p-4 rounded-lg border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-blue-100 rounded-lg">
              <MapPin className="h-5 w-5 text-blue-600" />
            </div>
            <div>
              <p className="text-sm text-muted-foreground">کل داروخانه‌ها</p>
              <p className="text-2xl font-bold">{pharmacies.length}</p>
            </div>
          </div>
        </div>
        
        <div className="bg-card p-4 rounded-lg border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-green-100 rounded-lg">
              <CheckCircle className="h-5 w-5 text-green-600" />
            </div>
            <div>
              <p className="text-sm text-muted-foreground">فعال</p>
              <p className="text-2xl font-bold">{pharmacies.filter(p => p.status === 'active').length}</p>
            </div>
          </div>
        </div>
        
        <div className="bg-card p-4 rounded-lg border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-gray-100 rounded-lg">
              <XCircle className="h-5 w-5 text-gray-600" />
            </div>
            <div>
              <p className="text-sm text-muted-foreground">غیرفعال</p>
              <p className="text-2xl font-bold">{pharmacies.filter(p => p.status === 'inactive').length}</p>
            </div>
          </div>
        </div>
        
        <div className="bg-card p-4 rounded-lg border border-border">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-red-100 rounded-lg">
              <XCircle className="h-5 w-5 text-red-600" />
            </div>
            <div>
              <p className="text-sm text-muted-foreground">تعلیق شده</p>
              <p className="text-2xl font-bold">{pharmacies.filter(p => p.status === 'suspended').length}</p>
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
                placeholder="جستجو در داروخانه‌ها..."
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
              <option value="suspended">تعلیق شده</option>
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
                <th className="text-right p-4 font-medium text-muted-foreground">نام داروخانه</th>
                <th className="text-right p-4 font-medium text-muted-foreground">کد HIX</th>
                <th className="text-right p-4 font-medium text-muted-foreground">کد پروانه</th>
                <th className="text-right p-4 font-medium text-muted-foreground">مالک</th>
                <th className="text-right p-4 font-medium text-muted-foreground">مؤسس</th>
                <th className="text-right p-4 font-medium text-muted-foreground">نوع</th>
                <th className="text-right p-4 font-medium text-muted-foreground">شهر</th>
                <th className="text-right p-4 font-medium text-muted-foreground">تلفن</th>
                <th className="text-right p-4 font-medium text-muted-foreground">آخرین بازرسی</th>
                <th className="text-right p-4 font-medium text-muted-foreground">امتیاز</th>
                <th className="text-right p-4 font-medium text-muted-foreground">وضعیت</th>
                <th className="text-right p-4 font-medium text-muted-foreground">عملیات</th>
              </tr>
            </thead>
            <tbody>
              {filteredPharmacies.length === 0 ? (
                <tr>
                  <td colSpan={12} className="text-center p-8 text-muted-foreground">
                    {searchTerm || statusFilter !== 'all' ? 'داروخانه‌ای با این مشخصات یافت نشد' : 'هیچ داروخانه‌ای ثبت نشده است'}
                  </td>
                </tr>
              ) : (
                filteredPharmacies.map((pharmacy) => (
                  <tr key={pharmacy.id} className="border-t border-border hover:bg-muted/30 transition-colors">
                    <td className="p-4">
                      <div className="font-medium">{pharmacy.name}</div>
                      <div className="text-xs text-muted-foreground">{pharmacy.type || 'داروخانه تمام‌وقت (روزانه در ساعات مشخص)'}</div>
                    </td>
                    <td className="p-4">
                      <div className="font-mono text-sm">{pharmacy.hix_code || 'تعریف نشده'}</div>
                    </td>
                    <td className="p-4">
                      <div className="font-mono text-sm">{pharmacy.license_number}</div>
                    </td>
                    <td className="p-4">
                      <div className="text-sm">{pharmacy.owner_name || pharmacy.manager_name}</div>
                    </td>
                    <td className="p-4">
                      <div className="text-sm">{pharmacy.manager_name}</div>
                    </td>
                    <td className="p-4">
                      <div className="text-sm">{pharmacy.type || 'داروخانه تمام‌وقت (روزانه در ساعات مشخص)'}</div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-1">
                        <MapPin className="h-3 w-3 text-muted-foreground" />
                        <span className="text-sm">{pharmacy.city}</span>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="text-sm font-mono">{pharmacy.phone}</div>
                      {pharmacy.mobile_phone && (
                        <div className="text-xs text-muted-foreground font-mono">{pharmacy.mobile_phone}</div>
                      )}
                    </td>
                    <td className="p-4">
                      <div className="text-sm">
                        {pharmacy.last_inspection ? new Date(pharmacy.last_inspection).toLocaleDateString('fa-IR') : 'ندارد'}
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="text-center">
                        {pharmacy.inspection_score ? (
                          <span className={`px-2 py-1 rounded text-xs font-bold ${
                            pharmacy.inspection_score >= 90 ? 'bg-green-100 text-green-800' :
                            pharmacy.inspection_score >= 70 ? 'bg-yellow-100 text-yellow-800' :
                            'bg-red-100 text-red-800'
                          }`}>
                            {pharmacy.inspection_score}
                          </span>
                        ) : (
                          <span className="text-xs text-muted-foreground">-</span>
                        )}
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        {getStatusIcon(pharmacy.status)}
                        <span className={`px-2 py-1 rounded-full text-xs font-medium ${getStatusColor(pharmacy.status)}`}>
                          {getStatusText(pharmacy.status)}
                        </span>
                      </div>
                    </td>
                    <td className="p-4">
                      <div className="flex items-center gap-2">
                        <button 
                          onClick={() => navigate(`/pharmacies/${pharmacy.id}`)}
                          className="flex items-center gap-1 text-primary hover:text-primary/80 text-sm font-medium px-2 py-1 rounded hover:bg-primary/10 transition-colors"
                        >
                          <Eye className="h-4 w-4" />
                          مشاهده
                        </button>
                        <button 
                          onClick={() => navigate(`/pharmacies/${pharmacy.id}/edit`)}
                          className="flex items-center gap-1 text-blue-600 hover:text-blue-500 text-sm font-medium px-2 py-1 rounded hover:bg-blue-50 transition-colors"
                        >
                          <Edit className="h-4 w-4" />
                          ویرایش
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
        {filteredPharmacies.length === 0 ? (
          <div className="bg-card rounded-xl border border-border p-8 text-center">
            <p className="text-muted-foreground text-lg">
              {searchTerm || statusFilter !== 'all' ? 'داروخانه‌ای با این مشخصات یافت نشد' : 'هیچ داروخانه‌ای ثبت نشده است'}
            </p>
          </div>
        ) : (
          filteredPharmacies.map((pharmacy) => (
            <div key={pharmacy.id} className="bg-card rounded-xl border border-border p-6 space-y-5 shadow-sm">
              {/* Header */}
              <div className="space-y-3">
                <div className="flex items-start justify-between">
                  <div className="flex-1">
                    <h3 className="text-xl font-bold text-foreground leading-tight">{pharmacy.name}</h3>
                  </div>
                  <div className="flex items-center">
                    <span className={`inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold ${
                      pharmacy.status === 'active' ? 'bg-green-100 text-green-800' :
                      pharmacy.status === 'inactive' ? 'bg-gray-100 text-gray-800' :
                      'bg-red-100 text-red-800'
                    }`}>
                      {pharmacy.status === 'active' ? 'فعال' :
                       pharmacy.status === 'inactive' ? 'غیرفعال' : 'تعلیق شده'}
                    </span>
                  </div>
                </div>
                <p className="text-base text-muted-foreground leading-relaxed">{pharmacy.type || 'داروخانه تمام‌وقت (روزانه در ساعات مشخص)'}</p>
              </div>

              {/* Key Info */}
              <div className="bg-muted/30 rounded-lg p-4 space-y-3">
                <div className="flex items-center justify-between">
                  <span className="text-base font-medium text-muted-foreground">کد پروانه</span>
                  <span className="text-base font-mono font-semibold text-foreground">{pharmacy.license_number}</span>
                </div>
                <div className="flex items-center justify-between">
                  <span className="text-base font-medium text-muted-foreground">شهر</span>
                  <span className="text-base font-semibold text-foreground">{pharmacy.city}</span>
                </div>
                <div className="flex items-center justify-between">
                  <span className="text-base font-medium text-muted-foreground">امتیاز بازرسی</span>
                  <span className={`text-lg font-bold ${
                    (pharmacy.inspection_score || 0) >= 90 ? 'text-green-600' :
                    (pharmacy.inspection_score || 0) >= 70 ? 'text-yellow-600' :
                    'text-red-600'
                  }`}>
                    {pharmacy.inspection_score || 'ندارد'}
                  </span>
                </div>
              </div>

              {/* Contact Info */}
              <div className="space-y-3">
                <div className="flex items-center gap-3">
                  <Phone className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                  <span className="text-base font-mono" dir="ltr">{pharmacy.phone}</span>
                </div>
                {pharmacy.owner_name && (
                  <div className="flex items-center gap-3">
                    <User className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                    <span className="text-base">{pharmacy.owner_name}</span>
                  </div>
                )}
                {pharmacy.hix_code && (
                  <div className="flex items-center gap-3">
                    <FileText className="h-5 w-5 text-muted-foreground flex-shrink-0" />
                    <span className="text-base font-mono">{pharmacy.hix_code}</span>
                  </div>
                )}
              </div>

              {/* Actions */}
              <div className="flex gap-3 pt-4 border-t border-border">
                <button
                  onClick={() => navigate(`/pharmacies/${pharmacy.id}`)}
                  className="flex-1 flex items-center justify-center gap-2 px-4 py-3 text-base font-medium bg-primary text-primary-foreground rounded-lg hover:bg-primary/90 transition-colors"
                >
                  <Eye className="h-5 w-5" />
                  مشاهده جزئیات
                </button>
                <button
                  onClick={() => navigate(`/pharmacies/${pharmacy.id}/edit`)}
                  className="flex-1 flex items-center justify-center gap-2 px-4 py-3 text-base font-medium bg-secondary text-secondary-foreground rounded-lg hover:bg-secondary/80 transition-colors"
                >
                  <Edit className="h-5 w-5" />
                  ویرایش
                </button>
              </div>
            </div>
          ))
        )}
      </div>

      {/* Add Pharmacy Form */}
      <AddPharmacyForm
        isOpen={showAddModal}
        onClose={() => setShowAddModal(false)}
        onSuccess={fetchPharmacies}
      />
    </div>
  )
}

export default PharmaciesPage