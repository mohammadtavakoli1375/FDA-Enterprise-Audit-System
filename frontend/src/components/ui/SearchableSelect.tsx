import React, { useState, useRef, useEffect } from 'react'
import { ChevronDown, Search, Check } from 'lucide-react'

interface Option {
  id: string
  name: string
  license_number?: string
  address?: string
}

interface SearchableSelectProps {
  options: Option[]
  value: string
  onChange: (value: string) => void
  placeholder?: string
  loading?: boolean
  error?: string
  className?: string
}

const SearchableSelect: React.FC<SearchableSelectProps> = ({
  options,
  value,
  onChange,
  placeholder = "انتخاب کنید",
  loading = false,
  error,
  className = ""
}) => {
  const [isOpen, setIsOpen] = useState(false)
  const [searchTerm, setSearchTerm] = useState('')
  const dropdownRef = useRef<HTMLDivElement>(null)
  const searchInputRef = useRef<HTMLInputElement>(null)

  // فیلتر کردن گزینه‌ها بر اساس جستجو
  const filteredOptions = options.filter(option =>
    option.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
    (option.license_number && option.license_number.includes(searchTerm)) ||
    (option.address && option.address.toLowerCase().includes(searchTerm.toLowerCase()))
  )

  // پیدا کردن گزینه انتخاب شده
  const selectedOption = options.find(option => option.id === value)

  // بستن dropdown هنگام کلیک خارج از آن
  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (dropdownRef.current && !dropdownRef.current.contains(event.target as Node)) {
        setIsOpen(false)
        setSearchTerm('')
      }
    }

    document.addEventListener('mousedown', handleClickOutside)
    return () => document.removeEventListener('mousedown', handleClickOutside)
  }, [])

  // فوکوس روی input جستجو هنگام باز شدن dropdown
  useEffect(() => {
    if (isOpen && searchInputRef.current) {
      searchInputRef.current.focus()
    }
  }, [isOpen])

  const handleToggle = () => {
    setIsOpen(!isOpen)
    if (!isOpen) {
      setSearchTerm('')
    }
  }

  const handleSelect = (optionId: string) => {
    onChange(optionId)
    setIsOpen(false)
    setSearchTerm('')
  }

  const handleSearchChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    setSearchTerm(e.target.value)
  }

  return (
    <div className={`relative ${className}`} ref={dropdownRef}>
      {/* انتخابگر اصلی */}
      <button
        type="button"
        onClick={handleToggle}
        className={`w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-right flex items-center justify-between ${
          error ? 'border-red-500' : 'border-border'
        } ${loading ? 'opacity-50 cursor-not-allowed' : 'hover:border-primary/50'}`}
        disabled={loading}
      >
        <span className={selectedOption ? 'text-foreground' : 'text-muted-foreground'}>
          {selectedOption ? (
            <span>
              {selectedOption.name}
              {selectedOption.license_number && (
                <span className="text-muted-foreground text-sm mr-2">- {selectedOption.license_number}</span>
              )}
            </span>
          ) : (
            placeholder
          )}
        </span>
        <ChevronDown className={`h-4 w-4 transition-transform ${isOpen ? 'rotate-180' : ''}`} />
      </button>

      {/* Dropdown */}
      {isOpen && (
        <div className="absolute z-50 w-full mt-1 bg-card border border-border rounded-lg shadow-lg max-h-60 overflow-hidden">
          {/* جستجو */}
          <div className="p-2 border-b border-border">
            <div className="relative">
              <Search className="absolute right-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
              <input
                ref={searchInputRef}
                type="text"
                value={searchTerm}
                onChange={handleSearchChange}
                placeholder="جستجو..."
                className="w-full pr-10 pl-3 py-2 border border-border rounded focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm"
              />
            </div>
          </div>

          {/* لیست گزینه‌ها */}
          <div className="max-h-48 overflow-y-auto">
            {loading ? (
              <div className="flex items-center justify-center py-4">
                <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-primary"></div>
                <span className="mr-2 text-sm text-muted-foreground">در حال بارگذاری...</span>
              </div>
            ) : filteredOptions.length > 0 ? (
              filteredOptions.map((option) => (
                <button
                  key={option.id}
                  type="button"
                  onClick={() => handleSelect(option.id)}
                  className={`w-full px-3 py-2 text-right hover:bg-muted transition-colors flex items-center justify-between ${
                    value === option.id ? 'bg-primary/10 text-primary' : 'text-foreground'
                  }`}
                >
                  <div className="flex-1">
                    <div className="font-medium">{option.name}</div>
                    {option.license_number && (
                      <div className="text-sm text-muted-foreground">مجوز: {option.license_number}</div>
                    )}
                    {option.address && (
                      <div className="text-xs text-muted-foreground mt-1">{option.address}</div>
                    )}
                  </div>
                  {value === option.id && (
                    <Check className="h-4 w-4 text-primary" />
                  )}
                </button>
              ))
            ) : (
              <div className="px-3 py-4 text-center text-muted-foreground text-sm">
                {searchTerm ? 'نتیجه‌ای یافت نشد' : 'گزینه‌ای موجود نیست'}
              </div>
            )}
          </div>
        </div>
      )}

      {/* نمایش خطا */}
      {error && (
        <p className="text-red-500 text-sm mt-1">{error}</p>
      )}
    </div>
  )
}

export default SearchableSelect