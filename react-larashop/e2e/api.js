// Menyalakan Laravel dengan database SQLite sementara untuk tes alur belanja. Dijalankan oleh playwright.config.js.
import { execFileSync, spawn } from 'node:child_process'
import { writeFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'

const laravel = fileURLToPath(new URL('../../laravel-larashop/', import.meta.url))
const database = `${laravel}database/e2e.sqlite`

// Nilai ini mengalahkan .env, jadi tes tidak pernah memakai database, email, atau log toko
const env = {
  ...process.env,
  APP_ENV: 'e2e',
  APP_CONFIG_CACHE: 'bootstrap/cache/e2e-tidak-ada.php', // abaikan hasil config:cache, yang memuat database toko
  APP_URL: process.env.E2E_API,
  FRONTEND_URL: process.env.E2E_STORE,
  STOREFRONT_INDEX: fileURLToPath(new URL('dist/index.html', import.meta.url)),
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: database,
  DB_URL: '',
  CACHE_STORE: 'array',
  SESSION_DRIVER: 'array',
  QUEUE_CONNECTION: 'null',
  MAIL_MAILER: 'array',
  LOG_CHANNEL: 'stderr',
  MIDTRANS_SERVER_KEY: '',
}

writeFileSync(database, '')
execFileSync('php', ['artisan', 'migrate', '--force', '--seed', '--seeder=ShoppingFlowSeeder'], { cwd: laravel, env, stdio: 'inherit' })

// Bukan "artisan serve", karena perintah itu membuang nilai di atas dan kembali ke .env
spawn('php', ['-S', new URL(process.env.E2E_API).host, `${laravel}vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`], {
  cwd: `${laravel}public`,
  env,
  stdio: 'inherit',
}).on('exit', (code) => process.exit(code ?? 1))
