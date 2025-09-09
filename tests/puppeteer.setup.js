// Puppeteer Test Setup
// This file runs before all Puppeteer tests

// Increase timeout for Puppeteer operations
jest.setTimeout(30000);

// Global test configuration
global.BASE_URL = process.env.BASE_URL || 'http://localhost:3001';

// Setup and teardown helpers
global.beforeAll = async () => {
  console.log('🚀 Starting Puppeteer tests with persistent context');
  console.log(`📍 Base URL: ${global.BASE_URL}`);
};

global.afterAll = async () => {
  console.log('✅ Puppeteer tests completed');
};

// Error handling
process.on('unhandledRejection', (reason, promise) => {
  console.error('Unhandled Rejection at:', promise, 'reason:', reason);
});