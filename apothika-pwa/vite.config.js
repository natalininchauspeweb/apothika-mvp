import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
  plugins: [
    vue(),
    tailwindcss(),
  ],
  server: {
    proxy: {
      '/manifest.webmanifest': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
        rewrite: () => '/api/manifest.webmanifest',
      },
      '/pwa-icon': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
        rewrite: (path) => `/api${path}`,
      },
    },
  },
})