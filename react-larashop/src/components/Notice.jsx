const tones = {
  success: 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
  warning: 'bg-amber-50 text-amber-900 ring-amber-600/20',
  error: 'bg-rose-50 text-rose-800 ring-rose-600/20',
}

// Pesan di dalam halaman yang tidak hilang sendiri
export default function Notice({ tone = 'warning', className = '', children }) {
  return (
    <div role={tone === 'error' ? 'alert' : 'status'} className={`rounded-xl px-4 py-3 text-sm ring-1 ${tones[tone]} ${className}`}>
      {children}
    </div>
  )
}
