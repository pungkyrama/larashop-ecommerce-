import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { defineConfig, loadEnv } from 'vite'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  // Browser cukup mengenal satu alamat. Vite meneruskan /api ke Laravel, jadi tidak ada request CORS tambahan.
  const proxy = {
    '/api': { target: env.LARASHOP_API_TARGET || 'http://127.0.0.1:8100', changeOrigin: true },
  }

  return {
    plugins: [react(), tailwindcss()],
    server: {
      port: 5183, // harus sama dengan FRONTEND_URL di .env Laravel
      strictPort: true,
      proxy,
    },
    preview: { proxy },
  }
})
