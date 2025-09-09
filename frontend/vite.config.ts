import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import { VitePWA } from 'vite-plugin-pwa'
import { visualizer } from 'rollup-plugin-visualizer'
import path from 'path'
import http from 'http'
/// <reference types="vitest" />

// https://vitejs.dev/config/
export default defineConfig({
  plugins: [
    react(),
    visualizer({ 
      filename: 'stats.html', 
      gzipSize: true, 
      brotliSize: true,
      open: false
    }),
    VitePWA({
      registerType: 'autoUpdate',
      workbox: {
        globPatterns: ['**/*.{js,css,html,ico,png,svg,woff2}'],
        navigateFallback: '/index.html', // SPA fallback
        navigateFallbackDenylist: [
          /^\/@vite/, /^\/src\//, /^\/node_modules\//, // مسیرهای Dev
          /^\/api\// // APIها را به fallback نفرست
        ],
        runtimeCaching: [
          // مسیرهای Dev را اصلاً کش/روت نکن
          {
            urlPattern: ({url}) =>
              url.pathname.startsWith('/@vite/') ||
              url.pathname.startsWith('/src/') ||
              url.pathname.startsWith('/node_modules/'),
            handler: 'NetworkOnly',
            method: 'GET'
          },
          // APIها را NetworkFirst
          {
            urlPattern: ({url}) => url.pathname.startsWith('/api/'),
            handler: 'NetworkFirst',
            options: {
              cacheName: 'api',
              networkTimeoutSeconds: 3
            }
          }
        ]
      },
      includeAssets: ['favicon.ico', 'icons/icon-192x192.png', 'icons/icon-512x512.png'],
      manifest: {
        name: 'سیستم مدیریت و بازرسی داروخانه‌ها',
        short_name: 'FDA System',
        description: 'Progressive Web App برای نظارت بر داروخانه‌ها',
        theme_color: '#2563eb',
        background_color: '#ffffff',
        display: 'standalone',
        orientation: 'portrait',
        scope: '/',
        start_url: '/',
        lang: 'fa',
        dir: 'rtl',
        icons: [
          {
            src: '/icons/icon-192x192.png',
            sizes: '192x192',
            type: 'image/png'
          },
          {
            src: '/icons/icon-512x512.png',
            sizes: '512x512',
            type: 'image/png'
          }
        ],
        categories: ['health', 'medical', 'government']
      },
      devOptions: {
        enabled: false
      }
    })
  ],
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
      '@/components': path.resolve(__dirname, './src/components'),
      '@/pages': path.resolve(__dirname, './src/pages'),
      '@/hooks': path.resolve(__dirname, './src/hooks'),
      '@/utils': path.resolve(__dirname, './src/utils'),
      '@/types': path.resolve(__dirname, './src/types'),
      '@/services': path.resolve(__dirname, './src/services'),
      '@/store': path.resolve(__dirname, './src/store'),
      '@/assets': path.resolve(__dirname, './src/assets')
    }
  },
  server: {
    port: 3000,
    host: true,
    proxy: {
      '/api': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
        secure: false,
        ws: false, // SSE, نه WebSocket
        agent: new http.Agent({ keepAlive: true }),
        timeout: 0, // هرگز timeout نکن (Node proxy)
        proxyTimeout: 0, // idem
        configure: (proxy) => {
          // اتصال‌های طولانی را قطع نکند
          proxy.on('proxyRes', (proxyRes) => {
            // برای اطمینان از بدون-بافر بودن در برخی پروکسی‌ها
            proxyRes.headers['x-accel-buffering'] = 'no';
            proxyRes.headers['cache-control'] = 'no-cache, no-transform';
            proxyRes.headers['connection'] = 'keep-alive';
            
            // حذف CORS wildcard برای جلوگیری از تداخل
            const acao = proxyRes.headers['access-control-allow-origin'];
            if (acao === '*') {
              delete proxyRes.headers['access-control-allow-origin'];
            }
          });
        }
      }
    }
  },
  build: {
    outDir: '../public/app',
    emptyOutDir: true,
    sourcemap: false,
    minify: 'terser',
    cssCodeSplit: true,
    reportCompressedSize: true,
    terserOptions: {
      compress: {
        drop_console: true,
        drop_debugger: true
      }
    },
    rollupOptions: {
      output: {
        manualChunks: {
          vendor: ['react', 'react-dom'],
          router: ['react-router-dom'],
          ui: ['@radix-ui/react-dialog', '@radix-ui/react-dropdown-menu'],
          icons: ['lucide-react'],
          charts: ['recharts'],
          utils: ['axios', 'date-fns', 'clsx'],
          animations: ['framer-motion'],
          forms: ['react-hook-form'],
          state: ['zustand']
        }
      }
    },
    chunkSizeWarningLimit: 500
  },
  optimizeDeps: {
    include: [
      'react',
      'react-dom',
      'react-router-dom',
      '@tanstack/react-query',
      'axios',
      'date-fns',
      'framer-motion'
    ]
  },
  define: {
    __APP_VERSION__: JSON.stringify(process.env.npm_package_version),
    __BUILD_TIME__: JSON.stringify(new Date().toISOString())
  },
  
  // Vitest configuration
  test: {
    globals: true,
    environment: 'jsdom',
    setupFiles: ['./src/test/setup.ts'],
    css: true,
    coverage: {
      provider: 'v8',
      reporter: ['text', 'json', 'html', 'lcov'],
      reportsDirectory: '../reports/coverage/frontend',
      exclude: [
        'node_modules/',
        'src/test/',
        '**/*.d.ts',
        '**/*.config.*',
        '**/coverage/**',
        'dist/',
        'build/'
      ],
      thresholds: {
        global: {
          branches: 60,
          functions: 60,
          lines: 60,
          statements: 60
        }
      }
    },
    include: ['src/**/*.{test,spec}.{js,mjs,cjs,ts,mts,cts,jsx,tsx}'],
    exclude: ['node_modules', 'dist', '.idea', '.git', '.cache'],
    testTimeout: 10000,
    hookTimeout: 10000
  }
})