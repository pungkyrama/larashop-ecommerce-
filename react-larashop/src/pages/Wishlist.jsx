import { Heart } from 'lucide-react'
import { Link } from 'react-router'
import EmptyState from '../components/EmptyState'
import ErrorState from '../components/ErrorState'
import ProductCard from '../components/ProductCard'
import { ProductGridSkeleton } from '../components/Skeleton'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'

export default function Wishlist() {
  usePageTitle('Favorit saya')
  const { data, error, retry, setData } = useApi('/wishlist')

  const remove = (id) => setData((current) => ({ ...current, data: current.data.filter((item) => item.id !== id) }))

  return (
    <div className="container-page pt-2 pb-8 md:pt-4">
      <h1 className="section-title mb-6">Favorit saya</h1>
      {error && <ErrorState title="Favorit gagal dimuat" error={error} onRetry={retry} />}
      {!error && !data && <ProductGridSkeleton count={4} />}
      {data?.data.length === 0 && (
        <EmptyState icon={Heart} title="Belum ada favorit" description="Tekan ikon hati di produk untuk menyimpannya di sini." action={<Link to="/products" className="btn btn-primary">Lihat produk</Link>} />
      )}
      <div className="grid grid-cols-2 gap-x-4 gap-y-7 sm:gap-x-6 lg:grid-cols-4">
        {data?.data.map((product) => (
          <ProductCard key={product.id} product={{ ...product, is_wishlisted: true }} onWishlistChange={(active) => !active && remove(product.id)} />
        ))}
      </div>
    </div>
  )
}
