const puppeteer = require('puppeteer');

(async () => {
  const BASE_URL = process.env.BASE_URL || 'http://127.0.0.1:3000';
  const LOGIN_PATH = process.env.LOGIN_PATH || '/auth/login';
  const url = `${BASE_URL}${LOGIN_PATH}`;

  const browser = await puppeteer.launch({
    headless: true,
    args: ['--no-sandbox','--disable-setuid-sandbox'],
    ignoreHTTPSErrors: true
  });

  const page = await browser.newPage();
  page.setDefaultNavigationTimeout(60000);
  page.setDefaultTimeout(60000);

  try {
    const resp = await page.goto(url, { waitUntil: 'networkidle2' });
    console.log('NAV_STATUS', resp && resp.status());
    await page.screenshot({ path: 'artifacts/login-page.png', fullPage: true });
    console.log('✅ Navigation OK ->', url);
  } catch (e) {
    console.error('❌ Navigation failed:', e.message);
    try { await page.screenshot({ path: 'artifacts/login-failed.png', fullPage: true }); } catch {}
    process.exitCode = 1;
  } finally {
    await browser.close();
  }
})();