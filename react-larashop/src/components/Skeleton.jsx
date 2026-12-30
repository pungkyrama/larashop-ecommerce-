// Kerangka abu-abu berukuran sama dengan isi aslinya, supaya halaman tidak bergeser saat data datang
export function Skeleton({ className = '' }) {
  return <div aria-hidden="true" className={`animate-pulse rounded-lg bg-ink/8 ${className}`} />
}

export function ProductGridSkeleton({ count = 8, className = 'lg:grid-cols-4' }) {
  return (
    <div role="status" aria-label="Memuat produk" className={`grid grid-cols-2 gap-x-4 gap-y-7 sm:gap-x-6 ${className}`}>
      {Array.from({ length: count }, (_, index) => (
        <div key={index}>
          <Skeleton className="aspect-square rounded-2xl" />
          <div className="px-1 pt-3">
            <Skeleton className="h-4 w-1/2" />
            <Skeleton className="mt-0.5 h-10" />
            <Skeleton className="mt-1.5 h-6 w-2/3" />
          </div>
        </div>
      ))}
    </div>
  )
}
