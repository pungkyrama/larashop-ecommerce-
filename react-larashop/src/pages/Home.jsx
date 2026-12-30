import { ArrowRight, Landmark, Plus, Star, Truck, UserCheck } from 'lucide-react'
import { Link } from 'react-router'
import ErrorState from '../components/ErrorState'
import ProductCard from '../components/ProductCard'
import { ProductGridSkeleton, Skeleton } from '../components/Skeleton'
import WishlistButton from '../components/WishlistButton'
import { formatNumber, formatRupiah } from '../lib/format'
import { useAddToCart } from '../lib/useAddToCart'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'

// Setiap bagian mengambil datanya sendiri, jadi satu bagian yang lambat / gagal tidak menahan yang lain
export default function Home() {
  usePageTitle('Belanja Online')
  const featured = useApi('/products', { featured: 1, per_page: 12 })
  const available = featured.data?.data.filter((product) => product.stock > 0) ?? []
  const [hero, ...picks] = available

  return (
    <div className="container-page space-y-12 pb-8 sm:space-y-16">
      <div className="space-y-6">
        {featured.error && <ErrorState title="Produk pilihan gagal dimuat" error={featured.error} onRetry={featured.retry} className="h-72 sm:h-96" />}
        {featured.loading && <Skeleton className="h-[33rem] rounded-3xl md:h-[26rem] lg:h-[30rem]" />}
        {hero && <HeroProduct key={hero.id} product={hero} />}
        <Categories />
      </div>

      {(featured.loading || picks.length > 0) && (
        <section>
          <SectionTitle title="Pilihan kami" link="/products?featured=1" />
          {featured.loading ? <ProductGridSkeleton count={4} /> : <ProductGrid products={picks.slice(0, 4)} />}
        </section>
      )}

      <Collections />
      <ProductSection title="Paling banyak diulas" link="/products?sort=popular" params={{ sort: 'popular', per_page: 4 }} />
      <ProductSection title="Baru datang" link="/products" params={{ per_page: 4 }} />
      <Services />
    </div>
  )
}

function HeroProduct({ product }) {
  const { adding, add } = useAddToCart()
  const url = `/products/${product.slug}`

  return (
    <section className="grid overflow-hidden rounded-3xl bg-brand text-ivory md:h-[26rem] md:grid-cols-[9fr_11fr] lg:h-[30rem]">
      <Link to={url} tabIndex={-1} aria-hidden="true" className="min-h-0 md:order-last">
        <img src={product.thumbnail_url} alt="" width="800" height="800" fetchPriority="high" className="h-60 w-full object-cover md:h-full" />
      </Link>
      <div className="flex min-w-0 flex-col justify-center gap-4 p-6 lg:p-12">
        <p className="flex items-center gap-3 text-xs font-semibold tracking-widest text-gold uppercase before:h-px before:w-6 before:bg-gold">
          {product.category.name}
        </p>
        <h1 className="line-clamp-3 font-display text-3xl leading-tight font-medium sm:text-4xl lg:text-5xl">
          <Link to={url}>{product.name}</Link>
        </h1>
        <p className="line-clamp-2 text-ivory/80 max-md:hidden">{product.description?.split('\n')[0]}</p>
        <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
          <p className="text-xl font-bold">{formatRupiah(product.price)}</p>
          {product.reviews_count > 0 && (
            <p className="flex items-center gap-1.5 text-sm">
              <Star className="size-4 fill-gold text-gold" aria-hidden="true" />
              {formatNumber(product.rating)} · {product.reviews_count} ulasan
            </p>
          )}
          <p className="text-sm text-ivory/80">Stok {product.stock}</p>
        </div>
        <div className="flex gap-3">
          <button
            type="button"
            onClick={() => add(product.id)}
            disabled={adding}
            className="flex h-12 max-w-72 flex-1 items-center justify-between gap-3 rounded-xl bg-ivory px-5 text-sm font-semibold text-ink transition hover:bg-white disabled:opacity-60"
          >
            {adding ? 'Menambahkan...' : 'Tambah ke keranjang'} <Plus className="size-5" />
          </button>
          <WishlistButton product={product} className="size-12 ring-1 ring-ivory/40 ring-inset hover:bg-white/10" />
        </div>
      </div>
    </section>
  )
}

function Categories() {
  const { data, error, retry } = useApi('/categories')

  if (error) return <ErrorState title="Kategori gagal dimuat" error={error} onRetry={retry} className="py-6" />

  return (
    <nav aria-label="Kategori" className="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 py-1 lg:mx-0 lg:flex-wrap lg:px-0">
      {!data && Array.from({ length: 8 }, (_, index) => <Skeleton key={index} className="h-13 w-36 shrink-0 rounded-full" />)}
      {data?.data
        .filter((category) => category.products_count > 0)
        .map((category) => (
          <Link key={category.id} to={`/products?category=${category.slug}`} className="chip">
            <img src={category.image_small_url} alt="" width="40" height="40" className="size-10 rounded-full object-cover" />
            {category.name}
          </Link>
        ))}
      {data && <Link to="/products" className="chip pl-4">Semua produk</Link>}
    </nav>
  )
}

function Collections() {
  const { data, error, retry } = useApi('/banners')

  if (data?.data.length === 0) return null

  return (
    <section>
      <h2 className="section-title mb-5">Koleksi</h2>
      {error && <ErrorState title="Koleksi gagal dimuat" error={error} onRetry={retry} />}
      {!error && (
        <div className="grid gap-4 sm:gap-6 md:grid-cols-2">
          {!data && Array.from({ length: 4 }, (_, index) => <Skeleton key={index} className="aspect-[2/1] rounded-3xl lg:aspect-[8/3]" />)}
          {data?.data.map((banner) => (
            <Link key={banner.id} to={banner.link || '/products'} className="group relative aspect-[2/1] overflow-hidden rounded-3xl bg-brand text-ivory lg:aspect-[8/3]">
              <img src={banner.image_small_url} alt="" width="960" height="360" loading="lazy" className="size-full object-cover transition duration-300 group-hover:scale-103" />
              <div className="absolute inset-0 flex flex-col justify-end bg-linear-to-t from-ink/90 via-ink/40 to-transparent p-5 sm:p-6">
                <h3 className="font-display text-xl font-semibold sm:text-2xl">{banner.title}</h3>
                <p className="mt-1 flex items-center justify-between gap-3 text-sm">
                  {banner.subtitle} <ArrowRight className="size-5 shrink-0" />
                </p>
              </div>
            </Link>
          ))}
        </div>
      )}
    </section>
  )
}

function ProductSection({ title, link, params }) {
  const { data, error, retry } = useApi('/products', params)

  return (
    <section>
      <SectionTitle title={title} link={link} />
      {error && <ErrorState title={`${title} gagal dimuat`} error={error} onRetry={retry} />}
      {!error && !data && <ProductGridSkeleton count={params.per_page} />}
      {data && <ProductGrid products={data.data} />}
    </section>
  )
}

function ProductGrid({ products }) {
  return (
    <div className="grid grid-cols-2 gap-x-4 gap-y-7 sm:gap-x-6 lg:grid-cols-4">
      {products.map((product) => (
        <ProductCard key={product.id} product={product} />
      ))}
    </div>
  )
}

function SectionTitle({ title, link }) {
  return (
    <div className="mb-5 flex items-end justify-between gap-4">
      <h2 className="section-title">{title}</h2>
      <Link to={link} aria-label={`Lihat semua: ${title}`} className="flex min-h-11 shrink-0 items-center gap-1 text-sm font-semibold text-brand hover:underline">
        Lihat semua <ArrowRight className="size-4" />
      </Link>
    </div>
  )
}

// Hanya memuat hal yang memang berlaku di toko
function Services() {
  return (
    <section aria-label="Layanan" className="grid gap-6 border-t border-ink/10 pt-8 sm:grid-cols-3">
      {[
        { icon: Truck, title: 'Pilih kurir sendiri', text: 'Ongkir terlihat sebelum pesanan dibuat.' },
        { icon: Landmark, title: 'Transfer bank', text: 'Pembayaran diperiksa admin sebelum barang dikirim.' },
        { icon: UserCheck, title: 'Ulasan dari pembeli', text: 'Hanya pesanan yang selesai bisa diulas.' },
      ].map(({ icon: Icon, title, text }) => (
        <div key={title} className="flex gap-3">
          <Icon className="mt-0.5 size-5 shrink-0 text-brand" />
          <div>
            <p className="text-sm font-semibold">{title}</p>
            <p className="mt-0.5 text-sm text-ink/70">{text}</p>
          </div>
        </div>
      ))}
    </section>
  )
}
