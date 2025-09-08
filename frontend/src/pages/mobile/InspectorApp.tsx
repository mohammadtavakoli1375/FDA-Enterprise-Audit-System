import React, { useState, useEffect } from 'react'
import { useAuthStore } from '@/store/authStore'
import { Camera, MapPin, FileText, Send, Wifi, WifiOff, CheckCircle, AlertTriangle } from 'lucide-react'
import toast from 'react-hot-toast'

interface InspectionForm {
  pharmacy_id: string
  pharmacy_name: string
  inspector_id: string
  inspection_date: string
  checklist_items: ChecklistItem[]
  photos: string[]
  notes: string
  location: {
    latitude: number
    longitude: number
  } | null
  offline_mode: boolean
}

interface ChecklistItem {
  id: string
  category: string
  item: string
  status: 'pass' | 'fail' | 'na'
  notes?: string
  photo?: string
}

const InspectorApp: React.FC = () => {
  const { user } = useAuthStore()
  const [isOnline, setIsOnline] = useState(navigator.onLine)
  const [currentInspection, setCurrentInspection] = useState<InspectionForm | null>(null)
  const [pendingInspections, setPendingInspections] = useState<InspectionForm[]>([])
  const [activeTab, setActiveTab] = useState<'new' | 'pending' | 'history'>('new')
  const [location, setLocation] = useState<GeolocationPosition | null>(null)
  const [cameraStream, setCameraStream] = useState<MediaStream | null>(null)

  // Default checklist items
  const defaultChecklist: ChecklistItem[] = [
    {
      id: '1',
      category: 'مجوزها و مدارک',
      item: 'پروانه فعالیت معتبر',
      status: 'na'
    },
    {
      id: '2', 
      category: 'مجوزها و مدارک',
      item: 'کارت شناسایی داروساز مسئول',
      status: 'na'
    },
    {
      id: '3',
      category: 'شرایط فیزیکی',
      item: 'نظافت و بهداشت محیط',
      status: 'na'
    },
    {
      id: '4',
      category: 'شرایط فیزیکی', 
      item: 'دمای مناسب نگهداری دارو',
      status: 'na'
    },
    {
      id: '5',
      category: 'شرایط فیزیکی',
      item: 'روشنایی کافی',
      status: 'na'
    },
    {
      id: '6',
      category: 'موجودی و انبارداری',
      item: 'نگهداری صحیح داروها',
      status: 'na'
    },
    {
      id: '7',
      category: 'موجودی و انبارداری',
      item: 'بررسی تاریخ انقضا',
      status: 'na'
    },
    {
      id: '8',
      category: 'مدارک و سوابق',
      item: 'ثبت صحیح نسخه‌ها',
      status: 'na'
    }
  ]

  useEffect(() => {
    // Monitor online status
    const handleOnline = () => {
      setIsOnline(true)
      toast.success('اتصال اینترنت برقرار شد')
      syncPendingInspections()
    }
    
    const handleOffline = () => {
      setIsOnline(false)
      toast.error('اتصال اینترنت قطع شد - حالت آفلاین فعال')
    }

    window.addEventListener('online', handleOnline)
    window.addEventListener('offline', handleOffline)

    // Get location
    getCurrentLocation()

    // Load pending inspections from localStorage
    loadPendingInspections()

    return () => {
      window.removeEventListener('online', handleOnline)
      window.removeEventListener('offline', handleOffline)
      if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop())
      }
    }
  }, [])

  const getCurrentLocation = () => {
    if ('geolocation' in navigator) {
      navigator.geolocation.getCurrentPosition(
        (position) => {
          setLocation(position)
        },
        (error) => {
          console.error('Error getting location:', error)
          toast.error('خطا در دریافت موقعیت مکانی')
        },
        {
          enableHighAccuracy: true,
          timeout: 10000,
          maximumAge: 300000
        }
      )
    }
  }

  const startNewInspection = () => {
    const newInspection: InspectionForm = {
      pharmacy_id: '',
      pharmacy_name: '',
      inspector_id: user?.id || '',
      inspection_date: new Date().toISOString(),
      checklist_items: [...defaultChecklist],
      photos: [],
      notes: '',
      location: location ? {
        latitude: location.coords.latitude,
        longitude: location.coords.longitude
      } : null,
      offline_mode: !isOnline
    }
    
    setCurrentInspection(newInspection)
    setActiveTab('new')
  }

  const updateChecklistItem = (itemId: string, status: 'pass' | 'fail' | 'na', notes?: string) => {
    if (!currentInspection) return

    const updatedItems = currentInspection.checklist_items.map(item => 
      item.id === itemId ? { ...item, status, notes } : item
    )

    setCurrentInspection({
      ...currentInspection,
      checklist_items: updatedItems
    })
  }

  const takePhoto = async () => {
    try {
      if (!cameraStream) {
        const stream = await navigator.mediaDevices.getUserMedia({ 
          video: { facingMode: 'environment' } 
        })
        setCameraStream(stream)
      }

      // Create video element to capture frame
      const video = document.createElement('video')
      video.srcObject = cameraStream
      video.play()

      video.addEventListener('loadedmetadata', () => {
        const canvas = document.createElement('canvas')
        canvas.width = video.videoWidth
        canvas.height = video.videoHeight
        
        const ctx = canvas.getContext('2d')
        ctx?.drawImage(video, 0, 0)
        
        const photoData = canvas.toDataURL('image/jpeg', 0.8)
        
        if (currentInspection) {
          setCurrentInspection({
            ...currentInspection,
            photos: [...currentInspection.photos, photoData]
          })
        }
        
        toast.success('عکس گرفته شد')
      })
    } catch (error) {
      console.error('Camera error:', error)
      toast.error('خطا در دسترسی به دوربین')
    }
  }

  const saveInspection = async () => {
    if (!currentInspection) return

    try {
      if (isOnline) {
        // Send to server
        const response = await fetch('/api/inspections', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(currentInspection)
        })

        if (response.ok) {
          toast.success('بازرسی با موفقیت ثبت شد')
          setCurrentInspection(null)
        } else {
          throw new Error('Server error')
        }
      } else {
        // Save locally for later sync
        const pending = [...pendingInspections, currentInspection]
        setPendingInspections(pending)
        localStorage.setItem('pendingInspections', JSON.stringify(pending))
        
        toast.success('بازرسی در حالت آفلاین ذخیره شد')
        setCurrentInspection(null)
      }
    } catch (error) {
      console.error('Save error:', error)
      
      // Fallback to offline save
      const pending = [...pendingInspections, currentInspection]
      setPendingInspections(pending)
      localStorage.setItem('pendingInspections', JSON.stringify(pending))
      
      toast.error('خطا در ارسال - در حالت آفلاین ذخیره شد')
      setCurrentInspection(null)
    }
  }

  const loadPendingInspections = () => {
    const saved = localStorage.getItem('pendingInspections')
    if (saved) {
      setPendingInspections(JSON.parse(saved))
    }
  }

  const syncPendingInspections = async () => {
    if (!isOnline || pendingInspections.length === 0) return

    try {
      for (const inspection of pendingInspections) {
        const response = await fetch('/api/inspections', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(inspection)
        })

        if (response.ok) {
          // Remove from pending list
          const updated = pendingInspections.filter(p => p !== inspection)
          setPendingInspections(updated)
          localStorage.setItem('pendingInspections', JSON.stringify(updated))
        }
      }
      
      if (pendingInspections.length > 0) {
        toast.success(`${pendingInspections.length} بازرسی همگام‌سازی شد`)
      }
    } catch (error) {
      console.error('Sync error:', error)
      toast.error('خطا در همگام‌سازی')
    }
  }

  const getStatusColor = (status: 'pass' | 'fail' | 'na') => {
    switch (status) {
      case 'pass': return 'text-green-600 bg-green-100'
      case 'fail': return 'text-red-600 bg-red-100'
      default: return 'text-gray-600 bg-gray-100'
    }
  }

  const getStatusIcon = (status: 'pass' | 'fail' | 'na') => {
    switch (status) {
      case 'pass': return <CheckCircle className="w-5 h-5" />
      case 'fail': return <AlertTriangle className="w-5 h-5" />
      default: return <FileText className="w-5 h-5" />
    }
  }

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Header */}
      <div className="bg-blue-600 text-white p-4 sticky top-0 z-10">
        <div className="flex items-center justify-between">
          <h1 className="text-xl font-bold">اپلیکیشن بازرس FDA</h1>
          <div className="flex items-center gap-2">
            {isOnline ? (
              <Wifi className="w-5 h-5 text-green-300" />
            ) : (
              <WifiOff className="w-5 h-5 text-red-300" />
            )}
            <span className="text-sm">
              {isOnline ? 'آنلاین' : 'آفلاین'}
            </span>
          </div>
        </div>
        
        {user && (
          <div className="mt-2 text-sm opacity-90">
            بازرس: {user.name} | {pendingInspections.length} بازرسی در انتظار همگام‌سازی
          </div>
        )}
      </div>

      {/* Navigation Tabs */}
      <div className="bg-white border-b">
        <div className="flex">
          {[
            { key: 'new', label: 'بازرسی جدید', count: currentInspection ? 1 : 0 },
            { key: 'pending', label: 'در انتظار ارسال', count: pendingInspections.length },
            { key: 'history', label: 'تاریخچه', count: 0 }
          ].map(tab => (
            <button
              key={tab.key}
              onClick={() => setActiveTab(tab.key as any)}
              className={`flex-1 p-4 text-center relative ${
                activeTab === tab.key
                  ? 'text-blue-600 border-b-2 border-blue-600'
                  : 'text-gray-600'
              }`}
            >
              {tab.label}
              {tab.count > 0 && (
                <span className="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                  {tab.count}
                </span>
              )}
            </button>
          ))}
        </div>
      </div>

      {/* Content */}
      <div className="p-4">
        {activeTab === 'new' && (
          <div>
            {!currentInspection ? (
              <div className="text-center py-8">
                <FileText className="w-16 h-16 text-gray-400 mx-auto mb-4" />
                <h3 className="text-lg font-semibold text-gray-700 mb-2">
                  شروع بازرسی جدید
                </h3>
                <p className="text-gray-500 mb-6">
                  برای شروع بازرسی جدید روی دکمه زیر کلیک کنید
                </p>
                <button
                  onClick={startNewInspection}
                  className="bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold"
                >
                  شروع بازرسی
                </button>
              </div>
            ) : (
              <div className="space-y-6">
                {/* Pharmacy Info */}
                <div className="bg-white p-4 rounded-lg shadow">
                  <h3 className="font-semibold mb-3">اطلاعات داروخانه</h3>
                  <div className="space-y-3">
                    <input
                      type="text"
                      placeholder="نام داروخانه"
                      value={currentInspection.pharmacy_name}
                      onChange={(e) => setCurrentInspection({
                        ...currentInspection,
                        pharmacy_name: e.target.value
                      })}
                      className="w-full p-3 border rounded-lg"
                    />
                    <input
                      type="text"
                      placeholder="کد داروخانه"
                      value={currentInspection.pharmacy_id}
                      onChange={(e) => setCurrentInspection({
                        ...currentInspection,
                        pharmacy_id: e.target.value
                      })}
                      className="w-full p-3 border rounded-lg"
                    />
                    {location && (
                      <div className="flex items-center gap-2 text-sm text-gray-600">
                        <MapPin className="w-4 h-4" />
                        <span>
                          موقعیت: {location.coords.latitude.toFixed(6)}, {location.coords.longitude.toFixed(6)}
                        </span>
                      </div>
                    )}
                  </div>
                </div>

                {/* Checklist */}
                <div className="bg-white p-4 rounded-lg shadow">
                  <h3 className="font-semibold mb-3">چک‌لیست بازرسی</h3>
                  <div className="space-y-4">
                    {Object.entries(
                      currentInspection.checklist_items.reduce((acc, item) => {
                        if (!acc[item.category]) acc[item.category] = []
                        acc[item.category].push(item)
                        return acc
                      }, {} as Record<string, ChecklistItem[]>)
                    ).map(([category, items]) => (
                      <div key={category}>
                        <h4 className="font-medium text-gray-700 mb-2">{category}</h4>
                        <div className="space-y-2">
                          {items.map(item => (
                            <div key={item.id} className="border rounded-lg p-3">
                              <div className="flex items-center justify-between mb-2">
                                <span className="text-sm">{item.item}</span>
                                <div className={`flex items-center gap-1 px-2 py-1 rounded text-xs ${getStatusColor(item.status)}`}>
                                  {getStatusIcon(item.status)}
                                  <span>{item.status === 'pass' ? 'تأیید' : item.status === 'fail' ? 'رد' : 'بررسی نشده'}</span>
                                </div>
                              </div>
                              <div className="flex gap-2">
                                <button
                                  onClick={() => updateChecklistItem(item.id, 'pass')}
                                  className={`flex-1 py-2 px-3 rounded text-sm ${
                                    item.status === 'pass'
                                      ? 'bg-green-600 text-white'
                                      : 'bg-gray-100 text-gray-700'
                                  }`}
                                >
                                  تأیید
                                </button>
                                <button
                                  onClick={() => updateChecklistItem(item.id, 'fail')}
                                  className={`flex-1 py-2 px-3 rounded text-sm ${
                                    item.status === 'fail'
                                      ? 'bg-red-600 text-white'
                                      : 'bg-gray-100 text-gray-700'
                                  }`}
                                >
                                  رد
                                </button>
                                <button
                                  onClick={() => updateChecklistItem(item.id, 'na')}
                                  className={`flex-1 py-2 px-3 rounded text-sm ${
                                    item.status === 'na'
                                      ? 'bg-gray-600 text-white'
                                      : 'bg-gray-100 text-gray-700'
                                  }`}
                                >
                                  N/A
                                </button>
                              </div>
                            </div>
                          ))}
                        </div>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Photos */}
                <div className="bg-white p-4 rounded-lg shadow">
                  <div className="flex items-center justify-between mb-3">
                    <h3 className="font-semibold">تصاویر ({currentInspection.photos.length})</h3>
                    <button
                      onClick={takePhoto}
                      className="flex items-center gap-2 bg-blue-600 text-white px-3 py-2 rounded-lg text-sm"
                    >
                      <Camera className="w-4 h-4" />
                      عکس بگیر
                    </button>
                  </div>
                  {currentInspection.photos.length > 0 && (
                    <div className="grid grid-cols-3 gap-2">
                      {currentInspection.photos.map((photo, index) => (
                        <img
                          key={index}
                          src={photo}
                          alt={`تصویر ${index + 1}`}
                          className="w-full h-20 object-cover rounded"
                        />
                      ))}
                    </div>
                  )}
                </div>

                {/* Notes */}
                <div className="bg-white p-4 rounded-lg shadow">
                  <h3 className="font-semibold mb-3">یادداشت‌ها</h3>
                  <textarea
                    value={currentInspection.notes}
                    onChange={(e) => setCurrentInspection({
                      ...currentInspection,
                      notes: e.target.value
                    })}
                    placeholder="یادداشت‌های اضافی..."
                    className="w-full p-3 border rounded-lg h-24 resize-none"
                  />
                </div>

                {/* Actions */}
                <div className="flex gap-3">
                  <button
                    onClick={saveInspection}
                    className="flex-1 bg-green-600 text-white py-3 rounded-lg font-semibold flex items-center justify-center gap-2"
                  >
                    <Send className="w-5 h-5" />
                    {isOnline ? 'ثبت و ارسال' : 'ذخیره آفلاین'}
                  </button>
                  <button
                    onClick={() => setCurrentInspection(null)}
                    className="px-6 py-3 border border-gray-300 rounded-lg font-semibold text-gray-700"
                  >
                    انصراف
                  </button>
                </div>
              </div>
            )}
          </div>
        )}

        {activeTab === 'pending' && (
          <div>
            {pendingInspections.length === 0 ? (
              <div className="text-center py-8">
                <FileText className="w-16 h-16 text-gray-400 mx-auto mb-4" />
                <h3 className="text-lg font-semibold text-gray-700 mb-2">
                  هیچ بازرسی در انتظار نیست
                </h3>
                <p className="text-gray-500">
                  تمام بازرسی‌ها ارسال شده‌اند
                </p>
              </div>
            ) : (
              <div className="space-y-4">
                <div className="flex items-center justify-between">
                  <h3 className="font-semibold">
                    {pendingInspections.length} بازرسی در انتظار ارسال
                  </h3>
                  {isOnline && (
                    <button
                      onClick={syncPendingInspections}
                      className="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm"
                    >
                      همگام‌سازی همه
                    </button>
                  )}
                </div>
                
                {pendingInspections.map((inspection, index) => (
                  <div key={index} className="bg-white p-4 rounded-lg shadow">
                    <div className="flex items-center justify-between mb-2">
                      <h4 className="font-medium">{inspection.pharmacy_name || 'داروخانه بدون نام'}</h4>
                      <span className="text-xs text-gray-500">
                        {new Date(inspection.inspection_date).toLocaleDateString('fa-IR')}
                      </span>
                    </div>
                    <div className="text-sm text-gray-600">
                      <div>کد: {inspection.pharmacy_id}</div>
                      <div>تصاویر: {inspection.photos.length}</div>
                      <div>وضعیت: در انتظار ارسال</div>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        )}

        {activeTab === 'history' && (
          <div className="text-center py-8">
            <FileText className="w-16 h-16 text-gray-400 mx-auto mb-4" />
            <h3 className="text-lg font-semibold text-gray-700 mb-2">
              تاریخچه بازرسی‌ها
            </h3>
            <p className="text-gray-500">
              این بخش در نسخه‌های آینده اضافه خواهد شد
            </p>
          </div>
        )}
      </div>
    </div>
  )
}

export default InspectorApp