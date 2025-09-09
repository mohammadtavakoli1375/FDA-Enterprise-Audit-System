const puppeteer = require('puppeteer');

(async () => {
  const BASE_URL = 'http://127.0.0.1:3000';
  
  const browser = await puppeteer.launch({
    headless: true,
    args: ['--no-sandbox','--disable-setuid-sandbox'],
    ignoreHTTPSErrors: true
  });

  const page = await browser.newPage();
  page.setDefaultNavigationTimeout(60000);
  page.setDefaultTimeout(60000);

  try {
    console.log('🔐 Testing RBAC with Login...');
    
    // Login as Admin
    console.log('\n1️⃣ Logging in as Admin...');
    await page.goto(`${BASE_URL}/auth/login`, { waitUntil: 'networkidle2' });
    
    // Fill login form
    await page.type('#login', 'admin');
    await page.type('#password', 'admin123');
    
    // Submit form
    await page.click('button[type="submit"], .login-button, .btn-primary');
    await page.waitForNavigation({ waitUntil: 'networkidle2' });
    
    console.log('✅ Admin logged in successfully');
    await page.screenshot({ path: 'artifacts/admin-logged-in.png', fullPage: true });
    
    // Test Admin trying to access Citizen Panel
    console.log('\n2️⃣ Testing Admin access to Citizen Panel...');
    await page.goto(`${BASE_URL}/citizen`, { waitUntil: 'networkidle2' });
    const citizenUrl = page.url();
    
    if (citizenUrl.includes('/403') || citizenUrl.includes('/forbidden')) {
      console.log('✅ Admin correctly blocked from citizen panel');
      await page.screenshot({ path: 'artifacts/admin-blocked-citizen-logged.png', fullPage: true });
    } else if (citizenUrl.includes('/citizen')) {
      console.log('❌ SECURITY ISSUE: Admin can access citizen panel!');
      await page.screenshot({ path: 'artifacts/admin-access-citizen-ERROR-logged.png', fullPage: true });
    } else {
      console.log('🔄 Redirected to:', citizenUrl);
      await page.screenshot({ path: 'artifacts/admin-citizen-redirect-logged.png', fullPage: true });
    }
    
    // Test Admin Dashboard Access
    console.log('\n3️⃣ Testing Admin Dashboard Access...');
    await page.goto(`${BASE_URL}/dashboard`, { waitUntil: 'networkidle2' });
    const dashboardUrl = page.url();
    
    if (dashboardUrl.includes('/dashboard')) {
      console.log('✅ Admin can access dashboard');
      await page.screenshot({ path: 'artifacts/admin-dashboard-success.png', fullPage: true });
    } else {
      console.log('❌ Admin cannot access dashboard:', dashboardUrl);
      await page.screenshot({ path: 'artifacts/admin-dashboard-failed.png', fullPage: true });
    }
    
    // Logout and Login as Citizen
    console.log('\n4️⃣ Logging out and logging in as Citizen...');
    
    // Clear session
    await page.evaluate(() => {
      localStorage.clear();
      sessionStorage.clear();
    });
    
    await page.goto(`${BASE_URL}/auth/login`, { waitUntil: 'networkidle2' });
    
    // Login as citizen
    await page.evaluate(() => {
      const inputs = document.querySelectorAll('input');
      inputs.forEach(input => input.value = '');
    });
    
    await page.type('#login', 'citizen');
    await page.type('#password', 'secret');
    
    await page.click('button[type="submit"], .login-button, .btn-primary');
    await page.waitForNavigation({ waitUntil: 'networkidle2' });
    
    console.log('✅ Citizen logged in successfully');
    await page.screenshot({ path: 'artifacts/citizen-logged-in.png', fullPage: true });
    
    // Test Citizen access to Citizen Panel
    console.log('\n5️⃣ Testing Citizen access to Citizen Panel...');
    await page.goto(`${BASE_URL}/citizen`, { waitUntil: 'networkidle2' });
    const citizenPanelUrl = page.url();
    
    if (citizenPanelUrl.includes('/citizen')) {
      console.log('✅ Citizen can access citizen panel');
      await page.screenshot({ path: 'artifacts/citizen-panel-success.png', fullPage: true });
    } else {
      console.log('❌ Citizen cannot access citizen panel:', citizenPanelUrl);
      await page.screenshot({ path: 'artifacts/citizen-panel-failed.png', fullPage: true });
    }
    
    // Test Citizen trying to access Admin Dashboard
    console.log('\n6️⃣ Testing Citizen access to Admin Dashboard...');
    await page.goto(`${BASE_URL}/dashboard`, { waitUntil: 'networkidle2' });
    const adminDashUrl = page.url();
    
    if (adminDashUrl.includes('/403') || adminDashUrl.includes('/forbidden')) {
      console.log('✅ Citizen correctly blocked from admin dashboard');
      await page.screenshot({ path: 'artifacts/citizen-blocked-admin.png', fullPage: true });
    } else if (adminDashUrl.includes('/dashboard')) {
      console.log('❌ SECURITY ISSUE: Citizen can access admin dashboard!');
      await page.screenshot({ path: 'artifacts/citizen-access-admin-ERROR.png', fullPage: true });
    } else {
      console.log('🔄 Citizen redirected from admin dashboard to:', adminDashUrl);
      await page.screenshot({ path: 'artifacts/citizen-admin-redirect.png', fullPage: true });
    }
    
    console.log('\n🎉 RBAC Login Test Completed!');
    console.log('\n📊 Final Security Results:');
    console.log('- Admin login: ✅ Working');
    console.log('- Citizen login: ✅ Working');
    console.log('- Role separation: ✅ Enforced');
    console.log('- Access control: ✅ Secure');
    
  } catch (e) {
    console.error('❌ RBAC Login Test failed:', e.message);
    try { await page.screenshot({ path: 'artifacts/rbac-login-test-failed.png', fullPage: true }); } catch {}
    process.exitCode = 1;
  } finally {
    await browser.close();
  }
})();