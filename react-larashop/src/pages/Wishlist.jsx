import { Heart, Trash2 } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import EmptyState from '../components/EmptyState'
import ProductCard from '../components/ProductCard'
import { PageLoader } from '../components/Spinner'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'

export default function Wishlist() {
  const toast = useToast()
  const [products, setProducts] = useState(null)

  useEffect(() => {
    api.get('/wishlist').then(({ data }) => setProducts(data.data))
  }, [])

  const remove = async (product) => {
    const { data } = await api.post(`/wishlist/${product.id}`) // toggle -> hapus
    setProducts((list) => list.filter((item) => item.id !== product.id))
    toast.success(data.message)
  }

  if (!products) return <PageLoader />

  return (
    <div className="container-page py-8">
      <h1 className="mb-8 text-2xl font-bold tracking-tight sm:text-3xl">Wishlist Saya</h1>
      {products.length === 0 ? (
        <EmptyState icon={Heart} title="Wishlist masih kosong" description="Simpan produk favoritmu agar mudah ditemukan nanti." action={<Link to="/products" className="btn btn-primary">Jelajahi Produk</Link>} />
      ) : (
        <div className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
          {products.map((product) => (
            <div key={product.id} className="space-y-2">
              <ProductCard product={product} />
              <button onClick={() => remove(product)} className="btn btn-danger w-full py-2">
                <Trash2 className="size-4" /> Hapus
              </button>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
