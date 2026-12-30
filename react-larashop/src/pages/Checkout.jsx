import { MapPin, Plus, ShoppingCart, TicketPercent, Truck } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router'
import AddressForm from '../components/AddressForm'
import EmptyState from '../components/EmptyState'
import ErrorState from '../components/ErrorState'
import Input from '../components/Input'
import { PageLoader } from '../components/Spinner'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatRupiah } from '../lib/format'
import { createId } from '../lib/id'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'

export default function Checkout() {
  // Beli Langsung: /checkout?product=ID&variant=ID&quantity=JUMLAH. Pilihannya ada di URL, jadi tetap ada setelah login.
  const [searchParams] = useSearchParams()
  usePageTitle('Checkout')
  const productId = Number(searchParams.get('product'))
  const variantId = Number(searchParams.get('variant'))
  const quantity = Number(searchParams.get('quantity') ?? 1)
  const isDirect = Number.isInteger(productId) && productId > 0

  return isDirect ? (
    <DirectCheckout
      key={searchParams.toString()}
      productId={productId}
      variantId={Number.isInteger(variantId) && variantId > 0 ? variantId : null}
      quantity={Number.isInteger(quantity) && quantity > 0 ? quantity : 1}
    />
  ) : (
    <CartCheckout />
  )
}

function CartCheckout() {
  const { cart, cartError, refreshCart } = useCart()

  if (cart && (cart.items.length === 0 || cart.items.some((item) => item.issue))) return <Navigate to="/cart" replace />

  return <CheckoutLoader cart={cart} cartError={cartError} onRetry={refreshCart} onOrdered={refreshCart} />
}

function DirectCheckout({ productId, variantId, quantity }) {
  const [state, setState] = useState({ cart: null, error: null })
  const [attempt, setAttempt] = useState(0)
  const direct = { product_id: productId, variant_id: variantId, quantity }

  useEffect(() => {
    const controller = new AbortController()
    api
      .post('/cart/preview', { items: [{ product_id: productId, variant_id: variantId, quantity }] }, { signal: controller.signal, timeout: 20000 })
      .then(({ data }) => setState({ cart: data.data, error: null }))
      .catch((error) => {
        if (!controller.signal.aborted) setState({ cart: null, error })
      })
    return () => controller.abort()
  }, [productId, variantId, quantity, attempt])

  const retry = () => {
    setState({ cart: null, error: null })
    setAttempt((count) => count + 1)
  }

  const line = state.cart?.items[0]
  if (line?.issue) {
    // Stok kurang atau varian bermasalah masih bisa diperbaiki di halaman produknya
    const canFix = ['stock', 'variant'].includes(line.issue.code)

    return (
      <div className="container-page py-8">
        <EmptyState
          icon={ShoppingCart}
          title={line.product?.name ?? 'Barang tidak ditemukan'}
          description={line.issue.message}
          action={<Link to={canFix ? `/products/${line.product.slug}` : '/products'} className="btn btn-primary">{canFix ? 'Ubah pilihan' : 'Lihat produk lain'}</Link>}
        />
      </div>
    )
  }

  return <CheckoutLoader cart={state.cart} cartError={state.error} onRetry={retry} direct={direct} />
}

function CheckoutLoader({ cart, cartError, onRetry, direct, onOrdered }) {
  const addresses = useApi('/addresses')
  const couriers = useApi('/couriers')

  const error = cartError ?? addresses.error ?? couriers.error
  if (error) {
    const retry = () => {
      if (cartError) onRetry()
      if (addresses.error) addresses.retry()
      if (couriers.error) couriers.retry()
    }
    return (
      <div className="container-page py-8">
        <ErrorState title="Checkout gagal dimuat" error={error} onRetry={retry} />
      </div>
    )
  }

  if (!cart || !addresses.data || !couriers.data) return <PageLoader />

  return <CheckoutForm cart={cart} direct={direct} onOrdered={onOrdered} savedAddresses={addresses.data.data} couriers={couriers.data.data} />
}

function CheckoutForm({ cart, direct, onOrdered, savedAddresses, couriers }) {
  const toast = useToast()
  const navigate = useNavigate()

  // Jika jawaban server hilang di jalan, menekan tombol lagi mengembalikan pesanan yang sama, bukan membuat yang baru
  const [checkoutId] = useState(createId)
  const [addresses, setAddresses] = useState(savedAddresses)
  const [form, setForm] = useState({
    address_id: savedAddresses.find((address) => address.is_default)?.id ?? savedAddresses[0]?.id ?? null,
    courier_id: couriers[0]?.id ?? null,
    notes: '',
  })
  const [showAddressForm, setShowAddressForm] = useState(savedAddresses.length === 0)
  const [couponCode, setCouponCode] = useState('')
  const [coupon, setCoupon] = useState(null)
  const [submitting, setSubmitting] = useState(false)

  const courier = couriers.find((item) => item.id === form.courier_id)
  const discount = coupon?.discount ?? 0
  const total = cart.subtotal - discount + (courier?.cost ?? 0)

  const applyCoupon = async () => {
    try {
      const { data } = await api.post('/coupons/check', { code: couponCode, direct })
      setCoupon(data.data)
      toast.success(data.message)
    } catch (error) {
      setCoupon(null)
      toast.error(errorMessage(error))
    }
  }

  const handleAddressSaved = (address) => {
    setAddresses((list) => [address, ...list])
    setForm({ ...form, address_id: address.id })
    setShowAddressForm(false)
  }

  const placeOrder = async () => {
    setSubmitting(true)
    try {
      const { data } = await api.post('/checkout', { ...form, coupon_code: coupon?.code, checkout_id: checkoutId, direct })
      toast.success(data.message)
      navigate(`/orders/${data.data.id}`, { replace: true })
      onOrdered?.() // barang yang dipesan sudah dikeluarkan dari keranjang oleh backend
    } catch (error) {
      toast.error(errorMessage(error))
      setSubmitting(false)
      if (error.response?.data?.errors?.cart) onOrdered?.() // stok berubah, tampilkan keadaan keranjang terbaru
    }
  }

  return (
    <div className="container-page py-8">
      <h1 className="mb-8 text-2xl font-bold tracking-tight sm:text-3xl">Checkout</h1>

      <div className="grid gap-8 lg:grid-cols-[1fr_380px]">
        <div className="space-y-6">
          {/* ========== ALAMAT ========== */}
          <section className="card p-6">
            <div className="mb-4 flex items-center justify-between">
              <h2 className="flex items-center gap-2 font-semibold"><MapPin className="size-5 text-brand" /> Alamat Pengiriman</h2>
              {!showAddressForm && (
                <button onClick={() => setShowAddressForm(true)} className="flex items-center gap-1 text-sm font-semibold text-brand">
                  <Plus className="size-4" /> Alamat Baru
                </button>
              )}
            </div>

            {showAddressForm ? (
              <AddressForm onSaved={handleAddressSaved} onCancel={addresses.length ? () => setShowAddressForm(false) : null} />
            ) : (
              <div className="grid gap-3">
                {addresses.map((address) => (
                  <label
                    key={address.id}
                    className={`flex cursor-pointer gap-3 rounded-xl p-4 ring-1 transition ${
                      form.address_id === address.id ? 'bg-brand/5 ring-2 ring-brand' : 'ring-slate-200 hover:ring-slate-300'
                    }`}
                  >
                    <input type="radio" checked={form.address_id === address.id} onChange={() => setForm({ ...form, address_id: address.id })} className="mt-1 accent-brand" />
                    <div className="text-sm">
                      <p className="font-semibold">{address.label} · {address.recipient_name} <span className="font-normal text-slate-600">({address.phone})</span></p>
                      <p className="mt-1 text-slate-600">{address.full_text}</p>
                    </div>
                  </label>
                ))}
              </div>
            )}
          </section>

          {/* ========== KURIR ========== */}
          <section className="card p-6">
            <h2 className="mb-4 flex items-center gap-2 font-semibold"><Truck className="size-5 text-brand" /> Pilih Kurir</h2>
            <div className="grid gap-3 sm:grid-cols-2">
              {couriers.map((item) => (
                <label
                  key={item.id}
                  className={`flex cursor-pointer items-center justify-between rounded-xl p-4 ring-1 transition ${
                    form.courier_id === item.id ? 'bg-brand/5 ring-2 ring-brand' : 'ring-slate-200 hover:ring-slate-300'
                  }`}
                >
                  <span className="flex items-center gap-3">
                    <input type="radio" checked={form.courier_id === item.id} onChange={() => setForm({ ...form, courier_id: item.id })} className="accent-brand" />
                    <span className="text-sm">
                      <span className="block font-semibold">{item.name} {item.service}</span>
                      <span className="text-slate-600">Estimasi {item.estimate}</span>
                    </span>
                  </span>
                  <span className="text-sm font-semibold">{formatRupiah(item.cost)}</span>
                </label>
              ))}
            </div>
          </section>

          <section className="card p-6">
            <Input as="textarea" label="Catatan untuk penjual (opsional)" value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} rows={2} maxLength={500} placeholder="Contoh: packing kayu" />
          </section>
        </div>

        {/* ========== RINGKASAN ========== */}
        <aside className="card h-fit space-y-5 p-6 lg:sticky lg:top-28">
          <h2 className="font-semibold">Ringkasan Pesanan</h2>
          <ul className="space-y-3">
            {cart.items.map((item) => (
              <li key={item.id} className="flex items-center gap-3 text-sm">
                <img src={item.thumbnail_url} alt="" className="size-12 rounded-lg object-cover" />
                <span className="flex-1">
                  <span className="line-clamp-1 font-medium">{item.product.name}</span>
                  {item.variant_label && <span className="block text-slate-700">{item.variant_label}</span>}
                  <span className="text-slate-600">{item.quantity} x {formatRupiah(item.price)}</span>
                </span>
              </li>
            ))}
          </ul>

          <div className="flex gap-2">
            <div className="relative flex-1">
              <TicketPercent className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
              <input aria-label="Kode kupon" value={couponCode} onChange={(e) => setCouponCode(e.target.value.toUpperCase())} placeholder="Kode kupon" className="input pl-9 uppercase" />
            </div>
            <button onClick={applyCoupon} disabled={!couponCode} className="btn btn-secondary">Pakai</button>
          </div>
          {coupon && (
            <p className="rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">
              Kupon <b>{coupon.code}</b> aktif. {coupon.description}
            </p>
          )}

          <dl className="space-y-2 border-t border-slate-100 pt-4 text-sm">
            <Row label="Subtotal" value={formatRupiah(cart.subtotal)} />
            {discount > 0 && <Row label="Diskon" value={`-${formatRupiah(discount)}`} className="text-emerald-600" />}
            <Row label="Ongkos kirim" value={formatRupiah(courier?.cost ?? 0)} />
            <Row label="Total Bayar" value={formatRupiah(total)} className="border-t border-slate-100 pt-3 text-base font-bold" />
          </dl>

          <button onClick={placeOrder} disabled={submitting || !form.address_id || !form.courier_id} className="btn btn-primary w-full py-3">
            {submitting ? 'Memproses...' : 'Buat Pesanan'}
          </button>
        </aside>
      </div>
    </div>
  )
}

function Row({ label, value, className = '' }) {
  return (
    <div className={`flex justify-between ${className}`}>
      <dt className="text-slate-600">{label}</dt>
      <dd className="font-semibold">{value}</dd>
    </div>
  )
}
