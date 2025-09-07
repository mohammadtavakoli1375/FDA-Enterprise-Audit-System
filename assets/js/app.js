/**
 * سیستم مدیریت و بازرسی داروخانه‌ها
 * فایل JavaScript اصلی
 */

// تنظیمات اولیه
const FDA_SYSTEM = {
    version: '1.0.0',
    apiBaseUrl: '/api',
    debug: true
};

// Service Worker Registration
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js')
            .then(registration => {
                console.log('✅ Service Worker registered successfully:', registration.scope);
            })
            .catch(error => {
                console.log('❌ Service Worker registration failed:', error);
            });
    });
}

// PWA Install Prompt
let deferredPrompt;

window.addEventListener('beforeinstallprompt', (e) => {
    console.log('💾 PWA install prompt triggered');
    e.preventDefault();
    deferredPrompt = e;
    
    // نمایش دکمه نصب
    showInstallButton();
});

window.addEventListener('appinstalled', (evt) => {
    console.log('🎉 PWA was installed successfully');
    deferredPrompt = null;
    hideInstallButton();
});

// نمایش دکمه نصب PWA
function showInstallButton() {
    const installButton = document.getElementById('install-button');
    if (installButton) {
        installButton.style.display = 'block';
        installButton.addEventListener('click', installPWA);
    }
}

// مخفی کردن دکمه نصب
function hideInstallButton() {
    const installButton = document.getElementById('install-button');
    if (installButton) {
        installButton.style.display = 'none';
    }
}

// نصب PWA
function installPWA() {
    if (deferredPrompt) {
        deferredPrompt.prompt();
        
        deferredPrompt.userChoice.then((choiceResult) => {
            if (choiceResult.outcome === 'accepted') {
                console.log('✅ User accepted the PWA install prompt');
            } else {
                console.log('❌ User dismissed the PWA install prompt');
            }
            deferredPrompt = null;
        });
    }
}

// مدیریت وضعیت آنلاین/آفلاین
function updateOnlineStatus() {
    const statusElement = document.getElementById('connection-status');
    if (statusElement) {
        if (navigator.onLine) {
            statusElement.textContent = '🟢 آنلاین';
            statusElement.className = 'status online';
        } else {
            statusElement.textContent = '🔴 آفلاین';
            statusElement.className = 'status offline';
        }
    }
}

// گوش دادن به تغییرات وضعیت اتصال
window.addEventListener('online', updateOnlineStatus);
window.addEventListener('offline', updateOnlineStatus);

// بررسی وضعیت اولیه
document.addEventListener('DOMContentLoaded', () => {
    updateOnlineStatus();
    
    // بررسی پشتیبانی از Notification
    if ('Notification' in window) {
        console.log('✅ Notifications are supported');
        
        if (Notification.permission === 'default') {
            // درخواست مجوز اعلان‌ها
            Notification.requestPermission().then(permission => {
                console.log('📱 Notification permission:', permission);
            });
        }
    }
    
    // تنظیم تم
    initializeTheme();
    
    // راه‌اندازی API client
    initializeAPI();
});

// مدیریت تم
function initializeTheme() {
    const savedTheme = localStorage.getItem('theme');
    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    const theme = savedTheme || systemTheme;
    
    document.documentElement.setAttribute('data-theme', theme);
    
    // گوش دادن به تغییرات تم سیستم
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
        if (!localStorage.getItem('theme')) {
            document.documentElement.setAttribute('data-theme', e.matches ? 'dark' : 'light');
        }
    });
}

// تغییر تم
function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    
    console.log('🎨 Theme changed to:', newTheme);
}

// راه‌اندازی API client
function initializeAPI() {
    // تنظیم interceptor برای درخواست‌ها
    window.apiRequest = async function(endpoint, options = {}) {
        const url = FDA_SYSTEM.apiBaseUrl + endpoint;
        
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        };
        
        const finalOptions = { ...defaultOptions, ...options };
        
        try {
            const response = await fetch(url, finalOptions);
            const data = await response.json();
            
            if (FDA_SYSTEM.debug) {
                console.log(`🌐 API Request: ${finalOptions.method || 'GET'} ${url}`, data);
            }
            
            return data;
        } catch (error) {
            console.error('❌ API Error:', error);
            throw error;
        }
    };
}

// نمایش اعلان
function showNotification(title, options = {}) {
    if ('Notification' in window && Notification.permission === 'granted') {
        const notification = new Notification(title, {
            icon: '/public/icons/icon-192x192.png',
            badge: '/public/icons/icon-72x72.png',
            ...options
        });
        
        notification.onclick = function() {
            window.focus();
            notification.close();
        };
        
        return notification;
    }
}

// مدیریت خطاهای عمومی
window.addEventListener('error', (event) => {
    console.error('❌ Global Error:', event.error);
    
    if (FDA_SYSTEM.debug) {
        showNotification('خطا در سیستم', {
            body: 'خطایی در سیستم رخ داده است. لطفاً کنسول را بررسی کنید.',
            tag: 'error'
        });
    }
});

// مدیریت Promise های رد شده
window.addEventListener('unhandledrejection', (event) => {
    console.error('❌ Unhandled Promise Rejection:', event.reason);
    
    if (FDA_SYSTEM.debug) {
        showNotification('خطا در درخواست', {
            body: 'درخواستی با خطا مواجه شد.',
            tag: 'promise-error'
        });
    }
});

// تابع کمکی برای فرمت کردن تاریخ فارسی
function formatPersianDate(date) {
    return new Intl.DateTimeFormat('fa-IR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    }).format(new Date(date));
}

// تابع کمکی برای نمایش loading
function showLoading(element) {
    if (element) {
        element.innerHTML = '<div class="loading"></div> در حال بارگذاری...';
    }
}

// تابع کمکی برای مخفی کردن loading
function hideLoading(element, content = '') {
    if (element) {
        element.innerHTML = content;
    }
}

// صادر کردن توابع عمومی
window.FDA_SYSTEM = FDA_SYSTEM;
window.toggleTheme = toggleTheme;
window.showNotification = showNotification;
window.formatPersianDate = formatPersianDate;
window.showLoading = showLoading;
window.hideLoading = hideLoading;

console.log('🚀 FDA System initialized successfully!');
console.log('📱 Version:', FDA_SYSTEM.version);
console.log('🌐 API Base URL:', FDA_SYSTEM.apiBaseUrl);
console.log('🔧 Debug Mode:', FDA_SYSTEM.debug ? 'Enabled' : 'Disabled');