import { defineConfig } from '@playwright/test'

const api = 'http://127.0.0.1:8145'
const store = 'http://127.0.0.1:5195'

export default defineConfig({
  testDir: 'e2e',
  timeout: 60_000,
  expect: { timeout: 10_000 },
  retries: process.env.CI ? 1 : 0,
  reporter: 'list',
  use: {
    baseURL: store,
    channel: 'chrome', // memakai Chrome yang sudah terpasang, di komputer ini maupun di GitHub
    locale: 'id-ID',
    screenshot: 'only-on-failure',
  },
  webServer: [
    { command: 'node e2e/api.js', url: `${api}/up`, env: { E2E_API: api, E2E_STORE: store } },
    {
      command: 'npx vite build --outDir e2e/dist && npx vite preview --outDir e2e/dist --host 127.0.0.1 --port 5195 --strictPort',
      url: store,
      env: { LARASHOP_API_TARGET: api },
    },
  ],
})
