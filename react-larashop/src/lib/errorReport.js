const MAX_REPORTS = 5 // per kunjungan, supaya galat yang berulang tidak membanjiri server
const sent = new Set()

/** Kirim galat JavaScript ke server untuk dicatat. Tidak menyertakan akun, isi formulir, atau parameter alamat. */
export function sendErrorReport(error) {
  if (!import.meta.env.PROD || !error || error.name === 'CanceledError') return

  const message = String(error.message || error).slice(0, 500)
  if (sent.has(message) || sent.size >= MAX_REPORTS) return
  sent.add(message)

  fetch(`${import.meta.env.VITE_API_URL}/client-errors`, {
    method: 'POST',
    keepalive: true, // tetap terkirim walau halaman ditutup
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify({ message, stack: String(error.stack ?? '').slice(0, 3000), path: location.pathname.slice(0, 255) }),
  }).catch(() => {})
}

export function watchErrors() {
  window.addEventListener('error', ({ error }) => sendErrorReport(error))
  window.addEventListener('unhandledrejection', ({ reason }) => sendErrorReport(reason))
}
