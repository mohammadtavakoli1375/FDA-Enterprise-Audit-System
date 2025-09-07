import React, { useState, useRef, useEffect } from 'react'
import { Calendar, ChevronLeft, ChevronRight } from 'lucide-react'
import moment from 'moment-jalaali'

// تنظیم moment برای استفاده از تقویم جلالی
moment.loadPersian({ usePersianDigits: false, dialect: 'persian-modern' })

interface PersianDatePickerProps {
  value?: string
  onChange: (date: string) => void
  placeholder?: string
  className?: string
  disabled?: boolean
  minDate?: string
  maxDate?: string
  label?: string
  error?: string | undefined
}

interface PersianDate {
  year: number
  month: number
  day: number
}

const PersianDatePicker: React.FC<PersianDatePickerProps> = ({
  value,
  onChange,
  placeholder = 'انتخاب تاریخ',
  className = '',
  disabled = false,
  minDate: _minDate,
  maxDate: _maxDate,
  label,
  error
}) => {
  const [isOpen, setIsOpen] = useState(false)
  const [currentDate, setCurrentDate] = useState<PersianDate>(() => {
    const today = new Date()
    return gregorianToPersian(today)
  })
  const [selectedDate, setSelectedDate] = useState<PersianDate | null>(() => {
    if (value) {
      const date = new Date(value)
      return gregorianToPersian(date)
    }
    return null
  })
  
  const dropdownRef = useRef<HTMLDivElement>(null)
  const inputRef = useRef<HTMLInputElement>(null)

  const persianMonths = [
    'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
    'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'
  ]

  const persianDays = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج']

  // تبدیل تاریخ میلادی به شمسی
  function gregorianToPersian(date: Date): PersianDate {
    const jMoment = moment(date)
    return {
      year: jMoment.jYear(),
      month: jMoment.jMonth() + 1, // moment.js months are 0-indexed
      day: jMoment.jDate()
    }
  }

  // تبدیل تاریخ شمسی به میلادی
  function persianToGregorian(persianDate: PersianDate): Date {
    const { year, month, day } = persianDate
    const jMoment = moment(`${year}/${month}/${day}`, 'jYYYY/jM/jD')
    return jMoment.toDate()
  }

  // محاسبه تعداد روزهای ماه شمسی
  function getDaysInPersianMonth(year: number, month: number): number {
    // روش سنتی محاسبه روزهای ماه شمسی
    if (month <= 6) {
      return 31 // فروردین تا شهریور
    } else if (month <= 11) {
      return 30 // مهر تا بهمن
    } else {
      // اسفند - بررسی سال کبیسه
      return isLeapYear(year) ? 30 : 29
    }
  }

  // بررسی سال کبیسه شمسی
  function isLeapYear(year: number): boolean {
    // الگوریتم ساده برای تشخیص سال کبیسه شمسی
    const breaks = [128, 29, 33, 33, 33, 29, 33, 33, 33, 29, 33, 33, 38, 29, 33, 33, 33, 29, 33, 33, 33, 29, 33, 33]
    let jp = 0
    let jump = 0
    
    for (let j = 0; j < breaks.length; j++) {
      const jm = breaks[j]
      jump += jm
      if (year < jump) break
      jp = jm
    }
    
    let n = year - jump + jp
    if (n < jp) {
      n = n - jp + 33 * Math.floor(jp / 33)
    }
    
    let leap = ((n % 33) % 4)
    if (jump === 33 && leap === 1) leap = 0
    
    return leap === 1
  }

  // محاسبه روز اول ماه
  function getFirstDayOfMonth(year: number, month: number): number {
    // تبدیل تاریخ شمسی به میلادی برای محاسبه روز هفته
    const gregorianDate = persianToGregorian({ year, month, day: 1 })
    const dayOfWeek = gregorianDate.getDay()
    return (dayOfWeek + 1) % 7 // تنظیم برای شروع از شنبه
  }

  // تولید روزهای ماه
  function generateCalendarDays(): (number | null)[] {
    const daysInMonth = getDaysInPersianMonth(currentDate.year, currentDate.month)
    const firstDay = getFirstDayOfMonth(currentDate.year, currentDate.month)
    const days: (number | null)[] = []

    // روزهای خالی ابتدای ماه
    for (let i = 0; i < firstDay; i++) {
      days.push(null)
    }

    // روزهای ماه
    for (let day = 1; day <= daysInMonth; day++) {
      days.push(day)
    }

    return days
  }

  // تغییر ماه
  const changeMonth = (direction: 'prev' | 'next') => {
    setCurrentDate(prev => {
      let newMonth = prev.month
      let newYear = prev.year

      if (direction === 'next') {
        newMonth += 1
        if (newMonth > 12) {
          newMonth = 1
          newYear += 1
        }
      } else {
        newMonth -= 1
        if (newMonth < 1) {
          newMonth = 12
          newYear -= 1
        }
      }

      return { year: newYear, month: newMonth, day: 1 }
    })
  }

  // انتخاب روز
  const selectDay = (day: number) => {
    const newDate = { ...currentDate, day }
    setSelectedDate(newDate)
    
    // تبدیل به فرمت ISO برای ارسال
    const gregorianDate = persianToGregorian(newDate)
    const isoString = gregorianDate.toISOString().split('T')[0]
    onChange(isoString)
    
    setIsOpen(false)
  }

  // فرمت نمایش تاریخ
  const formatDisplayDate = (date: PersianDate): string => {
    return `${date.year}/${date.month.toString().padStart(2, '0')}/${date.day.toString().padStart(2, '0')}`
  }

  // بستن dropdown با کلیک خارج
  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (dropdownRef.current && !dropdownRef.current.contains(event.target as Node)) {
        setIsOpen(false)
      }
    }

    document.addEventListener('mousedown', handleClickOutside)
    return () => document.removeEventListener('mousedown', handleClickOutside)
  }, [])

  const calendarDays = generateCalendarDays()

  return (
    <div className="relative" ref={dropdownRef}>
      {label && (
        <label className="block text-sm font-medium text-foreground mb-2">
          <Calendar className="inline h-4 w-4 ml-1" />
          {label}
        </label>
      )}
      
      <div className="relative">
        <input
          ref={inputRef}
          type="text"
          value={selectedDate ? formatDisplayDate(selectedDate) : ''}
          placeholder={placeholder}
          readOnly
          disabled={disabled}
          onClick={() => !disabled && setIsOpen(!isOpen)}
          onFocus={() => !disabled && setIsOpen(true)}
          className={`w-full px-3 py-2 pr-10 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary cursor-pointer ${
            error ? 'border-red-500' : 'border-border'
          } ${disabled ? 'bg-muted cursor-not-allowed' : 'bg-background'} ${className}`}
        />
        
        <Calendar 
          className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" 
        />
      </div>

      {error && (
        <p className="text-red-500 text-sm mt-1">{error}</p>
      )}

      {isOpen && (
        <div className="absolute top-full left-0 mt-1 bg-background border border-border rounded-lg shadow-lg z-50 p-4 min-w-[280px]">
          {/* Header */}
          <div className="flex items-center justify-between mb-4">
            <button
              type="button"
              onClick={() => changeMonth('prev')}
              className="p-1 hover:bg-muted rounded transition-colors"
            >
              <ChevronRight className="h-4 w-4" />
            </button>
            
            <div className="text-center">
              <div className="font-semibold text-foreground">
                {persianMonths[currentDate.month - 1]} {currentDate.year}
              </div>
            </div>
            
            <button
              type="button"
              onClick={() => changeMonth('next')}
              className="p-1 hover:bg-muted rounded transition-colors"
            >
              <ChevronLeft className="h-4 w-4" />
            </button>
          </div>

          {/* Days of week */}
          <div className="grid grid-cols-7 gap-1 mb-2">
            {persianDays.map((day, index) => (
              <div key={index} className="text-center text-xs font-medium text-muted-foreground p-2">
                {day}
              </div>
            ))}
          </div>

          {/* Calendar days */}
          <div className="grid grid-cols-7 gap-1">
            {calendarDays.map((day, index) => (
              <button
                key={index}
                type="button"
                onClick={() => day && selectDay(day)}
                disabled={!day}
                className={`p-2 text-sm rounded transition-colors ${
                  !day 
                    ? 'invisible' 
                    : selectedDate && 
                      selectedDate.year === currentDate.year && 
                      selectedDate.month === currentDate.month && 
                      selectedDate.day === day
                    ? 'bg-primary text-primary-foreground font-semibold'
                    : 'hover:bg-muted text-foreground'
                }`}
              >
                {day}
              </button>
            ))}
          </div>

          {/* Today button */}
          <div className="mt-4 pt-3 border-t border-border">
            <button
              type="button"
              onClick={() => {
                const today = new Date()
                const persianToday = gregorianToPersian(today)
                setCurrentDate(persianToday)
                selectDay(persianToday.day)
              }}
              className="w-full px-3 py-2 text-sm bg-secondary text-secondary-foreground rounded hover:bg-secondary/80 transition-colors"
            >
              امروز
            </button>
          </div>
        </div>
      )}
    </div>
  )
}

export default PersianDatePicker