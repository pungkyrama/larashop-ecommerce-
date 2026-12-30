import { CloudOff, RotateCw } from 'lucide-react'
import { errorMessage } from '../lib/format'

// Ditampilkan saat sebuah bagian gagal dimuat. onRetry hanya memuat ulang bagian itu.
export default function ErrorState({ title = 'Data gagal dimuat', error, onRetry, className = 'py-12' }) {
  return (
    <div role="alert" className={`card flex flex-col items-center justify-center px-6 text-center ${className}`}>
      <span className="grid size-12 place-items-center rounded-2xl bg-ink/5 text-ink/70">
        <CloudOff className="size-6" />
      </span>
      <p className="mt-4 font-semibold">{title}</p>
      <p className="mt-1 max-w-sm text-sm text-ink/70">{errorMessage(error)}</p>
      <button type="button" onClick={() => onRetry()} className="btn btn-secondary mt-5">
        <RotateCw className="size-4" /> Coba lagi
      </button>
    </div>
  )
}
