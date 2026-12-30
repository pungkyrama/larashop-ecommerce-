import { Minus, Plus, ShoppingCart, Trash2 } from 'lucide-react'
import { Link } from 'react-router'
import EmptyState from '../components/EmptyState'
import ErrorState from '../components/ErrorState'
import { PageLoader } from '../components/Spinner'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import { errorMessage, formatRupiah } from '../lib/format'

export default function Cart() {
  const { cart, cartError, refreshCart, updateItem, removeItem } = useCart()
  const toast = useToast()

  const changeQuantity = async (item, quantity) => {
    if (quantity < 1) return
    try {
      await updateItem(item.id, quantity)
    } catch (error) {
      toast.error(errorMessage(error))
    }
  }

  const remove = async (item) => {
    try {
      await removeItem(item.id)
    } catch (error) {
      toast.error(errorMessage(error))
    }
  }

  if (cartError) {
    return (
      <div className="container-page py-8">
        <ErrorState title="Keranjang gagal dimuat" error={cartError} onRetry={refreshCart} />
      </div>
    )
  }
  if (!cart) return <PageLoader />

  return (
    <div className="container-page py-8">
      <h1 className="mb-8 text-2xl font-bold tracking-tight sm:text-3xl">Keranjang Belanja</h1>

      {cart.items.length === 0 ? (
        <EmptyState
          icon={ShoppingCart}
          title="Keranjang masih kosong"
          description="Yuk, temukan produk favoritmu dan tambahkan ke keranjang."
          action={<Link to="/products" className="btn btn-primary">Mulai Belanja</Link>}
        />
      ) : (
        <div className="grid gap-8 lg:grid-cols-[1fr_360px]">
          <div className="card divide-y divide-slate-100">
            {cart.items.map((item) => (
              <div key={item.id} className="flex gap-4 p-5">
                <img src={item.product.thumbnail_url} alt="" className="size-24 rounded-xl object-cover" />
                <div className="flex flex-1 flex-col justify-between gap-3 sm:flex-row sm:items-center">
                  <div>
                    <Link to={`/products/${item.product.slug}`} className="font-semibold hover:text-indigo-600">{item.product.name}</Link>
                    <p className="text-sm text-slate-500">{formatRupiah(item.product.price)} · stok {item.product.stock}</p>
                  </div>
                  <div className="flex items-center gap-4">
                    <div className="flex items-center rounded-xl ring-1 ring-slate-200">
                      <button onClick={() => changeQuantity(item, item.quantity - 1)} className="p-2 text-slate-500 hover:text-indigo-600"><Minus className="size-4" /></button>
                      <span className="w-8 text-center text-sm font-semibold">{item.quantity}</span>
                      <button onClick={() => changeQuantity(item, item.quantity + 1)} className="p-2 text-slate-500 hover:text-indigo-600"><Plus className="size-4" /></button>
                    </div>
                    <p className="w-28 text-right font-semibold">{formatRupiah(item.subtotal)}</p>
                    <button onClick={() => remove(item)} className="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600"><Trash2 className="size-4" /></button>
                  </div>
                </div>
              </div>
            ))}
          </div>

          <div className="card h-fit space-y-4 p-6 lg:sticky lg:top-24">
            <h2 className="font-semibold">Ringkasan Belanja</h2>
            <div className="flex justify-between text-sm">
              <span className="text-slate-500">Total ({cart.total_quantity} barang)</span>
              <span className="font-semibold">{formatRupiah(cart.subtotal)}</span>
            </div>
            <Link to="/checkout" className="btn btn-primary w-full py-3">Lanjut ke Checkout</Link>
          </div>
        </div>
      )}
    </div>
  )
}
