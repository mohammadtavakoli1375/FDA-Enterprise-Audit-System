// scripts/wait-for-http.js
const fetch = require('cross-fetch');
const base = process.env.BASE_URL || 'http://127.0.0.1:3000';
const paths = [process.env.LOGIN_PATH || '/auth/login', '/login', '/signin', '/auth/signin', '/'];
const timeoutMs = 90000;
const start = Date.now();

(async () => {
  while (Date.now() - start < timeoutMs) {
    for (const p of paths) {
      try {
        const res = await fetch(base + p, { redirect: 'manual' });
        if (res.status >= 200 && res.status < 400) {
          console.log('HEALTH_OK', base + p, res.status);
          process.stdout.write(p);
          return;
        }
      } catch {}
    }
    await new Promise(r => setTimeout(r, 1000));
  }
  console.error('HEALTH_TIMEOUT after', timeoutMs, 'ms');
  process.exit(1);
})();