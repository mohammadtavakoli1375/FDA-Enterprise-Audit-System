import React from 'react'
import { Link } from 'react-router-dom'
import { motion } from 'framer-motion'
import { Building2, Shield, Users, FileText } from 'lucide-react'

interface AuthLayoutProps {
  children: React.ReactNode
}

export const AuthLayout: React.FC<AuthLayoutProps> = ({ children }) => {
  const features = [
    {
      icon: Building2,
      title: 'مدیریت داروخانه‌ها',
      description: 'ثبت و مدیریت اطلاعات کامل داروخانه‌ها'
    },
    {
      icon: Shield,
      title: 'بازرسی و پایش',
      description: 'انجام بازرسی‌های دقیق و ثبت گزارش‌ها'
    },
    {
      icon: Users,
      title: 'شکایات مردمی',
      description: 'دریافت و پیگیری شکایات شهروندان'
    },
    {
      icon: FileText,
      title: 'گزارش‌گیری',
      description: 'تولید گزارش‌های تحلیلی و آماری'
    }
  ]

  return (
    <div className="min-h-screen bg-gradient-to-br from-primary/5 via-background to-secondary/5" role="main">
      <div className="flex min-h-screen">
        {/* Left Side - Branding & Features */}
        <div className="hidden lg:flex lg:w-1/2 xl:w-3/5 flex-col justify-center p-8 xl:p-12">
          <motion.div
            initial={{ opacity: 0, x: -50 }}
            animate={{ opacity: 1, x: 0 }}
            transition={{ duration: 0.6, ease: 'easeOut' }}
            className="max-w-lg"
          >
            {/* Logo & Title */}
            <div className="mb-8">
              <div className="flex items-center gap-3 mb-4">
                <div className="w-12 h-12 bg-primary rounded-xl flex items-center justify-center">
                  <Building2 className="w-6 h-6 text-primary-foreground" />
                </div>
                <div>
                  <h1 className="text-2xl font-bold text-foreground">
                    سیستم FDA
                  </h1>
                  <p className="text-sm text-muted-foreground">
                    مدیریت و بازرسی داروخانه‌ها
                  </p>
                </div>
              </div>
              
              <h2 className="text-3xl xl:text-4xl font-bold text-foreground mb-4">
                نظارت هوشمند بر
                <span className="text-primary block">
                  داروخانه‌های کشور
                </span>
              </h2>
              
              <p className="text-lg text-muted-foreground leading-relaxed">
                سیستم جامع مدیریت و بازرسی داروخانه‌ها با قابلیت ثبت شکایات، 
                پایش مستمر و تولید گزارش‌های تحلیلی برای بهبود کیفیت خدمات دارویی.
              </p>
            </div>

            {/* Features */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              {features.map((feature, index) => {
                const Icon = feature.icon
                return (
                  <motion.div
                    key={feature.title}
                    initial={{ opacity: 0, y: 20 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ 
                      duration: 0.4, 
                      delay: 0.2 + (index * 0.1),
                      ease: 'easeOut' 
                    }}
                    className="flex items-start gap-3 p-4 rounded-lg bg-card/50 border border-border/50 backdrop-blur-sm"
                  >
                    <div className="flex-shrink-0 w-8 h-8 bg-primary/10 rounded-lg flex items-center justify-center">
                      <Icon className="w-4 h-4 text-primary" />
                    </div>
                    <div className="min-w-0">
                      <h3 className="font-medium text-foreground text-sm mb-1">
                        {feature.title}
                      </h3>
                      <p className="text-xs text-muted-foreground leading-relaxed">
                        {feature.description}
                      </p>
                    </div>
                  </motion.div>
                )
              })}
            </div>

            {/* Stats */}
            <motion.div
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ duration: 0.4, delay: 0.8, ease: 'easeOut' }}
              className="mt-8 grid grid-cols-3 gap-4"
            >
              <div className="text-center">
                <div className="text-2xl font-bold text-primary">1000+</div>
                <div className="text-xs text-muted-foreground">داروخانه</div>
              </div>
              <div className="text-center">
                <div className="text-2xl font-bold text-primary">500+</div>
                <div className="text-xs text-muted-foreground">بازرسی</div>
              </div>
              <div className="text-center">
                <div className="text-2xl font-bold text-primary">24/7</div>
                <div className="text-xs text-muted-foreground">پشتیبانی</div>
              </div>
            </motion.div>
          </motion.div>
        </div>

        {/* Right Side - Auth Form */}
        <div className="flex-1 lg:w-1/2 xl:w-2/5 flex flex-col justify-center p-6 sm:p-8 lg:p-12">
          <div className="w-full max-w-md mx-auto">
            {/* Mobile Logo */}
            <div className="lg:hidden mb-8 text-center">
              <div className="inline-flex items-center gap-3 mb-4">
                <div className="w-10 h-10 bg-primary rounded-xl flex items-center justify-center">
                  <Building2 className="w-5 h-5 text-primary-foreground" />
                </div>
                <div className="text-start">
                  <h1 className="text-xl font-bold text-foreground">
                    سیستم FDA
                  </h1>
                  <p className="text-sm text-muted-foreground">
                    مدیریت و بازرسی داروخانه‌ها
                  </p>
                </div>
              </div>
            </div>

            {/* Auth Form */}
            <motion.div
              initial={{ opacity: 0, x: 50 }}
              animate={{ opacity: 1, x: 0 }}
              transition={{ duration: 0.6, ease: 'easeOut' }}
              className="bg-card border border-border rounded-2xl shadow-lg p-6 sm:p-8"
            >
              {children}
            </motion.div>

            {/* Footer Links */}
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              transition={{ duration: 0.4, delay: 0.4 }}
              className="mt-8 text-center space-y-4"
            >
              <div className="flex justify-center gap-6 text-sm">
                <Link 
                  to="/track-complaint" 
                  className="text-muted-foreground hover:text-primary transition-colors"
                >
                  پیگیری شکایت
                </Link>
                <Link 
                  to="/help" 
                  className="text-muted-foreground hover:text-primary transition-colors"
                >
                  راهنما
                </Link>
                <Link 
                  to="/contact" 
                  className="text-muted-foreground hover:text-primary transition-colors"
                >
                  تماس با ما
                </Link>
              </div>
              
              <div className="text-xs text-muted-foreground">
                © 2024 سیستم مدیریت و بازرسی داروخانه‌ها. تمامی حقوق محفوظ است.
              </div>
            </motion.div>
          </div>
        </div>
      </div>
    </div>
  )
}

export default AuthLayout