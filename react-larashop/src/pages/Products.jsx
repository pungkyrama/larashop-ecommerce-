import { PackageSearch, SlidersHorizontal, X } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { useSearchParams } from 'react-router'
import EmptyState from '../components/EmptyState'
import ErrorState from '../components/ErrorState'
import Pagination from '../components/Pagination'
import ProductCard from '../components/ProductCard'
import { ProductGridSkeleton } from '../components/Skeleton'
import { formatRupiah } from '../lib/format'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'

const gridClass = 'md:grid-cols-3 xl:grid-cols-4'
const noFilters = { search: '', category: '', brand: '', tag: '', featured: '', min_price: '', max_price: '' }

export default function Products() {
  // Semua filter disimpan di URL (?category=buku&sort=price_asc) agar bisa dibagikan / di-refresh
  const [searchParams, setSearchParams] = useSearchParams()
  const { data, error, retry } = useApi('/products', Object.fromEntries(searchParams))
  const categories = useApi('/categories')
  const brands = useApi('/brands')
  const [sheetOpen, setSheetOpen] = useState(false)

  const filters = Object.fromEntries(Object.keys(noFilters).map((key) => [key, searchParams.get(key) ?? '']))

  const updateFilters = (changes) => {
    const params = new URLSearchParams(searchParams)
    Object.entries(changes).forEach(([key, value]) => (value ? params.set(key, value) : params.delete(key)))
    if (!('page' in changes)) params.delete('page') // kembali ke halaman 1 saat filter berubah
    setSearchParams(params)
  }

  const nameOf = (list, slug) => list.data?.data.find((item) => item.slug === slug)?.name ?? slug.replaceAll('-', ' ')

  const chips = [
    filters.search && { label: `Cari: ${filters.search}`, clear: { search: '' } },
    filters.featured && { label: 'Produk unggulan', clear: { featured: '' } },
    filters.category && { label: nameOf(categories, filters.category), clear: { category: '' } },
    filters.brand && { label: nameOf(brands, filters.brand), clear: { brand: '' } },
    filters.tag && { label: `#${filters.tag.replaceAll('-', ' ')}`, clear: { tag: '' } },
    (filters.min_price || filters.max_price) && { label: priceLabel(filters), clear: { min_price: '', max_price: '' } },
  ].filter(Boolean)

  // Urutan dan tulisannya sama dengan PageMeta.php di Laravel
  const title = filters.search ? `Hasil pencarian "${filters.search}"`
    : filters.category ? nameOf(categories, filters.category)
    : filters.brand ? nameOf(brands, filters.brand)
    : filters.featured ? 'Produk unggulan'
    : 'Semua produk'
  const page = Number(searchParams.get('page')) || 1
  const namesLoading = (filters.category && categories.loading) || (filters.brand && brands.loading)
  usePageTitle(namesLoading ? undefined : page > 1 ? `${title}, halaman ${page}` : title)

  const fieldProps = { categories, brands }

  return (
    <div className="container-page pt-2 pb-8 md:pt-4">
      <h1 className="section-title break-words first-letter:uppercase">{title}</h1>
      <p role="status" className="mt-1 min-h-5 text-sm text-ink/70">{data && `${data.meta.total} produk ditemukan`}</p>

      <div className="mt-5 grid gap-8 lg:grid-cols-[15rem_minmax(0,1fr)]">
        <aside aria-label="Filter" className="card h-fit space-y-6 p-5 max-lg:hidden">
          <FilterFields {...fieldProps} values={filters} onChange={updateFilters} />
          <PriceForm key={`${filters.min_price}-${filters.max_price}`} filters={filters} onApply={updateFilters} />
        </aside>

        <section aria-label="Daftar produk" className="min-w-0 space-y-5">
          <div className="flex items-center gap-2">
            <button type="button" onClick={() => setSheetOpen(true)} className="btn btn-secondary min-h-11 lg:hidden">
              <SlidersHorizontal className="size-4" /> Filter{chips.length > 0 && ` (${chips.length})`}
            </button>
            <select aria-label="Urutkan" value={searchParams.get('sort') ?? ''} onChange={(e) => updateFilters({ sort: e.target.value })} className="input ml-auto min-h-11 w-auto">
              <option value="">Terbaru</option>
              <option value="popular">Paling banyak diulas</option>
              <option value="price_asc">Harga terendah</option>
              <option value="price_desc">Harga tertinggi</option>
            </select>
          </div>

          {chips.length > 0 && (
            <ul className="flex flex-wrap items-center gap-2">
              {chips.map(({ label, clear }) => (
                <li key={label}>
                  <button type="button" onClick={() => updateFilters(clear)} aria-label={`Hapus filter ${label}`} className="flex min-h-9 items-center gap-1.5 rounded-full bg-brand/8 px-3 text-left text-sm font-medium break-all text-brand hover:bg-brand/15">
                    {label} <X className="size-3.5 shrink-0" />
                  </button>
                </li>
              ))}
              {chips.length > 1 && (
                <li>
                  <button type="button" onClick={() => updateFilters(noFilters)} className="min-h-9 px-2 text-sm font-semibold underline underline-offset-2">Hapus semua</button>
                </li>
              )}
            </ul>
          )}

          {error ? (
            <ErrorState title="Produk gagal dimuat" error={error} onRetry={retry} />
          ) : !data ? (
            <ProductGridSkeleton count={12} className={gridClass} />
          ) : data.data.length === 0 ? (
            <EmptyState
              icon={PackageSearch}
              title="Produk tidak ditemukan"
              description="Coba kata kunci lain atau kurangi filter."
              action={<button type="button" onClick={() => updateFilters({ ...noFilters, sort: '' })} className="btn btn-primary">Tampilkan semua produk</button>}
            />
          ) : (
            <div className={`grid grid-cols-2 gap-x-4 gap-y-7 sm:gap-x-6 ${gridClass}`}>
              {data.data.map((product) => (
                <ProductCard key={product.id} product={product} />
              ))}
            </div>
          )}

          <Pagination meta={data?.meta} onChange={(page) => updateFilters({ page })} />
        </section>
      </div>

      {sheetOpen && (
        <FilterSheet
          {...fieldProps}
          filters={filters}
          onClose={() => setSheetOpen(false)}
          onApply={(changes) => {
            setSheetOpen(false)
            updateFilters(changes)
          }}
        />
      )}
    </div>
  )
}

function priceLabel({ min_price: min, max_price: max }) {
  if (min && max) return `${formatRupiah(min)} - ${formatRupiah(max)}`
  return min ? `Mulai ${formatRupiah(min)}` : `Sampai ${formatRupiah(max)}`
}

function priceError({ min_price: min, max_price: max }) {
  if (max && Number(max) <= 0) return 'Harga maksimum harus lebih dari 0.'
  if (min && max && Number(min) > Number(max)) return 'Harga minimum lebih besar dari harga maksimum.'
  return ''
}

function FilterFields({ categories, brands, values, onChange }) {
  return (
    <>
      <fieldset>
        <legend className="label">Kategori</legend>
        <div className="flex flex-wrap gap-2 lg:-mx-2 lg:flex-col lg:gap-0.5">
          {[{ slug: '', name: 'Semua kategori' }, ...(categories.data?.data ?? [])].map(({ slug, name }) => (
            <button
              key={slug}
              type="button"
              aria-pressed={values.category === slug}
              onClick={() => onChange({ category: slug })}
              className={`min-h-10 rounded-lg px-3 text-left text-sm transition max-lg:ring-1 max-lg:ring-ink/15 max-lg:ring-inset ${
                values.category === slug ? 'bg-brand font-semibold text-white' : 'hover:bg-brand/8'
              }`}
            >
              {name}
            </button>
          ))}
        </div>
        {categories.error && <RetryFilter label="Kategori" onRetry={categories.retry} />}
      </fieldset>

      <div>
        <label className="block">
          <span className="label">Merek</span>
          <select value={values.brand} onChange={(e) => onChange({ brand: e.target.value })} className="input min-h-11">
            <option value="">Semua merek</option>
            {brands.data?.data.map((brand) => (
              <option key={brand.id} value={brand.slug}>{brand.name}</option>
            ))}
          </select>
        </label>
        {brands.error && <RetryFilter label="Merek" onRetry={brands.retry} />}
      </div>
    </>
  )
}

function PriceFields({ values, onChange }) {
  const error = priceError(values)

  return (
    <fieldset>
      <legend className="label">Rentang harga (Rp)</legend>
      <div className="flex gap-2">
        {[['min_price', 'Minimum', 'Min'], ['max_price', 'Maksimum', 'Maks']].map(([key, label, placeholder]) => (
          <input
            key={key}
            type="number"
            min="0"
            inputMode="numeric"
            aria-label={`Harga ${label.toLowerCase()}`}
            aria-invalid={Boolean(error)}
            placeholder={placeholder}
            value={values[key]}
            onChange={(e) => onChange({ [key]: e.target.value })}
            className="input min-h-11 min-w-0"
          />
        ))}
      </div>
      {error && <p role="alert" className="mt-2 text-sm text-rose-700">{error}</p>}
    </fieldset>
  )
}

// Desktop: harga baru dipakai setelah tombol ditekan, filter lain langsung
function PriceForm({ filters, onApply }) {
  const [price, setPrice] = useState({ min_price: filters.min_price, max_price: filters.max_price })

  return (
    <form
      onSubmit={(event) => {
        event.preventDefault()
        if (!priceError(price)) onApply(price)
      }}
    >
      <PriceFields values={price} onChange={(changes) => setPrice({ ...price, ...changes })} />
      <button className="btn btn-secondary mt-3 w-full">Terapkan harga</button>
    </form>
  )
}

// Ponsel dan tablet: pilihan baru dipakai setelah "Terapkan", jadi menutup panel tidak mengubah apa pun
function FilterSheet({ filters, categories, brands, onClose, onApply }) {
  const { category, brand, min_price, max_price } = filters
  const [draft, setDraft] = useState({ category, brand, min_price, max_price })
  const dialogRef = useRef(null)
  const change = (changes) => setDraft((current) => ({ ...current, ...changes }))

  useEffect(() => {
    if (!dialogRef.current.open) dialogRef.current.showModal()
  }, [])

  return (
    <dialog ref={dialogRef} aria-labelledby="filter-title" onClose={onClose} onClick={(event) => event.target === event.currentTarget && event.currentTarget.close()} className="sheet">
      <form
        className="flex max-h-[85dvh] flex-col"
        onSubmit={(event) => {
          event.preventDefault()
          if (priceError(draft)) return
          dialogRef.current.close() // fokus kembali ke tombol Filter
          onApply(draft)
        }}
      >
        <div className="flex items-center justify-between border-b border-ink/10 py-2 pr-2 pl-5">
          <h2 id="filter-title" className="font-semibold">Filter</h2>
          <button type="button" onClick={() => dialogRef.current.close()} aria-label="Tutup filter" className="grid size-11 place-items-center rounded-full hover:bg-brand/8"><X className="size-5" /></button>
        </div>
        <div className="min-h-0 flex-1 space-y-6 overflow-y-auto overscroll-contain p-5">
          <FilterFields categories={categories} brands={brands} values={draft} onChange={change} />
          <PriceFields values={draft} onChange={change} />
        </div>
        <div className="grid grid-cols-2 gap-3 border-t border-ink/10 p-4">
          <button type="button" onClick={() => setDraft({ category: '', brand: '', min_price: '', max_price: '' })} className="btn btn-secondary min-h-11">Atur ulang</button>
          <button className="btn btn-primary min-h-11">Terapkan</button>
        </div>
      </form>
    </dialog>
  )
}

function RetryFilter({ label, onRetry }) {
  return (
    <p className="py-2 text-sm text-ink/70">
      {label} gagal dimuat.{' '}
      <button type="button" onClick={onRetry} className="font-semibold text-brand underline">Coba lagi</button>
    </p>
  )
}
