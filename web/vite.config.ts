import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

// Dev: panggilan /api diteruskan ke backend Laravel (php artisan serve) atau ke server mock (npm run mock).
// Ganti target dengan: API_PROXY=http://localhost:8765 npm run dev
export default defineConfig({
  plugins: [react(), tailwindcss()],
  server: {
    port: 5173,
    proxy: { '/api': { target: process.env.API_PROXY ?? 'http://localhost:8000', changeOrigin: true } },
  },
});
