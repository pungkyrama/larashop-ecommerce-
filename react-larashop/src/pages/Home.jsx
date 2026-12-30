import { ArrowRight, BadgeCheck, CreditCard, Truck } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import ErrorState from '../components/ErrorState'
import ProductCard from '../components/ProductCard'
import { ProductGridSkeleton, Skeleton } from '../components/Skeleton'
import { useApi } from '../lib/useApi'

// Setiap bagian mengambil datanya sendiri, jadi satu bagian yang lambat / gagal tidak menahan yang lain
export default function Home() {
  return (
    <div className="container-page space-y-14 py-8">
      <HeroBanner />
      <Benefits />
      <Categories />
      <ProductSection title="Produk Unggulan" link="/products?featured=1" params={{ featured: 1, per_page: 4 }} hideWhenEmpty />
      <ProductSection title="Produk Terbaru" link="/products" params={{ per_page: 8 }} />
    </div>
  )
}

function HeroBanner() {
  const { data, error, retry } = useApi('/banners')

  if (error) return <ErrorState title="Banner gagal dimuat" error={error} onRetry={retry} className="h-72 sm:h-96" />
  if (!data) return <Skeleton className="h-72 rounded-3xl sm:h-96" />
  if (data.data.length === 0) return null

  return <BannerSlider banners={data.data} />
}

function BannerSlider({ banners }) {
  const [active, setActive] = useState(0)
  const [prepared, setPrepared] = useState([0]) // urutan banner yang gambarnya boleh diunduh

  const show = (index) => {
    setPrepared((list) => (list.includes(index) ? list : [...list, index]))
    setActive(index)
  }

  // Banner berganti setiap 5 detik. Gambar berikutnya baru diunduh 2 detik sebelum giliran tampil,
  // supaya tidak berebut jaringan dengan foto produk saat halaman dibuka.
  useEffect(() => {
    if (banners.length < 2) return
    const next = (active + 1) % banners.length
    const prepare = setTimeout(() => setPrepared((list) => (list.includes(next) ? list : [...list, next])), 3000)
    const advance = setTimeout(() => setActive(next), 5000)
    return () => {
      clearTimeout(prepare)
      clearTimeout(advance)
    }
  }, [active, banners.length])

  return (
    <section className="relative overflow-hidden rounded-3xl bg-slate-900">
      {banners.map(
        (banner, index) =>
          prepared.includes(index) && (
            <div
              key={banner.id}
              aria-hidden={index !== active}
              inert={index !== active}
              className={`transition-opacity duration-700 ${index === active ? 'relative opacity-100' : 'pointer-events-none absolute inset-0 opacity-0'}`}
            >
              <img
                src={banner.image_url}
                alt={banner.title}
                width="1600"
                height="600"
                fetchPriority={index === 0 ? 'high' : 'auto'}
                className="h-72 w-full object-cover opacity-60 sm:h-96"
              />
              <div className="absolute inset-0 bg-gradient-to-r from-slate-900/90 via-slate-900/40 to-transparent" />
              <div className="absolute inset-0 flex flex-col justify-center gap-4 p-8 sm:p-14">
                <span className="w-fit rounded-full bg-white/15 px-3 py-1 text-xs font-medium text-white backdrop-blur">Promo Spesial</span>
                <h1 className="max-w-lg text-3xl font-extrabold tracking-tight text-white sm:text-5xl">{banner.title}</h1>
                <p className="max-w-md text-slate-200">{banner.subtitle}</p>
                <Link to={banner.link || '/products'} className="btn btn-primary w-fit">
                  Belanja Sekarang <ArrowRight className="size-4" />
                </Link>
              </div>
            </div>
          ),
      )}
      <div className="absolute bottom-5 left-8 flex gap-2 sm:left-14">
        {banners.map((banner, index) => (
          <button
            key={banner.id}
            type="button"
            aria-label={`Tampilkan banner ${index + 1}`}
            onClick={() => show(index)}
            className={`h-1.5 rounded-full transition-all ${index === active ? 'w-8 bg-white' : 'w-3 bg-white/40'}`}
          />
        ))}
      </div>
    </section>
  )
}

function Benefits() {
  return (
    <section className="grid gap-4 sm:grid-cols-3">
      {[
        { icon: Truck, title: 'Pengiriman Cepat', text: 'Bekerja sama dengan kurir terpercaya' },
        { icon: CreditCard, title: 'Pembayaran Mudah', text: 'Transfer bank & verifikasi cepat' },
        { icon: BadgeCheck, title: 'Produk Original', text: 'Garansi uang kembali 100%' },
      ].map(({ icon: Icon, title, text }) => (
        <div key={title} className="card flex items-center gap-4 p-5">
          <span className="grid size-12 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
            <Icon className="size-6" />
          </span>
          <div>
            <p className="font-semibold">{title}</p>
            <p className="text-sm text-slate-500">{text}</p>
          </div>
        </div>
      ))}
    </section>
  )
}

function Categories() {
  const { data, error, retry } = useApi('/categories')

  return (
    <section>
      <SectionTitle title="Belanja per Kategori" link="/products" />
      {error ? (
        <ErrorState title="Kategori gagal dimuat" error={error} onRetry={retry} />
      ) : (
        <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
          {!data && Array.from({ length: 6 }, (_, index) => <Skeleton key={index} className="h-42 rounded-2xl" />)}
          {data?.data.map((category) => (
            <Link
              key={category.id}
              to={`/products?category=${category.slug}`}
              className="card group flex flex-col items-center gap-3 p-5 text-center transition hover:border-indigo-200 hover:shadow-lg hover:shadow-indigo-100"
            >
              <img
                src={category.image_url}
                alt={category.name}
                width="64"
                height="64"
                loading="lazy"
                className="size-16 rounded-2xl object-cover transition group-hover:scale-110"
              />
              <div>
                <p className="text-sm font-semibold">{category.name}</p>
                <p className="text-xs text-slate-500">{category.products_count} produk</p>
              </div>
            </Link>
          ))}
        </div>
      )}
    </section>
  )
}

function ProductSection({ title, link, params, hideWhenEmpty = false }) {
  const { data, error, retry } = useApi('/products', params)

  if (hideWhenEmpty && data?.data.length === 0) return null

  return (
    <section>
      <SectionTitle title={title} link={link} />
      {error && <ErrorState title={`${title} gagal dimuat`} error={error} onRetry={retry} />}
      {!error && !data && <ProductGridSkeleton count={params.per_page} />}
      {data && (
        <div className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
          {data.data.map((product) => (
            <ProductCard key={product.id} product={product} />
          ))}
        </div>
      )}
    </section>
  )
}

function SectionTitle({ title, link }) {
  return (
    <div className="mb-5 flex items-end justify-between">
      <h2 className="text-xl font-bold tracking-tight sm:text-2xl">{title}</h2>
      <Link to={link} className="flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:text-indigo-500">
        Lihat semua <ArrowRight className="size-4" />
      </Link>
    </div>
  )
}
