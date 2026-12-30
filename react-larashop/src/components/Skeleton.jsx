// Kerangka abu-abu berukuran sama dengan isi aslinya, supaya halaman tidak bergeser saat data datang
export function Skeleton({ className = '' }) {
  return <div aria-hidden="true" className={`animate-pulse rounded-lg bg-slate-200/70 ${className}`} />
}

export function ProductGridSkeleton({ count = 8, className = 'lg:grid-cols-4' }) {
  return (
    <div role="status" aria-label="Memuat produk" className={`grid grid-cols-2 gap-4 sm:gap-6 ${className}`}>
      {Array.from({ length: count }, (_, index) => (
        <div key={index} className="card overflow-hidden">
          <Skeleton className="aspect-square rounded-none" />
          <div className="p-4">
            <Skeleton className="h-4 w-1/2" />
            <Skeleton className="mt-1 h-10" />
            <Skeleton className="mt-3 h-6 w-2/3" />
          </div>
        </div>
      ))}
    </div>
  )
}
