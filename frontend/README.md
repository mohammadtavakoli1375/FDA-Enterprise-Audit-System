# سیستم مدیریت و بازرسی داروخانه‌ها - Frontend

Progressive Web App برای نظارت بر داروخانه‌ها با React + TypeScript + Tailwind CSS

## ویژگی‌ها

- ⚡ **React 18** با TypeScript
- 🎨 **Tailwind CSS** با پشتیبانی کامل RTL
- 📱 **Progressive Web App (PWA)**
- 🌙 **Dark/Light Mode**
- 🔄 **Offline Support**
- 🚀 **Vite** برای توسعه سریع
- 📊 **React Query** برای مدیریت state
- 🎭 **Framer Motion** برای انیمیشن‌ها
- 🧩 **Radix UI** برای کامپوننت‌های آماده
- 🔒 **JWT Authentication**
- 📝 **React Hook Form** برای فرم‌ها
- 🎯 **Zustand** برای state management

## پیش‌نیازها

- Node.js 18+
- npm 9+

## نصب و راه‌اندازی

### 1. نصب dependencies

```bash
cd frontend
npm install
```

### 2. تنظیم متغیرهای محیطی

```bash
cp .env.example .env
```

سپس فایل `.env` را ویرایش کنید:

```env
VITE_API_BASE_URL=http://localhost:8000/api
```

### 3. اجرای پروژه در حالت توسعه

```bash
npm run dev
```

پروژه در آدرس `http://localhost:3000` در دسترس خواهد بود.

### 4. ساخت نسخه production

```bash
npm run build
```

فایل‌های ساخته شده در پوشه `../public/app` قرار می‌گیرند.

### 5. پیش‌نمایش نسخه production

```bash
npm run preview
```

## Scripts موجود

- `npm run dev` - اجرای سرور توسعه
- `npm run build` - ساخت نسخه production
- `npm run preview` - پیش‌نمایش نسخه production
- `npm run lint` - بررسی کد با ESLint
- `npm run lint:fix` - اصلاح خودکار مشکلات lint
- `npm run type-check` - بررسی نوع‌ها با TypeScript
- `npm run format` - فرمت کردن کد با Prettier
- `npm run test` - اجرای تست‌ها
- `npm run coverage` - گزارش coverage تست‌ها

## ساختار پروژه

```
src/
├── components/          # کامپوننت‌های قابل استفاده مجدد
│   ├── ui/             # کامپوننت‌های UI پایه
│   └── layouts/        # Layout های اصلی
├── pages/              # صفحات اپلیکیشن
│   ├── auth/          # صفحات احراز هویت
│   ├── dashboard/     # داشبورد
│   ├── pharmacies/    # مدیریت داروخانه‌ها
│   ├── inspections/   # بازرسی‌ها
│   ├── complaints/    # شکایات
│   └── reports/       # گزارش‌ها
├── services/           # سرویس‌های API
├── store/             # State management (Zustand)
├── hooks/             # Custom hooks
├── utils/             # توابع کمکی
├── types/             # تعریف انواع TypeScript
└── assets/            # فایل‌های استاتیک
```

## نقش‌های کاربری

### مدیر کل (Admin)
- دسترسی کامل به تمام بخش‌ها
- مدیریت کاربران
- مشاهده تمام گزارش‌ها

### بازرس (Inspector)
- انجام بازرسی‌ها
- مشاهده داروخانه‌ها
- مدیریت شکایات

### اپراتور داروخانه (Pharmacy Operator)
- مشاهده اطلاعات داروخانه خود
- پاسخ به بازرسی‌ها
- ثبت شکایت

### شهروند (Citizen)
- ثبت شکایت
- پیگیری شکایت

## PWA Features

### نصب اپلیکیشن
اپلیکیشن قابلیت نصب روی دستگاه‌های موبایل و دسکتاپ را دارد.

### حالت آفلاین
- کش کردن خودکار داده‌ها
- همگام‌سازی پس از اتصال مجدد
- نمایش وضعیت آنلاین/آفلاین

### اعلان‌ها
- Push notifications
- اعلان‌های سیستمی
- یادآوری‌ها

## تنظیمات Tailwind CSS

### پشتیبانی RTL
پروژه به طور کامل از زبان فارسی و جهت RTL پشتیبانی می‌کند:

```css
.ms-4  /* margin-inline-start */
.me-4  /* margin-inline-end */
.ps-4  /* padding-inline-start */
.pe-4  /* padding-inline-end */
```

### فونت فارسی
فونت Vazirmatn به عنوان فونت اصلی استفاده می‌شود.

### تم تیره/روشن
پشتیبانی کامل از حالت تیره و روشن با تشخیص خودکار تنظیمات سیستم.

## API Integration

### Authentication
```typescript
import { useAuthStore } from '@/store/authStore'

const { login, logout, user, isAuthenticated } = useAuthStore()
```

### API Calls
```typescript
import { apiClient } from '@/services/apiClient'

const response = await apiClient.get('/pharmacies')
```

### React Query
```typescript
import { useQuery } from '@tanstack/react-query'

const { data, isLoading, error } = useQuery({
  queryKey: ['pharmacies'],
  queryFn: () => apiClient.get('/pharmacies')
})
```

## State Management

### Auth Store
```typescript
const { user, login, logout, isAuthenticated } = useAuthStore()
```

### Theme Store
```typescript
const { theme, setTheme, toggleTheme } = useThemeStore()
```

## Form Handling

```typescript
import { useForm } from 'react-hook-form'

const { register, handleSubmit, formState: { errors } } = useForm()
```

## Deployment

### Build برای Production

```bash
npm run build
```

### Deploy روی Apache/Nginx

فایل‌های ساخته شده در `../public/app` را روی سرور کپی کنید.

### تنظیمات سرور

برای SPA routing، تنظیمات زیر را اضافه کنید:

**Apache (.htaccess):**
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.html [L]
```

**Nginx:**
```nginx
location / {
  try_files $uri $uri/ /index.html;
}
```

## مشکلات رایج

### خطای CORS
مطمئن شوید که backend به درستی تنظیم شده و CORS headers را ارسال می‌کند.

### مشکل فونت فارسی
اطمینان حاصل کنید که CDN فونت Vazirmatn در دسترس است.

### مشکل PWA
بررسی کنید که Service Worker به درستی ثبت شده باشد.

## مشارکت

1. Fork کنید
2. Branch جدید ایجاد کنید
3. تغییرات را commit کنید
4. Push کنید
5. Pull Request ایجاد کنید

## لایسنس

MIT License