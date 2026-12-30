import { ArrowRight, Landmark, Truck, UserCheck } from 'lucide-react'
import { Link } from 'react-router'
import ErrorState from '../components/ErrorState'
import Hero from '../components/Hero'
import ProductCard from '../components/ProductCard'
import { ProductGridSkeleton, Skeleton } from '../components/Skeleton'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'

// Dipakai jika belum ada banner aktif atau banner gagal dimuat
const defaultBanner = { id: 0, title: 'Belanja Kebutuhan Setiap Hari', subtitle: 'Fashion, rumah tangga, elektronik, dan lainnya', link: '/products' }

// Setiap bagian mengambil datanya sendiri, jadi satu bagian yang lambat / gagal tidak menahan yang lain
export default function Home() {
  usePageTitle('Belanja Online')
  const banners = useApi('/banners', {}, window.storeBanners)
  const categories = useApi('/categories')
  const featured = useApi('/products', { featured: 1, per_page: 12 })

  // Kategori yang sedang dipromosikan di hero tampil lebih dulu di seluruh beranda
  const slides = banners.data?.data.length ? banners.data.data : [defaultBanner]
  const promoted = slides.map((slide) => slide.category?.slug)
  const rank = (slug) => (promoted.includes(slug) ? promoted.indexOf(slug) : promoted.length)
  const available = (featured.data?.data ?? []).filter((product) => product.stock > 0)
  const shopCategories = categories.data?.data
    .filter((category) => category.products_count > 0)
    .sort((a, b) => rank(a.slug) - rank(b.slug))

  const picks = available
    .filter((product) => product.id !== slides[0].product?.id)
    .sort((a, b) => rank(a.category.slug) - rank(b.category.slug))
  const picksLoading = featured.loading || banners.loading

  return (
    <>
      <h1 className="sr-only">LaraShop, belanja online</h1>
      {banners.loading ? <div className="hero" /> : <Hero slides={slides} />}

      <div className="container-page space-y-12 pt-10 pb-8 sm:space-y-16 sm:pt-14">
        <Categories categories={shopCategories} error={categories.error} onRetry={categories.retry} />

        {(featured.error || picksLoading || picks.length > 0) && (
          <section>
            <SectionTitle title="Pilihan kami" link="/products?featured=1" />
            {featured.error ? <ErrorState title="Produk pilihan gagal dimuat" error={featured.error} onRetry={featured.retry} />
              : picksLoading ? <ProductGridSkeleton count={4} />
              : <ProductGrid products={picks.slice(0, 4)} />}
          </section>
        )}

        <ProductSection title="Paling banyak diulas" link="/products?sort=popular" params={{ sort: 'popular', per_page: 4 }} />
        <ProductSection title="Baru datang" link="/products" params={{ per_page: 4 }} />
        <Services />
      </div>
    </>
  )
}

function Categories({ categories, error, onRetry }) {
  return (
    <section>
      <SectionTitle title="Kategori" link="/products" />
      {error ? (
        <ErrorState title="Kategori gagal dimuat" error={error} onRetry={onRetry} className="py-6" />
      ) : (
        <ul className="grid grid-cols-4 gap-x-2.5 gap-y-4 sm:gap-x-4 lg:grid-cols-8">
          {(categories ?? Array.from({ length: 8 }, (_, id) => ({ id }))).map(({ id, slug, name, image_small_url: image }) => (
            <li key={id}>
              {slug ? (
                <Link to={`/products?category=${slug}`} className="group block rounded-2xl text-center text-[13px] leading-tight font-semibold hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand sm:text-sm lg:text-left">
                  <span className="mb-2.5 block overflow-hidden rounded-2xl bg-ivory">
                    <img src={image} alt="" width="240" height="240" className="aspect-square w-full object-cover mix-blend-multiply transition duration-300 group-hover:scale-105" />
                  </span>
                  {name}
                </Link>
              ) : (
                <Skeleton className="mb-10 aspect-square rounded-2xl" />
              )}
            </li>
          ))}
        </ul>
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
