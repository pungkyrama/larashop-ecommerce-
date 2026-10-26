import { ArrowRight, BadgeCheck, CreditCard, Truck } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import ProductCard from '../components/ProductCard'
import { PageLoader } from '../components/Spinner'
import api from '../lib/api'

export default function Home() {
  const [data, setData] = useState(null)
  const [activeSlide, setActiveSlide] = useState(0)

  useEffect(() => {
    // Ambil beberapa endpoint sekaligus secara paralel
    Promise.all([
      api.get('/banners'),
      api.get('/categories'),
      api.get('/products', { params: { featured: 1, per_page: 4 } }),
      api.get('/products', { params: { per_page: 8 } }),
    ]).then(([banners, categories, featured, latest]) =>
      setData({
        banners: banners.data.data,
        categories: categories.data.data,
        featured: featured.data.data,
        latest: latest.data.data,
      }),
    )
  }, [])

  // Banner berganti otomatis setiap 5 detik
  const bannerCount = data?.banners.length ?? 0
  useEffect(() => {
    if (bannerCount < 2) return
    const timer = setInterval(() => setActiveSlide((index) => (index + 1) % bannerCount), 5000)
    return () => clearInterval(timer)
  }, [bannerCount])

  if (!data) return <PageLoader />

  return (
    <div className="container-page space-y-14 py-8">
      {/* ========== HERO BANNER ========== */}
      {bannerCount > 0 && (
        <section className="relative overflow-hidden rounded-3xl bg-slate-900">
          {data.banners.map((banner, index) => (
            <div
              key={banner.id}
              className={`transition-opacity duration-700 ${index === activeSlide ? 'relative opacity-100' : 'pointer-events-none absolute inset-0 opacity-0'}`}
            >
              <img src={banner.image_url} alt={banner.title} className="h-72 w-full object-cover opacity-60 sm:h-96" />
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
          ))}
          <div className="absolute bottom-5 left-8 flex gap-2 sm:left-14">
            {data.banners.map((banner, index) => (
              <button
                key={banner.id}
                onClick={() => setActiveSlide(index)}
                className={`h-1.5 rounded-full transition-all ${index === activeSlide ? 'w-8 bg-white' : 'w-3 bg-white/40'}`}
              />
            ))}
          </div>
        </section>
      )}

      {/* ========== KEUNGGULAN ========== */}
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

      {/* ========== KATEGORI ========== */}
      <section>
        <SectionTitle title="Belanja per Kategori" link="/products" />
        <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
          {data.categories.map((category) => (
            <Link
              key={category.id}
              to={`/products?category=${category.slug}`}
              className="card group flex flex-col items-center gap-3 p-5 text-center transition hover:border-indigo-200 hover:shadow-lg hover:shadow-indigo-100"
            >
              <img src={category.image_url} alt={category.name} className="size-16 rounded-2xl object-cover transition group-hover:scale-110" />
              <div>
                <p className="text-sm font-semibold">{category.name}</p>
                <p className="text-xs text-slate-500">{category.products_count} produk</p>
              </div>
            </Link>
          ))}
        </div>
      </section>

      {/* ========== PRODUK UNGGULAN ========== */}
      {data.featured.length > 0 && (
        <section>
          <SectionTitle title="Produk Unggulan" link="/products?featured=1" />
          <ProductGrid products={data.featured} />
        </section>
      )}

      {/* ========== PRODUK TERBARU ========== */}
      <section>
        <SectionTitle title="Produk Terbaru" link="/products" />
        <ProductGrid products={data.latest} />
      </section>
    </div>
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

function ProductGrid({ products }) {
  return (
    <div className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
      {products.map((product) => (
        <ProductCard key={product.id} product={product} />
      ))}
    </div>
  )
}
