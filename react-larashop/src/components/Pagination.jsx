import { ChevronLeft, ChevronRight } from 'lucide-react'

// meta = objek "meta" dari response paginate() Laravel
export default function Pagination({ meta, onChange }) {
  if (!meta || meta.last_page <= 1) return null

  const pages = Array.from({ length: meta.last_page }, (_, index) => index + 1)

  return (
    <nav aria-label="Halaman" className="flex items-center justify-center gap-1 pt-4">
      <span className="order-2 px-3 text-sm sm:hidden">Halaman {meta.current_page} dari {meta.last_page}</span>
      <button type="button" aria-label="Halaman sebelumnya" className="btn btn-secondary order-1 size-11 p-0 sm:order-none" disabled={meta.current_page === 1} onClick={() => onChange(meta.current_page - 1)}>
        <ChevronLeft className="size-4" />
      </button>
      {pages.map((page) => (
        <button
          key={page}
          type="button"
          aria-label={`Halaman ${page}`}
          aria-current={page === meta.current_page ? 'page' : undefined}
          onClick={() => onChange(page)}
          className={`hidden size-11 rounded-full text-sm font-semibold transition sm:block ${
            page === meta.current_page ? 'bg-brand text-white' : 'text-ink/70 hover:bg-brand/8'
          }`}
        >
          {page}
        </button>
      ))}
      <button type="button" aria-label="Halaman berikutnya" className="btn btn-secondary order-3 size-11 p-0 sm:order-none" disabled={meta.current_page === meta.last_page} onClick={() => onChange(meta.current_page + 1)}>
        <ChevronRight className="size-4" />
      </button>
    </nav>
  )
}
