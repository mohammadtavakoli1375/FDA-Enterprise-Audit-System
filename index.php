<?php
/**
 * فایل اصلی سیستم مدیریت و بازرسی داروخانه‌ها
 * Progressive Web App برای نظارت بر داروخانه‌ها
 */

require_once 'backend/config.php';

// تنظیم هدرهای امنیتی
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// دریافت مسیر درخواست
$request = $_SERVER['REQUEST_URI'];
$path = parse_url($request, PHP_URL_PATH);
$path = trim($path, '/');

// مسیریابی
if (empty($path) || $path === 'index.php') {
    // صفحه اصلی - نمایش اطلاعات API
    showApiInfo();
} elseif (strpos($path, 'api/') === 0) {
    // درخواست‌های API
    handleApiRequest($path);
} elseif ($path === 'manifest.json') {
    // PWA Manifest
    servePWAManifest();
} elseif ($path === 'sw.js') {
    // Service Worker
    serveServiceWorker();
} elseif (strpos($path, 'assets/') === 0) {
    // فایل‌های استاتیک
    serveStaticFile($path);
} elseif (strpos($path, 'public/') === 0) {
    // فایل‌های عمومی
    serveStaticFile($path);
} elseif ($path === 'offline.html') {
    // صفحه آفلاین
    serveOfflinePage();
} elseif ($path === 'tutorial.html' || $path === 'tutorial') {
    // صفحه آموزش
    serveTutorialPage();
} elseif ($path === 'dashboard.html' || $path === 'dashboard') {
    // داشبورد مدیریت
    serveDashboardPage();
} elseif (preg_match('/^(backend|database|logs)\//i', $path) || 
          (preg_match('/\.(json|log|txt|md|env|php)$/i', $path) && $path !== 'index.php')) {
    // محافظت از فایل‌های حساس
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'دسترسی مجاز نیست',
        'error_code' => 'ACCESS_FORBIDDEN'
    ]);
} else {
    // صفحه یافت نشد
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'صفحه مورد نظر یافت نشد',
        'error_code' => 'NOT_FOUND'
    ]);
}

/**
 * نمایش اطلاعات API
 */
function showApiInfo() {
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="fa" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>سیستم مدیریت و بازرسی داروخانه‌ها</title>
        <link rel="manifest" href="/manifest.json">
        <meta name="theme-color" content="#2563eb">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8fafc; color: #334155; line-height: 1.6; }
            .container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
            .header { text-align: center; margin-bottom: 3rem; }
            .header h1 { color: #1e40af; font-size: 2.5rem; margin-bottom: 1rem; }
            .header p { font-size: 1.2rem; color: #64748b; }
            .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-bottom: 3rem; }
            .card { background: white; border-radius: 12px; padding: 2rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #e2e8f0; }
            .card h3 { color: #1e40af; margin-bottom: 1rem; font-size: 1.5rem; }
            .card ul { list-style: none; }
            .card li { padding: 0.5rem 0; border-bottom: 1px solid #f1f5f9; }
            .card li:last-child { border-bottom: none; }
            .endpoint { font-family: 'Courier New', monospace; background: #f1f5f9; padding: 0.25rem 0.5rem; border-radius: 4px; color: #0f172a; }
            .method { display: inline-block; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: bold; margin-left: 0.5rem; }
            .method.get { background: #dcfce7; color: #166534; }
            .method.post { background: #dbeafe; color: #1d4ed8; }
            .method.put { background: #fef3c7; color: #92400e; }
            .method.delete { background: #fecaca; color: #dc2626; }
            .status { text-align: center; padding: 2rem; background: white; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
            .status-badge { display: inline-block; padding: 0.5rem 1rem; background: #dcfce7; color: #166534; border-radius: 20px; font-weight: bold; }
            .footer { text-align: center; margin-top: 3rem; padding-top: 2rem; border-top: 1px solid #e2e8f0; color: #64748b; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🏥 سیستم مدیریت و بازرسی داروخانه‌ها</h1>
                <p>Progressive Web App برای نظارت بر داروخانه‌ها</p>
                <div style="margin-top: 2rem; display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <a href="/tutorial" style="display: inline-block; padding: 1rem 2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 25px; font-weight: bold; transition: transform 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);">📚 آموزش استفاده از سیستم</a>
                    <button onclick="showLoginForm()" style="display: inline-block; padding: 1rem 2rem; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none; border-radius: 25px; font-weight: bold; cursor: pointer; transition: transform 0.3s ease; box-shadow: 0 4px 15px rgba(79, 172, 254, 0.4);">🔐 ورود به سیستم</button>
                    <a href="#api-docs" onclick="scrollToAPIDocs()" style="display: inline-block; padding: 1rem 2rem; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; text-decoration: none; border-radius: 25px; font-weight: bold; transition: transform 0.3s ease; box-shadow: 0 4px 15px rgba(250, 112, 154, 0.4);">📖 مستندات API</a>
                    <button onclick="installPWA()" style="display: inline-block; padding: 1rem 2rem; background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); color: #333; border: none; border-radius: 25px; font-weight: bold; cursor: pointer; transition: transform 0.3s ease; box-shadow: 0 4px 15px rgba(168, 237, 234, 0.4);">📱 نصب اپلیکیشن</button>
                </div>
            </div>
            
            <div class="status">
                <div class="status-badge">✅ سیستم آماده و فعال</div>
                <p style="margin-top: 1rem;">API Version: <?php echo API_VERSION; ?> | PHP Version: <?php echo PHP_VERSION; ?></p>
            </div>
            
            <div id="api-docs" class="grid">
                <div class="card">
                    <h3>🔐 احراز هویت</h3>
                    <ul>
                        <li><span class="endpoint">POST /api/auth/login</span> <span class="method post">POST</span> - ورود کاربر</li>
                        <li><span class="endpoint">POST /api/auth/register</span> <span class="method post">POST</span> - ثبت نام کاربر</li>
                        <li><span class="endpoint">POST /api/auth/refresh</span> <span class="method post">POST</span> - تجدید توکن</li>
                        <li><span class="endpoint">POST /api/auth/logout</span> <span class="method post">POST</span> - خروج کاربر</li>
                    </ul>
                </div>
                
                <div class="card">
                    <h3>🏪 مدیریت داروخانه‌ها</h3>
                    <ul>
                        <li><span class="endpoint">GET /api/pharmacies</span> <span class="method get">GET</span> - لیست داروخانه‌ها</li>
                        <li><span class="endpoint">GET /api/pharmacies/{id}</span> <span class="method get">GET</span> - جزئیات داروخانه</li>
                        <li><span class="endpoint">POST /api/pharmacies</span> <span class="method post">POST</span> - ایجاد داروخانه</li>
                        <li><span class="endpoint">PUT /api/pharmacies/{id}</span> <span class="method put">PUT</span> - ویرایش داروخانه</li>
                        <li><span class="endpoint">GET /api/pharmacies/nearby</span> <span class="method get">GET</span> - داروخانه‌های نزدیک</li>
                    </ul>
                </div>
                
                <div class="card">
                    <h3>🔍 بازرسی و پایش</h3>
                    <ul>
                        <li><span class="endpoint">GET /api/inspections</span> <span class="method get">GET</span> - لیست بازرسی‌ها</li>
                        <li><span class="endpoint">GET /api/inspections/{id}</span> <span class="method get">GET</span> - جزئیات بازرسی</li>
                        <li><span class="endpoint">POST /api/inspections</span> <span class="method post">POST</span> - ایجاد بازرسی</li>
                        <li><span class="endpoint">PUT /api/inspections/{id}</span> <span class="method put">PUT</span> - به‌روزرسانی بازرسی</li>
                        <li><span class="endpoint">POST /api/inspections/{id}/start</span> <span class="method post">POST</span> - شروع بازرسی</li>
                        <li><span class="endpoint">POST /api/inspections/{id}/complete</span> <span class="method post">POST</span> - تکمیل بازرسی</li>
                    </ul>
                </div>
                
                <div class="card">
                    <h3>📝 شکایات مردمی</h3>
                    <ul>
                        <li><span class="endpoint">GET /api/complaints</span> <span class="method get">GET</span> - لیست شکایات</li>
                        <li><span class="endpoint">GET /api/complaints/{id}</span> <span class="method get">GET</span> - جزئیات شکایت</li>
                        <li><span class="endpoint">POST /api/complaints</span> <span class="method post">POST</span> - ثبت شکایت</li>
                        <li><span class="endpoint">GET /api/complaints/track/{code}</span> <span class="method get">GET</span> - پیگیری شکایت</li>
                        <li><span class="endpoint">PUT /api/complaints/{id}/status</span> <span class="method put">PUT</span> - تغییر وضعیت</li>
                    </ul>
                </div>
                
                <div class="card">
                    <h3>📊 آمار و گزارش‌ها</h3>
                    <ul>
                        <li><span class="endpoint">GET /api/reports/dashboard</span> <span class="method get">GET</span> - داشبورد مدیریتی</li>
                        <li><span class="endpoint">GET /api/reports/pharmacies</span> <span class="method get">GET</span> - آمار داروخانه‌ها</li>
                        <li><span class="endpoint">GET /api/reports/inspections</span> <span class="method get">GET</span> - آمار بازرسی‌ها</li>
                        <li><span class="endpoint">GET /api/reports/complaints</span> <span class="method get">GET</span> - آمار شکایات</li>
                    </ul>
                </div>
                
                <div class="card">
                    <h3>👥 مدیریت کاربران</h3>
                    <ul>
                        <li><span class="endpoint">GET /api/users</span> <span class="method get">GET</span> - لیست کاربران</li>
                        <li><span class="endpoint">GET /api/users/{id}</span> <span class="method get">GET</span> - جزئیات کاربر</li>
                        <li><span class="endpoint">PUT /api/users/{id}</span> <span class="method put">PUT</span> - ویرایش کاربر</li>
                        <li><span class="endpoint">DELETE /api/users/{id}</span> <span class="method delete">DELETE</span> - حذف کاربر</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer">
                <p>© 2024 سیستم مدیریت و بازرسی داروخانه‌ها | توسعه یافته با Trae AI</p>
                <p style="margin-top: 0.5rem;">برای دسترسی به مستندات کامل API، از ابزارهای مناسب استفاده کنید.</p>
            </div>
        </div>
        
        <script>
            // ثبت Service Worker برای PWA
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw.js')
                    .then(registration => console.log('SW registered:', registration))
                    .catch(error => console.log('SW registration failed:', error));
            }
            
            // متغیر برای ذخیره prompt نصب PWA
            let deferredPrompt;
            
            // گوش دادن به رویداد نصب PWA
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                deferredPrompt = e;
            });
            
            // نمایش فرم ورود
            function showLoginForm() {
                const loginHTML = `
                    <div id="loginModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); display: flex; align-items: center; justify-content: center; z-index: 1000;">
                        <div style="background: white; padding: 2rem; border-radius: 15px; max-width: 400px; width: 90%; box-shadow: 0 20px 40px rgba(0,0,0,0.3);">
                            <h2 style="text-align: center; margin-bottom: 1.5rem; color: #333;">🔐 ورود به سیستم</h2>
                            <form id="loginForm">
                                <div style="margin-bottom: 1rem;">
                                    <label style="display: block; margin-bottom: 0.5rem; font-weight: bold;">نام کاربری:</label>
                                    <input type="text" id="username" value="admin" style="width: 100%; padding: 0.8rem; border: 2px solid #ddd; border-radius: 8px; font-size: 1rem;">
                                </div>
                                <div style="margin-bottom: 1.5rem;">
                                    <label style="display: block; margin-bottom: 0.5rem; font-weight: bold;">رمز عبور:</label>
                                    <input type="password" id="password" value="password" style="width: 100%; padding: 0.8rem; border: 2px solid #ddd; border-radius: 8px; font-size: 1rem;">
                                </div>
                                <div style="display: flex; gap: 1rem;">
                                    <button type="submit" style="flex: 1; padding: 0.8rem; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">ورود</button>
                                    <button type="button" onclick="closeLoginForm()" style="flex: 1; padding: 0.8rem; background: #f56565; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">انصراف</button>
                                </div>
                            </form>
                            <div id="loginMessage" style="margin-top: 1rem; text-align: center;"></div>
                        </div>
                    </div>
                `;
                document.body.insertAdjacentHTML('beforeend', loginHTML);
                
                // اضافه کردن event listener برای فرم
                document.getElementById('loginForm').addEventListener('submit', handleLogin);
            }
            
            // بستن فرم ورود
            function closeLoginForm() {
                const modal = document.getElementById('loginModal');
                if (modal) {
                    modal.remove();
                }
            }
            
            // مدیریت ورود
            async function handleLogin(e) {
                e.preventDefault();
                const username = document.getElementById('username').value;
                const password = document.getElementById('password').value;
                const messageDiv = document.getElementById('loginMessage');
                
                try {
                    const response = await fetch('/api/auth/login', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ username, password })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        messageDiv.innerHTML = '<p style="color: green;">✅ ورود موفقیت‌آمیز! در حال انتقال...</p>';
                        localStorage.setItem('token', result.token);
                        localStorage.setItem('user', JSON.stringify(result.user));
                        
                        setTimeout(() => {
                            // انتقال به داشبورد
                            window.location.href = '/dashboard';
                        }, 1500);
                    } else {
                        messageDiv.innerHTML = '<p style="color: red;">❌ ' + (result.message || 'خطا در ورود') + '</p>';
                    }
                } catch (error) {
                    messageDiv.innerHTML = '<p style="color: red;">❌ خطا در اتصال به سرور</p>';
                }
            }
            
            // اسکرول به مستندات API
            function scrollToAPIDocs() {
                const apiSection = document.querySelector('.grid');
                if (apiSection) {
                    apiSection.scrollIntoView({ behavior: 'smooth' });
                }
            }
            
            // نصب PWA
            function installPWA() {
                if (deferredPrompt) {
                    deferredPrompt.prompt();
                    deferredPrompt.userChoice.then((choiceResult) => {
                        if (choiceResult.outcome === 'accepted') {
                            console.log('User accepted the PWA install prompt');
                            alert('🎉 اپلیکیشن با موفقیت نصب شد!');
                        } else {
                            console.log('User dismissed the PWA install prompt');
                        }
                        deferredPrompt = null;
                    });
                } else {
                    // راهنمای نصب دستی
                    const instructions = `
                        برای نصب اپلیکیشن:
                        
                        🖥️ دسکتاپ (Chrome):
                        • روی آیکون نصب در نوار آدرس کلیک کنید
                        
                        📱 موبایل:
                        • منو مرورگر → "افزودن به صفحه اصلی"
                        
                        🍎 Safari (iOS):
                        • Share → "Add to Home Screen"
                    `;
                    alert(instructions);
                }
            }
            
            // اضافه کردن hover effects
            document.addEventListener('DOMContentLoaded', function() {
                const buttons = document.querySelectorAll('button, a[href]');
                buttons.forEach(button => {
                    button.addEventListener('mouseenter', function() {
                        this.style.transform = 'translateY(-2px) scale(1.02)';
                    });
                    button.addEventListener('mouseleave', function() {
                        this.style.transform = 'translateY(0) scale(1)';
                    });
                });
            });
        </script>
    </body>
    </html>
    <?php
}

/**
 * مدیریت درخواست‌های API
 */
function handleApiRequest($path) {
    // حذف پیشوند api/
    $apiPath = substr($path, 4);
    $segments = explode('/', $apiPath);
    
    if (empty($segments[0])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'مسیر API نامعتبر',
            'error_code' => 'INVALID_API_PATH'
        ]);
        return;
    }
    
    $module = $segments[0];
    $action = $segments[1] ?? 'index';
    
    // مسیریابی به فایل‌های API
    $apiFile = "api/{$module}/{$action}.php";
    
    if (file_exists($apiFile)) {
        include $apiFile;
    } else {
        // بررسی فایل index.php در پوشه ماژول
        $indexFile = "api/{$module}/index.php";
        if (file_exists($indexFile)) {
            include $indexFile;
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'API endpoint یافت نشد',
                'error_code' => 'ENDPOINT_NOT_FOUND',
                'requested_path' => $path
            ]);
        }
    }
}

/**
 * ارائه PWA Manifest
 */
function servePWAManifest() {
    header('Content-Type: application/manifest+json; charset=utf-8');
    
    $manifest = [
        'name' => 'سیستم مدیریت و بازرسی داروخانه‌ها',
        'short_name' => 'FDA System',
        'description' => 'Progressive Web App برای نظارت بر داروخانه‌ها',
        'start_url' => '/',
        'display' => 'standalone',
        'background_color' => '#ffffff',
        'theme_color' => '#2563eb',
        'orientation' => 'portrait',
        'scope' => '/',
        'lang' => 'fa',
        'dir' => 'rtl',
        'icons' => [
            [
                'src' => '/public/icons/icon-192x192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any maskable'
            ],
            [
                'src' => '/public/icons/icon-512x512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any maskable'
            ]
        ],
        'categories' => ['health', 'medical', 'government'],
        'screenshots' => [
            [
                'src' => '/public/icons/screenshot-wide.png',
                'sizes' => '1280x720',
                'type' => 'image/png',
                'form_factor' => 'wide'
            ],
            [
                'src' => '/public/icons/screenshot-narrow.png',
                'sizes' => '720x1280',
                'type' => 'image/png',
                'form_factor' => 'narrow'
            ]
        ]
    ];
    
    echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

/**
 * ارائه Service Worker
 */
function serveServiceWorker() {
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    
    if (file_exists('sw.js')) {
        echo file_get_contents('sw.js');
    } else {
        http_response_code(404);
        echo '// Service Worker not found';
    }
}

function serveStaticFile($path) {
    $filePath = __DIR__ . '/' . $path;
    
    if (!file_exists($filePath) || !is_file($filePath)) {
        http_response_code(404);
        echo 'File not found';
        return;
    }
    
    // تعیین نوع محتوا
    $extension = pathinfo($filePath, PATHINFO_EXTENSION);
    $mimeTypes = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject'
    ];
    
    $contentType = $mimeTypes[$extension] ?? 'application/octet-stream';
    header('Content-Type: ' . $contentType);
    
    // تنظیم کش برای فایل‌های استاتیک
    header('Cache-Control: public, max-age=31536000'); // یک سال
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
    
    readfile($filePath);
}

function serveOfflinePage() {
    header('Content-Type: text/html; charset=utf-8');
    
    if (file_exists('offline.html')) {
        echo file_get_contents('offline.html');
    } else {
        echo '<!DOCTYPE html><html><head><title>آفلاین</title></head><body><h1>اتصال اینترنت قطع است</h1></body></html>';
    }
}

function serveTutorialPage() {
    header('Content-Type: text/html; charset=utf-8');
    
    if (file_exists('tutorial.html')) {
        echo file_get_contents('tutorial.html');
    } else {
        echo '<!DOCTYPE html><html><head><title>آموزش</title></head><body><h1>صفحه آموزش یافت نشد</h1></body></html>';
    }
}

function serveDashboardPage() {
    header('Content-Type: text/html; charset=utf-8');
    
    if (file_exists('dashboard.html')) {
        echo file_get_contents('dashboard.html');
    } else {
        echo '<!DOCTYPE html><html><head><title>داشبورد</title></head><body><h1>صفحه داشبورد یافت نشد</h1></body></html>';
    }
}

?>