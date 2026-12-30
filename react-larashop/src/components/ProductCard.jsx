import { Plus, Star } from 'lucide-react'
import { Link } from 'react-router'
import { formatNumber, formatRupiah } from '../lib/format'
import { useAddToCart } from '../lib/useAddToCart'
import WishlistButton from './WishlistButton'

export default function ProductCard({ product, onWishlistChange }) {
  const { adding, add } = useAddToCart()
  const soldOut = product.stock === 0

  return (
    <article className="group relative">
      <div className="relative aspect-square overflow-hidden rounded-2xl bg-white">
        <img
          src={product.thumbnail_url}
          alt=""
          width="800"
          height="800"
          loading="lazy"
          className={`size-full object-cover transition duration-300 group-hover:scale-103 ${soldOut ? 'opacity-60' : ''}`}
        />
        {soldOut && <span className="absolute bottom-3 left-3 rounded-full bg-ink px-2.5 py-1 text-xs font-medium text-white">Stok habis</span>}
        <WishlistButton product={product} onChange={onWishlistChange} className="absolute top-2 right-2 z-10 bg-white text-ink shadow-sm hover:bg-ivory" />
        {!soldOut && (
          <button
            type="button"
            onClick={() => add(product.id)}
            disabled={adding}
            aria-label={`Tambah ke keranjang: ${product.name}`}
            className="absolute right-2 bottom-2 z-10 grid size-11 place-items-center rounded-full bg-brand text-white shadow-sm transition hover:bg-brand/90 disabled:opacity-60"
          >
            <Plus className="size-5" />
          </button>
        )}
      </div>
      <div className="px-1 pt-3">
        <p className="truncate text-xs text-ink/70">{product.category?.name}</p>
        <h3 className="mt-0.5 line-clamp-2 min-h-10 text-sm font-semibold">
          {/* Area klik tautan diperluas ke seluruh kartu */}
          <Link to={`/products/${product.slug}`} className="outline-none after:absolute after:inset-0 after:rounded-2xl focus-visible:after:outline-2 focus-visible:after:outline-offset-2 focus-visible:after:outline-brand">
            {product.name}
          </Link>
        </h3>
        <div className="mt-1.5 flex flex-wrap items-center justify-between gap-x-2">
          <p className="font-bold">{formatRupiah(product.price)}</p>
          {product.reviews_count > 0 && (
            <p className="flex items-center gap-1 text-xs text-ink/70">
              <Star className="size-3.5 fill-amber-400 text-amber-400" aria-hidden="true" />
              <span>
                <span className="sr-only">Rating </span>
                {formatNumber(product.rating)} ({product.reviews_count}<span className="sr-only"> ulasan</span>)
              </span>
            </p>
          )}
        </div>
      </div>
    </article>
  )
}
