import { Heart, Minus, Plus, ShoppingCart } from 'lucide-react'
import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import ErrorState from '../components/ErrorState'
import ProductCard from '../components/ProductCard'
import ProductReviews from '../components/ProductReviews'
import Rating from '../components/Rating'
import { PageLoader } from '../components/Spinner'
import { useAuth } from '../context/AuthContext'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatRupiah } from '../lib/format'
import { useApi } from '../lib/useApi'
import NotFound from './NotFound'

export default function ProductDetail() {
  const { slug } = useParams()
  // Token sudah ikut di request pertama, jadi produk tidak perlu diambil lagi setelah data akun datang
  const { data, error, retry } = useApi(`/products/${slug}`)

  if (error?.response?.status === 404) return <NotFound />
  if (error) {
    return (
      <div className="container-page py-8">
        <ErrorState title="Produk gagal dimuat" error={error} onRetry={retry} />
      </div>
    )
  }
  if (!data) return <PageLoader />

  // key: jumlah dan gambar terpilih kembali ke awal saat pindah produk
  return <ProductView key={slug} slug={slug} product={data.data} related={data.related} canReview={data.can_review} />
}

function ProductView({ slug, product, related, canReview: initialCanReview }) {
  const { user } = useAuth()
  const { addToCart } = useCart()
  const toast = useToast()
  const navigate = useNavigate()

  const [wishlisted, setWishlisted] = useState(product.is_wishlisted)
  const [canReview, setCanReview] = useState(initialCanReview)
  const [activeImage, setActiveImage] = useState(product.thumbnail_url)
  const [quantity, setQuantity] = useState(1)
  const [adding, setAdding] = useState(false)

  // Arahkan ke login jika belum login, lalu kembali ke halaman ini
  const requireLogin = () => {
    if (user) return false
    navigate('/login', { state: { from: { pathname: `/products/${slug}` } } })
    return true
  }

  const handleAddToCart = async () => {
    if (requireLogin()) return
    setAdding(true)
    try {
      await addToCart(product.id, quantity)
    } catch (error) {
      toast.error(errorMessage(error))
    } finally {
      setAdding(false)
    }
  }

  const toggleWishlist = async () => {
    if (requireLogin()) return
    try {
      const { data } = await api.post(`/wishlist/${product.id}`)
      setWishlisted(data.is_wishlisted)
      toast.success(data.message)
    } catch (error) {
      toast.error(errorMessage(error))
    }
  }

  const gallery = [product.thumbnail_url, ...product.images.map((image) => image.url)]

  return (
    <div className="container-page space-y-12 py-8">
      <nav className="text-sm text-slate-500">
        <Link to="/products" className="hover:text-indigo-600">Produk</Link> /{' '}
        <Link to={`/products?category=${product.category.slug}`} className="hover:text-indigo-600">{product.category.name}</Link> /{' '}
        <span className="text-slate-700">{product.name}</span>
      </nav>

      <div className="grid gap-10 lg:grid-cols-2">
        {/* ========== GALERI ========== */}
        <div className="space-y-4">
          <div className="card overflow-hidden">
            <img src={activeImage} alt={product.name} className="aspect-square w-full object-cover" />
          </div>
          {gallery.length > 1 && (
            <div className="grid grid-cols-5 gap-3">
              {gallery.map((url) => (
                <button
                  key={url}
                  onClick={() => setActiveImage(url)}
                  className={`overflow-hidden rounded-xl ring-2 transition ${activeImage === url ? 'ring-indigo-600' : 'ring-transparent hover:ring-slate-300'}`}
                >
                  <img src={url} alt="" className="aspect-square w-full object-cover" />
                </button>
              ))}
            </div>
          )}
        </div>

        {/* ========== INFO PRODUK ========== */}
        <div className="space-y-6">
          <div>
            <p className="text-sm font-semibold text-indigo-600">{product.brand?.name ?? product.category.name}</p>
            <h1 className="mt-1 text-3xl font-bold tracking-tight">{product.name}</h1>
            <div className="mt-3 flex items-center gap-3 text-sm text-slate-500">
              <Rating value={product.rating} />
              <span>{product.rating > 0 ? `${product.rating} · ${product.reviews_count} ulasan` : 'Belum ada ulasan'}</span>
            </div>
          </div>

          <p className="text-3xl font-extrabold">{formatRupiah(product.price)}</p>

          <div className="flex flex-wrap gap-2">
            {product.tags.map((tag) => (
              <Link key={tag.id} to={`/products?tag=${tag.slug}`} className="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 hover:bg-indigo-50 hover:text-indigo-700">
                #{tag.name}
              </Link>
            ))}
          </div>

          <div className="card space-y-5 p-5">
            <div className="flex items-center justify-between text-sm">
              <span className="text-slate-500">Stok tersedia</span>
              <span className={`font-semibold ${product.stock > 0 ? 'text-emerald-600' : 'text-rose-600'}`}>
                {product.stock > 0 ? `${product.stock} pcs` : 'Habis'}
              </span>
            </div>

            <div className="flex items-center gap-3">
              <div className="flex items-center rounded-xl ring-1 ring-slate-200">
                <button onClick={() => setQuantity(Math.max(1, quantity - 1))} className="p-3 text-slate-600 hover:text-indigo-600">
                  <Minus className="size-4" />
                </button>
                <span className="w-10 text-center font-semibold">{quantity}</span>
                <button onClick={() => setQuantity(Math.min(product.stock, quantity + 1))} className="p-3 text-slate-600 hover:text-indigo-600">
                  <Plus className="size-4" />
                </button>
              </div>
              <button onClick={handleAddToCart} disabled={adding || product.stock === 0} className="btn btn-primary flex-1 py-3">
                <ShoppingCart className="size-5" /> {adding ? 'Menambahkan...' : 'Tambah ke Keranjang'}
              </button>
              <button
                onClick={toggleWishlist}
                className={`btn btn-secondary p-3 ${wishlisted ? 'text-rose-500' : ''}`}
                title="Wishlist"
              >
                <Heart className={`size-5 ${wishlisted ? 'fill-rose-500' : ''}`} />
              </button>
            </div>
          </div>

          <div>
            <h2 className="mb-2 font-semibold">Deskripsi</h2>
            <p className="text-sm leading-relaxed whitespace-pre-line text-slate-600">{product.description}</p>
          </div>
        </div>
      </div>

      <ProductReviews key={slug} slug={slug} canReview={canReview} onReviewed={() => setCanReview(false)} />

      {related.length > 0 && (
        <section>
          <h2 className="mb-5 text-xl font-bold tracking-tight">Produk Terkait</h2>
          <div className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
            {related.map((item) => (
              <ProductCard key={item.id} product={item} />
            ))}
          </div>
        </section>
      )}
    </div>
  )
}
