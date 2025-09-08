import React from 'react'
import { useLocation, useNavigate, Link } from 'react-router-dom'
import { Home, Building, ClipboardList, MessageSquare, Plus, Users, BarChart3, LogOut, User } from 'lucide-react'
import { useAuthStore } from '@/store/authStore'

interface DashboardLayoutProps {
  children: React.ReactNode
}

export const DashboardLayout: React.FC<DashboardLayoutProps> = ({ children }) => {
  const location = useLocation()
  const navigate = useNavigate()
  const { user, logout } = useAuthStore()

  const handleLogout = () => {
    logout()
    navigate('/login')
  }
  
  const isActive = (path: string) => {
    return location.pathname === path || location.pathname.startsWith(path + '/')
  }

  // تعریف منوها بر اساس نقش کاربر
  const getNavigationItems = () => {
    // اگر کاربر citizen است، به پنل citizen هدایت شود
    if (user?.role === 'citizen') {
      return [
        { path: '/citizen/complaints/new', label: 'ثبت شکایت', icon: Plus, roles: ['citizen'] },
        { path: '/citizen/complaints/track', label: 'رهگیری شکایات', icon: MessageSquare, roles: ['citizen'] },
      ]
    }

    const baseItems = [
      { path: '/dashboard', label: 'داشبورد', icon: Home, roles: ['admin', 'inspector', 'user'] },
    ]

    const roleBasedItems = [
      // منوهای مخصوص مدیر دارو (admin)
      { path: '/pharmacies', label: 'داروخانه‌ها', icon: Building, roles: ['admin', 'inspector'] },
      { path: '/inspections', label: 'بازرسی‌ها', icon: ClipboardList, roles: ['admin', 'inspector'] },
      { path: '/inspections/new', label: 'بازرسی جدید', icon: Plus, roles: ['admin', 'inspector'] },
      { path: '/inspectors', label: 'مدیریت بازرسان', icon: Users, roles: ['admin'] },
      { path: '/reports', label: 'گزارش‌ها', icon: BarChart3, roles: ['admin', 'inspector'] },
      
      // منوهای مشترک
      { path: '/complaints', label: 'شکایات', icon: MessageSquare, roles: ['admin', 'inspector', 'user'] },
    ]

    // اگر user وجود ندارد یا role نامعتبر است، تمام منوها را نمایش بده
    if (!user || !user.role) {
      return [...baseItems, ...roleBasedItems]
    }

    return [...baseItems, ...roleBasedItems].filter(item => 
      item.roles.includes(user.role)
    )
  }

  const navigationItems = getNavigationItems()

  return (
    <div className="min-h-screen bg-background">
      <div className="flex">
        {/* Desktop Sidebar */}
        <div className="w-64 bg-card border-r border-border p-4">
          <h2 className="text-lg font-semibold mb-4">منوی اصلی</h2>
          <nav className="space-y-2">
            {navigationItems.map((item) => {
              const Icon = item.icon
              return (
                <Link
                  key={item.path}
                  to={item.path}
                  className={`flex items-center gap-3 p-3 rounded-lg transition-colors ${
                    isActive(item.path)
                      ? 'bg-primary text-primary-foreground'
                      : 'hover:bg-muted text-muted-foreground hover:text-foreground'
                  }`}
                >
                  <Icon className="h-5 w-5" />
                  <span>{item.label}</span>
                </Link>
              )
            })}
          </nav>
        </div>
        
        {/* Main Content */}
        <div className="flex-1 flex flex-col">
          {/* Header */}
          <header className="bg-card border-b border-border p-4">
            <div className="flex items-center justify-between">
              <h1 className="text-xl font-semibold">سیستم مدیریت داروخانه‌ها</h1>
              <div className="flex items-center gap-4">
                {/* User Info */}
                <div className="flex items-center gap-2 text-sm">
                  <User className="h-4 w-4" />
                  <span className="font-medium">{user?.first_name} {user?.last_name}</span>
                  <span className="text-muted-foreground">({user?.role === 'admin' ? 'مدیر دارو' : user?.role === 'inspector' ? 'بازرس' : 'کاربر'})</span>
                </div>
                {/* Logout Button */}
                <button
                  onClick={handleLogout}
                  className="flex items-center gap-2 px-3 py-2 text-sm font-medium text-red-600 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors"
                >
                  <LogOut className="h-4 w-4" />
                  خروج
                </button>
              </div>
            </div>
          </header>
          
          {/* Page Content */}
          <main className="flex-1 p-4 lg:p-6 pb-20 lg:pb-6">
            {children}
          </main>
        </div>
      </div>

      {/* Mobile Bottom Navigation */}
      <div className="hidden fixed bottom-0 left-0 right-0 bg-card border-t border-border">
        <nav className="flex justify-around items-center py-2">
          {navigationItems.slice(0, 4).map((item) => {
            const Icon = item.icon
            return (
              <Link
                key={item.path}
                to={item.path}
                className={`flex flex-col items-center gap-1 p-2 rounded-lg transition-colors min-w-0 flex-1 ${
                  isActive(item.path)
                    ? 'text-primary'
                    : 'text-muted-foreground hover:text-foreground'
                }`}
              >
                <Icon className="h-5 w-5" />
                <span className="text-xs font-medium truncate">{item.label}</span>
              </Link>
            )
          })}
        </nav>
      </div>
    </div>
  )
}

export default DashboardLayout