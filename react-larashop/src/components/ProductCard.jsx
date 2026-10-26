import { Star } from 'lucide-react'
import { Link } from 'react-router'
import { formatRupiah } from '../lib/format'

export default function ProductCard({ product }) {
  return (
    <Link
      to={`/products/${product.slug}`}
      className="group card overflow-hidden transition hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-200/70"
    >
      <div className="relative aspect-square overflow-hidden bg-slate-100">
        <img
          src={product.thumbnail_url}
          alt={product.name}
          loading="lazy"
          className="size-full object-cover transition duration-500 group-hover:scale-105"
        />
        {product.stock === 0 && (
          <span className="absolute top-3 left-3 rounded-full bg-slate-900/80 px-2.5 py-1 text-xs font-medium text-white">Stok habis</span>
        )}
      </div>
      <div className="p-4">
        <p className="text-xs font-medium text-indigo-600">{product.category?.name}</p>
        <h3 className="mt-1 line-clamp-2 min-h-10 text-sm font-semibold text-slate-900">{product.name}</h3>
        <div className="mt-3 flex items-center justify-between">
          <p className="font-bold text-slate-900">{formatRupiah(product.price)}</p>
          <span className="flex items-center gap-1 text-xs text-slate-500">
            <Star className="size-3.5 fill-amber-400 text-amber-400" />
            {product.rating > 0 ? product.rating : 'Baru'}
          </span>
        </div>
      </div>
    </Link>
  )
}
