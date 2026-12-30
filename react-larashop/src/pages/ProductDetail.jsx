import { ShoppingCart, X, ZoomIn } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import ErrorState from '../components/ErrorState'
import ProductCard from '../components/ProductCard'
import ProductReviews from '../components/ProductReviews'
import QuantityStepper from '../components/QuantityStepper'
import Rating from '../components/Rating'
import { Skeleton } from '../components/Skeleton'
import VariantPicker from '../components/VariantPicker'
import WishlistButton from '../components/WishlistButton'
import { formatNumber } from '../lib/format'
import { useAddToCart } from '../lib/useAddToCart'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { usePurchase } from '../lib/usePurchase'
import NotFound from './NotFound'

export default function ProductDetail() {
  const { slug } = useParams()
  // Token sudah ikut di request pertama, jadi produk tidak perlu diambil lagi setelah data akun datang
  const { data, error, retry } = useApi(`/products/${slug}`)
  usePageTitle(data?.data.name)

  if (error?.response?.status === 404) return <NotFound />
  if (error) {
    return (
      <div className="container-page pb-8">
        <ErrorState title="Produk gagal dimuat" error={error} onRetry={retry} />
      </div>
    )
  }
  if (!data) return <ProductSkeleton />

  // key: varian, jumlah, dan gambar terpilih kembali ke awal saat pindah produk
  return <ProductView key={slug} slug={slug} product={data.data} related={data.related} canReview={data.can_review} />
}

function ProductView({ slug, product, related, canReview: initialCanReview }) {
  const navigate = useNavigate()
  const { adding, add } = useAddToCart()
  const purchase = usePurchase(product)
  const { variant, quantity, soldOut } = purchase
  const [photo, setPhoto] = useState(product.thumbnail_url)
  const [canReview, setCanReview] = useState(initialCanReview)
  const [review, setReview] = useState({ rating: product.rating, count: product.reviews_count })

  const { text, specs } = parseDescription(product.description)

  // Foto mengikuti varian. Varian tanpa foto sendiri kembali ke foto utama, supaya foto varian lain tidak tertinggal.
  const hasPhotos = product.variants.some((item) => item.image_url)
  const variantPhoto = hasPhotos && variant ? (variant.image_url ?? product.thumbnail_url) : null
  useEffect(() => {
    if (variantPhoto) setPhoto(variantPhoto)
  }, [variantPhoto])

  // Rata-rata ikut berubah tanpa memuat ulang halaman
  const handleReviewed = (rating) => {
    setCanReview(false)
    setReview(({ rating: average, count }) => ({ rating: Math.round(((average * count + rating) / (count + 1)) * 10) / 10, count: count + 1 }))
  }

  const addToCart = () => {
    if (purchase.confirmChoice()) add(product.id, quantity, variant?.id)
  }

  // Pembelian langsung tidak mengubah isi keranjang. Tamu diminta login dulu oleh ProtectedRoute.
  const buyNow = () => {
    if (purchase.confirmChoice()) navigate(`/checkout?product=${product.id}${variant ? `&variant=${variant.id}` : ''}&quantity=${quantity}`)
  }

  const addButton = (
    <button type="button" onClick={addToCart} disabled={adding || soldOut} className="btn btn-primary min-h-12 flex-1 px-3">
      <ShoppingCart className="size-5" /> {soldOut ? purchase.soldOutLabel : adding ? 'Menambahkan...' : 'Tambah ke keranjang'}
    </button>
  )

  return (
    <div className="container-page space-y-12 pb-8 md:pt-4">
      <div>
        <nav aria-label="Lokasi halaman" className="mb-5 flex flex-wrap gap-x-2 text-sm text-ink/70">
          <Link to="/products" className="hover:underline">Produk</Link> <span aria-hidden="true">/</span>
          <Link to={`/products?category=${product.category.slug}`} className="hover:underline">{product.category.name}</Link> <span aria-hidden="true">/</span>
          <span aria-current="page" className="text-ink">{product.name}</span>
        </nav>

        <div className="grid gap-8 md:grid-cols-2 lg:gap-12">
          <Gallery product={product} active={photo} onSelect={setPhoto} />

          <div className="space-y-6">
            <div>
              <p className="text-sm font-semibold text-brand">{product.brand?.name ?? product.category.name}</p>
              <h1 className="mt-1 font-display text-3xl leading-tight font-bold tracking-tight lg:text-4xl">{product.name}</h1>
              <a href="#reviews" className="mt-3 flex w-fit items-center gap-3 text-sm text-ink/70 hover:underline">
                <Rating value={review.rating} />
                {review.count > 0 ? `${formatNumber(review.rating)} · ${review.count} ulasan` : 'Belum ada ulasan'}
              </a>
            </div>

            <div className="flex flex-wrap items-baseline gap-x-4 gap-y-1">
              <p className="text-3xl font-bold">{purchase.price}</p>
              <p aria-live="polite" className={`text-sm font-medium ${soldOut ? 'text-rose-700' : 'text-emerald-800'}`}>{soldOut ? purchase.soldOutLabel : `Stok ${purchase.stock}`}</p>
            </div>

            <VariantPicker purchase={purchase} />

            <div className="space-y-3">
              <div className="flex items-center gap-3">
                {!soldOut && <QuantityStepper value={quantity} max={purchase.stock} onChange={purchase.setQuantity} />}
                <WishlistButton product={product} className="size-12 bg-white ring-1 ring-ink/15 ring-inset hover:bg-brand/8" />
              </div>
              {/* Di ponsel tombol beli ada di bilah bawah */}
              <div className="flex gap-3 max-md:hidden">
                {addButton}
                {!soldOut && <button type="button" onClick={buyNow} className="btn btn-secondary min-h-12 flex-1">Beli langsung</button>}
              </div>
              <p className="text-sm text-ink/70">Ongkir dihitung dari berat dan alamat tujuan saat checkout.</p>
            </div>

            <div>
              <h2 className="mb-2 font-semibold">Deskripsi</h2>
              <p className="leading-relaxed whitespace-pre-line text-ink/80">{text}</p>
            </div>

            <div>
              <h2 className="mb-2 font-semibold">Spesifikasi</h2>
              <dl className="divide-y divide-ink/10 text-sm">
                {[...specs, ['Berat kirim', `${formatNumber((variant ?? product).weight)} gram`], ['SKU', (variant ?? product).sku]].map(([name, value]) => (
                  <div key={name} className="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-4 py-2.5">
                    <dt className="text-ink/70">{name}</dt>
                    <dd className="font-medium break-words first-letter:uppercase">{value}</dd>
                  </div>
                ))}
              </dl>
            </div>

            {product.tags.length > 0 && (
              <div className="flex flex-wrap gap-2">
                {product.tags.map((tag) => (
                  <Link key={tag.id} to={`/products?tag=${tag.slug}`} className="flex min-h-9 items-center rounded-full bg-brand/8 px-3 text-sm font-medium text-brand hover:bg-brand/15">
                    #{tag.name}
                  </Link>
                ))}
              </div>
            )}
          </div>
        </div>
      </div>

      <ProductReviews key={slug} slug={slug} canReview={canReview} onReviewed={handleReviewed} />

      {related.length > 0 && (
        <section>
          <h2 className="section-title mb-5">Produk terkait</h2>
          <div className="grid grid-cols-2 gap-x-4 gap-y-7 sm:gap-x-6 lg:grid-cols-4">
            {related.map((item) => (
              <ProductCard key={item.id} product={item} />
            ))}
          </div>
        </section>
      )}

      <div className="fixed inset-x-0 bottom-0 z-30 flex gap-2 border-t border-ink/10 bg-white p-3 md:hidden">
        {!soldOut && <button type="button" onClick={buyNow} className="btn btn-secondary min-h-12 px-4">Beli langsung</button>}
        {addButton}
      </div>
    </div>
  )
}

function Gallery({ product, active, onSelect }) {
  const photos = [product.thumbnail_url, ...product.images.map((image) => image.url)]
  const dialogRef = useRef(null)
  const closeZoom = () => dialogRef.current.close()

  return (
    <div className="space-y-3 md:sticky md:top-28 md:self-start">
      <button type="button" onClick={() => dialogRef.current.showModal()} aria-label="Perbesar foto" className="group relative block w-full overflow-hidden rounded-3xl bg-ivory">
        <img src={active} alt={product.name} width="800" height="800" fetchPriority="high" className="aspect-square w-full object-cover mix-blend-multiply" />
        <span className="absolute right-3 bottom-3 grid size-11 place-items-center rounded-full bg-white shadow-sm group-hover:bg-ivory"><ZoomIn className="size-5" /></span>
      </button>

      {photos.length > 1 && (
        <div className="grid grid-cols-5 gap-3">
          {photos.map((url, index) => (
            <button key={url} type="button" aria-label={`Foto ${index + 1}`} aria-pressed={active === url} onClick={() => onSelect(url)} className={`overflow-hidden rounded-xl bg-ivory ring-2 transition ${active === url ? 'ring-brand' : 'ring-transparent hover:ring-ink/20'}`}>
              <img src={url} alt="" className="aspect-square w-full object-cover mix-blend-multiply" />
            </button>
          ))}
        </div>
      )}

      <dialog ref={dialogRef} aria-label={`Foto ${product.name}`} onClick={closeZoom} className="m-auto max-h-none max-w-none bg-transparent p-4 backdrop:bg-ink/85">
        <img src={active} alt={product.name} className="max-h-[88dvh] max-w-full rounded-2xl" />
        <button type="button" onClick={closeZoom} aria-label="Tutup foto" className="absolute top-6 right-6 grid size-11 place-items-center rounded-full bg-white text-ink shadow"><X className="size-5" /></button>
      </dialog>
    </div>
  )
}

// Baris "• Nama: isi" di deskripsi ditampilkan sebagai tabel spesifikasi
function parseDescription(description) {
  const lines = (description ?? '').split('\n')
  const isSpec = (line) => /^• [^:]+: ./.test(line)

  return {
    text: lines.filter((line) => !isSpec(line) && line.trim() !== 'Spesifikasi:').join('\n').trim() || 'Belum ada deskripsi.',
    specs: lines.filter(isSpec).map((line) => line.slice(2).split(/: (.*)/)),
  }
}

function ProductSkeleton() {
  return (
    <div role="status" aria-label="Memuat produk" className="container-page pb-8 md:pt-4">
      <Skeleton className="mb-5 h-5 w-60 max-w-full" />
      <div className="grid gap-8 md:grid-cols-2 lg:gap-12">
        <Skeleton className="aspect-square rounded-3xl" />
        <div className="space-y-5">
          <Skeleton className="h-5 w-28" />
          <Skeleton className="h-20" />
          <Skeleton className="h-9 w-44" />
          <Skeleton className="h-12" />
          <Skeleton className="h-48" />
        </div>
      </div>
    </div>
  )
}
