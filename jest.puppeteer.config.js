module.exports = {
  testEnvironment: 'node',
  testMatch: ['**/tests/puppeteer-*.test.js'],
  setupFilesAfterEnv: ['<rootDir>/tests/puppeteer.setup.js'],
  testTimeout: 30000,
  verbose: true,
  collectCoverage: false,
  // Puppeteer specific settings
  globals: {
    BASE_URL: 'http://localhost:3001'
  }
};