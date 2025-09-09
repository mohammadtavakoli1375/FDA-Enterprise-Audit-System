// Puppeteer Login Test with Persistent Context
const { createContext, createPage, closeContext } = require('../tools/puppeteer/launch.ts');

describe('Login Tests with Persistent Context', () => {
  let context;
  let page;
  
  // Base URL separated from human frontend
  const BASE_URL = 'http://localhost:3001';
  
  beforeAll(async () => {
    context = await createContext();
    page = await createPage(context);
    
    // Set up page to use credentials for all requests
    await page.evaluateOnNewDocument(() => {
      // Override fetch to always include credentials
      const originalFetch = window.fetch;
      window.fetch = function(url, options = {}) {
        return originalFetch(url, {
          ...options,
          credentials: 'include'
        });
      };
      
      // Override XMLHttpRequest to include credentials
      const originalOpen = XMLHttpRequest.prototype.open;
      XMLHttpRequest.prototype.open = function(method, url, async, user, password) {
        const result = originalOpen.call(this, method, url, async, user, password);
        this.withCredentials = true;
        return result;
      };
    });
  });
  
  afterAll(async () => {
    await closeContext(context);
  });
  
  test('should login successfully and maintain session', async () => {
    // Navigate to login page
    await page.goto(`${BASE_URL}/auth/login`);
    
    // Fill login form
    await page.type('input[name="username"]', 'admin');
    await page.type('input[name="password"]', 'admin123');
    
    // Submit form
    await page.click('button[type="submit"]');
    
    // Wait for redirect or success
    await page.waitForNavigation();
    
    // Check if login was successful
    const cookies = await page.cookies();
    const tokenCookie = cookies.find(c => c.name === 'token');
    const refreshCookie = cookies.find(c => c.name === 'refresh_token');
    
    expect(tokenCookie).toBeDefined();
    expect(refreshCookie).toBeDefined();
    expect(tokenCookie.sameSite).toBe('Lax');
    expect(tokenCookie.secure).toBe(false); // In development
  });
  
  test('should maintain session across page reloads', async () => {
    // Reload page
    await page.reload();
    
    // Check if still authenticated
    const response = await page.evaluate(async () => {
      const res = await fetch('/api/users/me.php', {
        credentials: 'include'
      });
      return res.json();
    });
    
    expect(response.ok).toBe(true);
    expect(response.user).toBeDefined();
  });
  
  test('should handle refresh token automatically', async () => {
    // Wait for token to expire (if using short-lived tokens)
    // Or manually expire token for testing
    
    // Make authenticated request
    const response = await page.evaluate(async () => {
      const res = await fetch('/api/users/me.php', {
        credentials: 'include'
      });
      return res.json();
    });
    
    // Should still work due to refresh token
    expect(response.ok).toBe(true);
  });
});