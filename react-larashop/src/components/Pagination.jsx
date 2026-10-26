import { ChevronLeft, ChevronRight } from 'lucide-react'

// meta = objek "meta" dari response paginate() Laravel
export default function Pagination({ meta, onChange }) {
  if (!meta || meta.last_page <= 1) return null

  const pages = Array.from({ length: meta.last_page }, (_, index) => index + 1)

  return (
    <nav className="flex items-center justify-center gap-1">
      <button className="btn btn-secondary px-3" disabled={meta.current_page === 1} onClick={() => onChange(meta.current_page - 1)}>
        <ChevronLeft className="size-4" />
      </button>
      {pages.map((page) => (
        <button
          key={page}
          onClick={() => onChange(page)}
          className={`size-10 rounded-xl text-sm font-semibold transition ${
            page === meta.current_page ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-white'
          }`}
        >
          {page}
        </button>
      ))}
      <button className="btn btn-secondary px-3" disabled={meta.current_page === meta.last_page} onClick={() => onChange(meta.current_page + 1)}>
        <ChevronRight className="size-4" />
      </button>
    </nav>
  )
}
