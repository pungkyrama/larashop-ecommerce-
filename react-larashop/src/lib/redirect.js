const AUTH_PAGES = ['/login', '/register', '/forgot-password', '/reset-password']

/**
 * Halaman yang dituju sebelum diminta login, lengkap dengan filter di URL.
 * Hanya halaman di dalam toko yang diterima, dan bukan halaman login supaya tidak berputar.
 */
export function intendedPath(state) {
  const { pathname, search = '', hash = '' } = state?.from ?? {}
  const isInternal = typeof pathname === 'string' && /^\/(?![/\\])/.test(pathname)

  return isInternal && !AUTH_PAGES.includes(pathname.replace(/\/+$/, '')) ? pathname + search + hash : '/'
}
