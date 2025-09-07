/**
 * Service Worker برای Progressive Web App
 * سیستم مدیریت و بازرسی داروخانه‌ها
 */

const CACHE_NAME = 'fda-system-v1.0.0';
const OFFLINE_URL = '/offline.html';

// فایل‌های اصلی برای کش کردن
const CORE_ASSETS = [
    '/',
    '/index.php',
    '/manifest.json',
    '/offline.html',
    '/assets/css/app.css',
    '/assets/js/app.js',
    '/public/icons/icon-192x192.png',
    '/public/icons/icon-512x512.png'
];

// API endpoints که باید کش شوند
const CACHEABLE_APIS = [
    '/api/pharmacies',
    '/api/inspections',
    '/api/complaints',
    '/api/reports'
];

// نصب Service Worker
self.addEventListener('install', event => {
    console.log('[SW] Installing Service Worker');
    
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => {
                console.log('[SW] Caching core assets');
                return cache.addAll(CORE_ASSETS);
            })
            .then(() => {
                console.log('[SW] Core assets cached successfully');
                return self.skipWaiting();
            })
            .catch(error => {
                console.error('[SW] Failed to cache core assets:', error);
            })
    );
});

// فعال‌سازی Service Worker
self.addEventListener('activate', event => {
    console.log('[SW] Activating Service Worker');
    
    event.waitUntil(
        caches.keys()
            .then(cacheNames => {
                return Promise.all(
                    cacheNames.map(cacheName => {
                        if (cacheName !== CACHE_NAME) {
                            console.log('[SW] Deleting old cache:', cacheName);
                            return caches.delete(cacheName);
                        }
                    })
                );
            })
            .then(() => {
                console.log('[SW] Service Worker activated');
                return self.clients.claim();
            })
    );
});

// رهگیری درخواست‌ها
self.addEventListener('fetch', event => {
    const { request } = event;
    const url = new URL(request.url);
    
    // نادیده گرفتن درخواست‌های غیر HTTP
    if (!request.url.startsWith('http')) {
        return;
    }
    
    // استراتژی‌های مختلف برای انواع مختلف درخواست‌ها
    if (request.method === 'GET') {
        if (isApiRequest(url.pathname)) {
            // استراتژی Network First برای API
            event.respondWith(networkFirstStrategy(request));
        } else if (isStaticAsset(url.pathname)) {
            // استراتژی Cache First برای فایل‌های استاتیک
            event.respondWith(cacheFirstStrategy(request));
        } else {
            // استراتژی Stale While Revalidate برای صفحات HTML
            event.respondWith(staleWhileRevalidateStrategy(request));
        }
    } else {
        // درخواست‌های POST, PUT, DELETE - فقط از شبکه
        event.respondWith(networkOnlyStrategy(request));
    }
});

// بررسی اینکه آیا درخواست مربوط به API است
function isApiRequest(pathname) {
    return pathname.startsWith('/api/');
}

// بررسی اینکه آیا درخواست مربوط به فایل استاتیک است
function isStaticAsset(pathname) {
    const staticExtensions = ['.css', '.js', '.png', '.jpg', '.jpeg', '.gif', '.svg', '.ico', '.woff', '.woff2'];
    return staticExtensions.some(ext => pathname.endsWith(ext));
}

// استراتژی Network First - ابتدا از شبکه، در صورت عدم دسترسی از کش
function networkFirstStrategy(request) {
    return fetch(request)
        .then(response => {
            // اگر پاسخ موفق بود، آن را کش کن
            if (response.status === 200) {
                const responseClone = response.clone();
                caches.open(CACHE_NAME)
                    .then(cache => {
                        cache.put(request, responseClone);
                    });
            }
            return response;
        })
        .catch(() => {
            // در صورت عدم دسترسی به شبکه، از کش استفاده کن
            return caches.match(request)
                .then(cachedResponse => {
                    if (cachedResponse) {
                        return cachedResponse;
                    }
                    // اگر در کش نبود، پاسخ آفلاین برگردان
                    return createOfflineResponse(request);
                });
        });
}

// استراتژی Cache First - ابتدا از کش، در صورت عدم وجود از شبکه
function cacheFirstStrategy(request) {
    return caches.match(request)
        .then(cachedResponse => {
            if (cachedResponse) {
                return cachedResponse;
            }
            
            // اگر در کش نبود، از شبکه دریافت کن
            return fetch(request)
                .then(response => {
                    if (response.status === 200) {
                        const responseClone = response.clone();
                        caches.open(CACHE_NAME)
                            .then(cache => {
                                cache.put(request, responseClone);
                            });
                    }
                    return response;
                })
                .catch(() => {
                    return createOfflineResponse(request);
                });
        });
}

// استراتژی Stale While Revalidate - از کش استفاده کن و همزمان به‌روزرسانی کن
function staleWhileRevalidateStrategy(request) {
    return caches.match(request)
        .then(cachedResponse => {
            const fetchPromise = fetch(request)
                .then(response => {
                    if (response.status === 200) {
                        const responseClone = response.clone();
                        caches.open(CACHE_NAME)
                            .then(cache => {
                                cache.put(request, responseClone);
                            });
                    }
                    return response;
                })
                .catch(() => {
                    return cachedResponse || createOfflineResponse(request);
                });
            
            return cachedResponse || fetchPromise;
        });
}

// استراتژی Network Only - فقط از شبکه
function networkOnlyStrategy(request) {
    return fetch(request)
        .catch(() => {
            return createOfflineResponse(request);
        });
}

// ایجاد پاسخ آفلاین
function createOfflineResponse(request) {
    const url = new URL(request.url);
    
    if (isApiRequest(url.pathname)) {
        // پاسخ JSON برای درخواست‌های API
        return new Response(
            JSON.stringify({
                success: false,
                message: 'در حالت آفلاین هستید. لطفاً اتصال اینترنت خود را بررسی کنید.',
                error_code: 'OFFLINE_MODE',
                offline: true
            }),
            {
                status: 503,
                statusText: 'Service Unavailable',
                headers: {
                    'Content-Type': 'application/json; charset=utf-8'
                }
            }
        );
    } else {
        // صفحه HTML آفلاین
        return caches.match(OFFLINE_URL)
            .then(cachedResponse => {
                if (cachedResponse) {
                    return cachedResponse;
                }
                
                // اگر صفحه آفلاین در کش نبود، یک صفحه ساده ایجاد کن
                return new Response(
                    createOfflineHTML(),
                    {
                        status: 503,
                        statusText: 'Service Unavailable',
                        headers: {
                            'Content-Type': 'text/html; charset=utf-8'
                        }
                    }
                );
            });
    }
}

// ایجاد HTML آفلاین
function createOfflineHTML() {
    return `
    <!DOCTYPE html>
    <html lang="fa" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>حالت آفلاین - سیستم مدیریت داروخانه‌ها</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8fafc; color: #334155; line-height: 1.6; height: 100vh; display: flex; align-items: center; justify-content: center; }
            .container { text-align: center; padding: 2rem; max-width: 500px; }
            .icon { font-size: 4rem; margin-bottom: 1rem; }
            h1 { color: #1e40af; margin-bottom: 1rem; }
            p { color: #64748b; margin-bottom: 2rem; }
            .btn { display: inline-block; padding: 0.75rem 1.5rem; background: #2563eb; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; }
            .btn:hover { background: #1d4ed8; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="icon">📱</div>
            <h1>شما در حالت آفلاین هستید</h1>
            <p>اتصال اینترنت شما قطع شده است. لطفاً اتصال خود را بررسی کرده و دوباره تلاش کنید.</p>
            <a href="javascript:window.location.reload()" class="btn">تلاش مجدد</a>
        </div>
    </body>
    </html>
    `;
}

// مدیریت پیام‌ها از اپلیکیشن اصلی
self.addEventListener('message', event => {
    const { type, data } = event.data;
    
    switch (type) {
        case 'SKIP_WAITING':
            self.skipWaiting();
            break;
            
        case 'CACHE_DATA':
            // کش کردن داده‌های خاص
            caches.open(CACHE_NAME)
                .then(cache => {
                    const response = new Response(JSON.stringify(data.content));
                    return cache.put(data.url, response);
                })
                .then(() => {
                    event.ports[0].postMessage({ success: true });
                })
                .catch(error => {
                    event.ports[0].postMessage({ success: false, error: error.message });
                });
            break;
            
        case 'CLEAR_CACHE':
            // پاک کردن کش
            caches.delete(CACHE_NAME)
                .then(() => {
                    event.ports[0].postMessage({ success: true });
                })
                .catch(error => {
                    event.ports[0].postMessage({ success: false, error: error.message });
                });
            break;
    }
});

// مدیریت همگام‌سازی در پس‌زمینه
self.addEventListener('sync', event => {
    if (event.tag === 'background-sync') {
        event.waitUntil(doBackgroundSync());
    }
});

// انجام همگام‌سازی در پس‌زمینه
function doBackgroundSync() {
    console.log('[SW] Performing background sync');
    
    // اینجا می‌توانید داده‌های ذخیره شده در IndexedDB را همگام‌سازی کنید
    return Promise.resolve();
}

// مدیریت اعلان‌ها
self.addEventListener('push', event => {
    if (!event.data) {
        return;
    }
    
    const data = event.data.json();
    const options = {
        body: data.body,
        icon: '/public/icons/icon-192x192.png',
        badge: '/public/icons/icon-192x192.png',
        vibrate: [200, 100, 200],
        data: data.data || {},
        actions: [
            {
                action: 'view',
                title: 'مشاهده',
                icon: '/public/icons/view.png'
            },
            {
                action: 'dismiss',
                title: 'نادیده گیری',
                icon: '/public/icons/dismiss.png'
            }
        ]
    };
    
    event.waitUntil(
        self.registration.showNotification(data.title, options)
    );
});

// مدیریت کلیک روی اعلان
self.addEventListener('notificationclick', event => {
    event.notification.close();
    
    if (event.action === 'view') {
        // باز کردن صفحه مربوطه
        const urlToOpen = event.notification.data.url || '/';
        
        event.waitUntil(
            clients.matchAll({ type: 'window', includeUncontrolled: true })
                .then(clientList => {
                    // اگر پنجره‌ای باز است، آن را فوکوس کن
                    for (const client of clientList) {
                        if (client.url === urlToOpen && 'focus' in client) {
                            return client.focus();
                        }
                    }
                    
                    // در غیر این صورت پنجره جدید باز کن
                    if (clients.openWindow) {
                        return clients.openWindow(urlToOpen);
                    }
                })
        );
    }
});

console.log('[SW] Service Worker loaded successfully');