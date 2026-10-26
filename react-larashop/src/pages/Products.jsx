import { PackageSearch, SlidersHorizontal } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router'
import EmptyState from '../components/EmptyState'
import Pagination from '../components/Pagination'
import ProductCard from '../components/ProductCard'
import { PageLoader } from '../components/Spinner'
import api from '../lib/api'

export default function Products() {
  // Semua filter disimpan di URL (?category=buku&sort=price_asc) agar bisa dibagikan / di-refresh
  const [searchParams, setSearchParams] = useSearchParams()
  const [products, setProducts] = useState([])
  const [meta, setMeta] = useState(null)
  const [categories, setCategories] = useState([])
  const [brands, setBrands] = useState([])
  const [loading, setLoading] = useState(true)
  const [price, setPrice] = useState({ min: searchParams.get('min_price') ?? '', max: searchParams.get('max_price') ?? '' })

  useEffect(() => {
    api.get('/categories').then(({ data }) => setCategories(data.data))
    api.get('/brands').then(({ data }) => setBrands(data.data))
  }, [])

  useEffect(() => {
    setLoading(true)
    api
      .get('/products', { params: Object.fromEntries(searchParams) })
      .then(({ data }) => {
        setProducts(data.data)
        setMeta(data.meta)
      })
      .finally(() => setLoading(false))
  }, [searchParams])

  const updateFilters = (changes) => {
    const params = new URLSearchParams(searchParams)
    Object.entries(changes).forEach(([key, value]) => (value ? params.set(key, value) : params.delete(key)))
    if (!('page' in changes)) params.delete('page') // kembali ke halaman 1 saat filter berubah
    setSearchParams(params)
  }

  const activeCategory = searchParams.get('category') ?? ''
  const search = searchParams.get('search')

  return (
    <div className="container-page py-8">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">{search ? `Hasil pencarian "${search}"` : 'Semua Produk'}</h1>
        {meta && <p className="mt-1 text-sm text-slate-500">{meta.total} produk ditemukan</p>}
      </div>

      <div className="grid gap-8 lg:grid-cols-[240px_1fr]">
        {/* ========== SIDEBAR FILTER ========== */}
        <aside className="space-y-6">
          <div className="card p-5">
            <h3 className="mb-3 flex items-center gap-2 text-sm font-semibold">
              <SlidersHorizontal className="size-4" /> Kategori
            </h3>
            <div className="flex flex-wrap gap-2 lg:flex-col lg:gap-1">
              {[{ slug: '', name: 'Semua Kategori' }, ...categories].map((category) => (
                <button
                  key={category.slug}
                  onClick={() => updateFilters({ category: category.slug })}
                  className={`rounded-lg px-3 py-2 text-left text-sm transition ${
                    activeCategory === category.slug ? 'bg-indigo-50 font-semibold text-indigo-700' : 'text-slate-600 hover:bg-slate-50'
                  }`}
                >
                  {category.name}
                </button>
              ))}
            </div>
          </div>

          <div className="card space-y-4 p-5">
            <div>
              <label className="label">Brand</label>
              <select value={searchParams.get('brand') ?? ''} onChange={(e) => updateFilters({ brand: e.target.value })} className="input">
                <option value="">Semua Brand</option>
                {brands.map((brand) => (
                  <option key={brand.id} value={brand.slug}>{brand.name}</option>
                ))}
              </select>
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault()
                updateFilters({ min_price: price.min, max_price: price.max })
              }}
            >
              <label className="label">Rentang Harga</label>
              <div className="flex gap-2">
                <input type="number" placeholder="Min" value={price.min} onChange={(e) => setPrice({ ...price, min: e.target.value })} className="input" />
                <input type="number" placeholder="Max" value={price.max} onChange={(e) => setPrice({ ...price, max: e.target.value })} className="input" />
              </div>
              <button className="btn btn-secondary mt-3 w-full">Terapkan</button>
            </form>
          </div>
        </aside>

        {/* ========== DAFTAR PRODUK ========== */}
        <section className="space-y-6">
          <div className="flex justify-end">
            <select value={searchParams.get('sort') ?? ''} onChange={(e) => updateFilters({ sort: e.target.value })} className="input w-auto">
              <option value="">Terbaru</option>
              <option value="popular">Terpopuler</option>
              <option value="price_asc">Harga Terendah</option>
              <option value="price_desc">Harga Tertinggi</option>
            </select>
          </div>

          {loading ? (
            <PageLoader />
          ) : products.length === 0 ? (
            <EmptyState icon={PackageSearch} title="Produk tidak ditemukan" description="Coba ubah kata kunci atau filter pencarian Anda." />
          ) : (
            <div className="grid grid-cols-2 gap-4 sm:gap-6 xl:grid-cols-3">
              {products.map((product) => (
                <ProductCard key={product.id} product={product} />
              ))}
            </div>
          )}

          <Pagination meta={meta} onChange={(page) => updateFilters({ page })} />
        </section>
      </div>
    </div>
  )
}
