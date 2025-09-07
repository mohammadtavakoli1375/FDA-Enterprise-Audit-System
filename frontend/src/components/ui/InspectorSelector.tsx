import React, { useState, useEffect } from 'react'
import { User, ChevronDown } from 'lucide-react'
import api from '@/services/apiClient'

interface Inspector {
  id: string
  first_name: string
  last_name: string
  username: string
  email: string
  phone: string
  status: 'active' | 'inactive'
}

interface InspectorSelectorProps {
  value?: string
  onChange: (inspectorId: string, inspectorName: string) => void
  placeholder?: string
  className?: string
  disabled?: boolean
  label?: string
  error?: string | undefined
  required?: boolean
}

const InspectorSelector: React.FC<InspectorSelectorProps> = ({
  value,
  onChange,
  placeholder = 'انتخاب بازرس',
  className = '',
  disabled = false,
  label,
  error,
  required = false
}) => {
  const [inspectors, setInspectors] = useState<Inspector[]>([])
  const [loading, setLoading] = useState(true)
  const [isOpen, setIsOpen] = useState(false)
  const [selectedInspector, setSelectedInspector] = useState<Inspector | null>(null)

  // دریافت لیست بازرسان از API
  useEffect(() => {
    const fetchInspectors = async () => {
      try {
        setLoading(true)
        const response = await api.get('/users')
        
        // فیلتر کردن فقط بازرسان فعال
        const activeInspectors = Object.values(response.data)
          .filter((user: any) => user.role === 'inspector' && user.status === 'active')
          .map((user: any) => ({
            id: user.id,
            first_name: user.first_name,
            last_name: user.last_name,
            username: user.username,
            email: user.email,
            phone: user.phone,
            status: user.status
          }))
        
        setInspectors(activeInspectors)
        
        // اگر value موجود است، بازرس مربوطه را پیدا کن
        if (value) {
          const selected = activeInspectors.find(inspector => inspector.id === value)
          setSelectedInspector(selected || null)
        }
      } catch (error) {
        console.error('خطا در دریافت لیست بازرسان:', error)
      } finally {
        setLoading(false)
      }
    }

    fetchInspectors()
  }, [value])

  // انتخاب بازرس
  const handleSelectInspector = (inspector: Inspector) => {
    setSelectedInspector(inspector)
    const fullName = `${inspector.first_name} ${inspector.last_name}`
    onChange(inspector.id, fullName)
    setIsOpen(false)
  }

  // پاک کردن انتخاب
  const handleClear = () => {
    setSelectedInspector(null)
    onChange('', '')
  }

  return (
    <div className="relative">
      {label && (
        <label className="block text-sm font-medium text-foreground mb-2">
          <User className="inline h-4 w-4 ml-1" />
          {label}
          {required && <span className="text-red-500 mr-1">*</span>}
        </label>
      )}
      
      <div className="relative">
        <button
          type="button"
          onClick={() => !disabled && !loading && setIsOpen(!isOpen)}
          disabled={disabled || loading}
          className={`w-full px-3 py-2 pr-10 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-right ${
            error ? 'border-red-500' : 'border-border'
          } ${
            disabled || loading ? 'bg-muted cursor-not-allowed' : 'bg-background cursor-pointer hover:border-primary/50'
          } ${className}`}
        >
          {loading ? (
            <span className="text-muted-foreground">در حال بارگذاری...</span>
          ) : selectedInspector ? (
            <div className="flex items-center justify-between">
              <span className="text-foreground">
                {selectedInspector.first_name} {selectedInspector.last_name}
              </span>
              <span className="text-xs text-muted-foreground">
                {selectedInspector.username}
              </span>
            </div>
          ) : (
            <span className="text-muted-foreground">{placeholder}</span>
          )}
        </button>
        
        <ChevronDown 
          className={`absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground transition-transform ${
            isOpen ? 'rotate-180' : ''
          }`}
        />
      </div>

      {error && (
        <p className="text-red-500 text-sm mt-1">{error}</p>
      )}

      {/* Dropdown Menu */}
      {isOpen && !loading && (
        <div className="absolute top-full left-0 right-0 mt-1 bg-background border border-border rounded-lg shadow-lg z-50 max-h-60 overflow-y-auto">
          {inspectors.length === 0 ? (
            <div className="p-4 text-center text-muted-foreground">
              هیچ بازرس فعالی یافت نشد
            </div>
          ) : (
            <>
              {selectedInspector && (
                <button
                  type="button"
                  onClick={handleClear}
                  className="w-full px-4 py-3 text-right hover:bg-muted transition-colors border-b border-border text-red-600"
                >
                  پاک کردن انتخاب
                </button>
              )}
              
              {inspectors.map((inspector) => (
                <button
                  key={inspector.id}
                  type="button"
                  onClick={() => handleSelectInspector(inspector)}
                  className={`w-full px-4 py-3 text-right hover:bg-muted transition-colors border-b border-border last:border-b-0 ${
                    selectedInspector?.id === inspector.id ? 'bg-primary/10 text-primary' : 'text-foreground'
                  }`}
                >
                  <div className="flex items-center justify-between">
                    <div className="text-right">
                      <div className="font-medium">
                        {inspector.first_name} {inspector.last_name}
                      </div>
                      <div className="text-xs text-muted-foreground">
                        {inspector.username} • {inspector.email}
                      </div>
                    </div>
                    <div className="text-xs text-muted-foreground">
                      {inspector.phone}
                    </div>
                  </div>
                </button>
              ))}
            </>
          )}
        </div>
      )}
      
      {/* Backdrop */}
      {isOpen && (
        <div 
          className="fixed inset-0 z-40" 
          onClick={() => setIsOpen(false)}
        />
      )}
    </div>
  )
}

export default InspectorSelector