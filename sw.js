/**
 * Service Worker برای Progressive Web App
 * سیستم مدیریت و بازرسی داروخانه‌ها
 * Version 2.0.0 - Enhanced with Offline Support and Push Notifications
 */

const CACHE_NAME = 'fda-system-v2.0.0';
const STATIC_CACHE = 'fda-static-v2';
const DYNAMIC_CACHE = 'fda-dynamic-v2';
const API_CACHE = 'fda-api-v2';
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
    '/api/reports',
    '/api/health.php'
];

// نصب Service Worker
self.addEventListener('install', event => {
    console.log('[SW] Installing Service Worker v2.0.0');
    
    event.waitUntil(
        Promise.all([
            caches.open(STATIC_CACHE).then(cache => {
                console.log('[SW] Caching static assets');
                return cache.addAll(CORE_ASSETS);
            }),
            caches.open(API_CACHE).then(cache => {
                console.log('[SW] Pre-caching API endpoints');
                return Promise.allSettled(
                    CACHEABLE_APIS.map(url => 
                        fetch(url).then(response => {
                            if (response.ok) {
                                return cache.put(url, response.clone());
                            }
                        }).catch(() => console.log(`[SW] Failed to cache ${url}`))
                    )
                );
            })
        ])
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
    console.log('[SW] Activating Service Worker v2.0.0');
    
    event.waitUntil(
        Promise.all([
            // Clean up old caches
            caches.keys().then(cacheNames => {
                return Promise.all(
                    cacheNames.map(cacheName => {
                        if (![
                            STATIC_CACHE,
                            DYNAMIC_CACHE,
                            API_CACHE,
                            CACHE_NAME
                        ].includes(cacheName)) {
                            console.log('[SW] Deleting old cache:', cacheName);
                            return caches.delete(cacheName);
                        }
                    })
                );
            }),
            // Take control of all clients
            self.clients.claim()
        ])
            .then(() => {
                console.log('[SW] Service Worker activated');
            })
    );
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
    console.log('[SW] Message received:', event.data);
    
    const { type, data } = event.data || {};
    
    switch (type) {
        case 'SKIP_WAITING':
            self.skipWaiting();
            break;
            
        case 'GET_VERSION':
            if (event.ports && event.ports[0]) {
                event.ports[0].postMessage({ version: '2.0.0' });
            }
            break;
            
        case 'CACHE_DATA':
            // کش کردن داده‌های خاص
            caches.open(DYNAMIC_CACHE)
                .then(cache => {
                    const response = new Response(JSON.stringify(data.content));
                    return cache.put(data.url, response);
                })
                .then(() => {
                    if (event.ports && event.ports[0]) {
                        event.ports[0].postMessage({ success: true });
                    }
                })
                .catch(error => {
                    if (event.ports && event.ports[0]) {
                        event.ports[0].postMessage({ success: false, error: error.message });
                    }
                });
            break;
            
        case 'CLEAR_CACHE':
            // پاک کردن کش
            Promise.all([
                caches.delete(STATIC_CACHE),
                caches.delete(DYNAMIC_CACHE),
                caches.delete(API_CACHE)
            ])
                .then(() => {
                    if (event.ports && event.ports[0]) {
                        event.ports[0].postMessage({ success: true });
                    }
                })
                .catch(error => {
                    if (event.ports && event.ports[0]) {
                        event.ports[0].postMessage({ success: false, error: error.message });
                    }
                });
            break;
    }
});

// مدیریت همگام‌سازی در پس‌زمینه
self.addEventListener('sync', event => {
    console.log('[SW] Background sync:', event.tag);
    
    if (event.tag === 'sync-inspections') {
        event.waitUntil(syncInspections());
    } else if (event.tag === 'sync-complaints') {
        event.waitUntil(syncComplaints());
    } else if (event.tag === 'background-sync') {
        event.waitUntil(doBackgroundSync());
    }
});

// انجام همگام‌سازی در پس‌زمینه
function doBackgroundSync() {
    console.log('[SW] Performing background sync');
    
    // اینجا می‌توانید داده‌های ذخیره شده در IndexedDB را همگام‌سازی کنید
    return Promise.resolve();
}

// Sync pending inspections
async function syncInspections() {
    try {
        console.log('[SW] Syncing pending inspections');
        
        // Get pending inspections from IndexedDB
        const pendingInspections = await getPendingData('inspections');
        
        for (const inspection of pendingInspections) {
            try {
                const response = await fetch('/api/inspections', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(inspection.data)
                });
                
                if (response.ok) {
                    await removePendingData('inspections', inspection.id);
                    console.log('[SW] Synced inspection:', inspection.id);
                }
            } catch (error) {
                console.log('[SW] Failed to sync inspection:', inspection.id, error);
            }
        }
    } catch (error) {
        console.log('[SW] Sync inspections failed:', error);
    }
}

// Sync pending complaints
async function syncComplaints() {
    try {
        console.log('[SW] Syncing pending complaints');
        
        const pendingComplaints = await getPendingData('complaints');
        
        for (const complaint of pendingComplaints) {
            try {
                const response = await fetch('/api/complaints', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(complaint.data)
                });
                
                if (response.ok) {
                    await removePendingData('complaints', complaint.id);
                    console.log('[SW] Synced complaint:', complaint.id);
                }
            } catch (error) {
                console.log('[SW] Failed to sync complaint:', complaint.id, error);
            }
        }
    } catch (error) {
        console.log('[SW] Sync complaints failed:', error);
    }
}

// Helper functions for IndexedDB operations
async function getPendingData(type) {
    // This would integrate with IndexedDB to get pending data
    // For now, return empty array
    return [];
}

async function removePendingData(type, id) {
    // This would remove synced data from IndexedDB
    console.log(`[SW] Removing pending ${type} data:`, id);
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

console.log('[SW] Service Worker v2.0.0 loaded successfully with enhanced offline and push notification support');

// Performance monitoring
self.addEventListener('fetch', event => {
    const startTime = performance.now();
    
    event.respondWith(
        (async () => {
            const response = await handleFetchEvent(event);
            const endTime = performance.now();
            
            // Log performance metrics
            if (endTime - startTime > 1000) {
                console.log(`[SW] Slow request detected: ${event.request.url} took ${endTime - startTime}ms`);
            }
            
            return response;
        })()
    );
});

// Handle fetch events with enhanced strategy
async function handleFetchEvent(event) {
    const { request } = event;
    const url = new URL(request.url);
    
    // Skip non-HTTP requests
    if (!request.url.startsWith('http')) {
        return fetch(request);
    }
    
    // Handle different request types
    if (request.method === 'GET') {
        if (isApiRequest(url.pathname)) {
            return networkFirstStrategy(request);
        } else if (isStaticAsset(url.pathname)) {
            return cacheFirstStrategy(request);
        } else {
            return staleWhileRevalidateStrategy(request);
        }
    } else {
        return networkOnlyStrategy(request);
    }
}