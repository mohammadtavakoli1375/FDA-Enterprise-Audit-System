import puppeteer from 'puppeteer';

/**
 * Create a persistent Puppeteer context for testing
 * This maintains cookies and session state across test runs
 */
export async function createContext() {
  const context = await puppeteer.launchPersistentContext('./.pp-profile', {
    headless: true,
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage'],
    defaultViewport: {
      width: 1280,
      height: 720
    },
    // Enable credentials and cookies
    ignoreHTTPSErrors: true,
  });
  
  return context;
}

/**
 * Create a new page with credentials enabled
 */
export async function createPage(context: any) {
  const page = await context.newPage();
  
  // Enable request interception to add credentials
  await page.setRequestInterception(true);
  
  page.on('request', (request: any) => {
    // Ensure all requests include credentials
    const headers = {
      ...request.headers(),
      'credentials': 'include'
    };
    
    request.continue({ headers });
  });
  
  return page;
}

/**
 * Close context and cleanup
 */
export async function closeContext(context: any) {
  await context.close();
}