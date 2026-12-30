import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { defineConfig, loadEnv } from 'vite'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  // Browser cukup mengenal satu alamat. Vite meneruskan /api ke Laravel, jadi tidak ada request CORS tambahan.
  const laravel = { target: env.LARASHOP_API_TARGET || 'http://127.0.0.1:8100', changeOrigin: true }
  const storefront = { ...laravel, rewrite: (path) => `/toko${path}` }
  const proxy = {
    '/api': laravel,
    '/sitemap.xml': storefront,
    '/robots.txt': storefront,
  }

  return {
    plugins: [react(), tailwindcss()],
    // Alamat panel admin, dipakai tab "Admin" di halaman masuk
    define: { 'import.meta.env.VITE_ADMIN_URL': JSON.stringify(env.VITE_ADMIN_URL || laravel.target) },
    server: {
      port: 5183, // harus sama dengan FRONTEND_URL di .env Laravel
      strictPort: true,
      proxy,
    },
    // Seperti di server sungguhan: alamat halaman (tanpa titik) dijawab Laravel, aset langsung dari dist.
    preview: { proxy: { ...proxy, '^/[^.?]*(\\?|$)': storefront } },
  }
})
