import { MapPin, Plus, TicketPercent, Truck } from 'lucide-react'
import { useState } from 'react'
import { Navigate, useNavigate } from 'react-router'
import AddressForm from '../components/AddressForm'
import ErrorState from '../components/ErrorState'
import { PageLoader } from '../components/Spinner'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatRupiah } from '../lib/format'
import { useApi } from '../lib/useApi'

export default function Checkout() {
  const { cart, cartError, refreshCart } = useCart()
  const addresses = useApi('/addresses')
  const couriers = useApi('/couriers')

  const error = cartError ?? addresses.error ?? couriers.error
  if (error) {
    const retry = () => {
      if (cartError) refreshCart()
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
  if (cart.items.length === 0) return <Navigate to="/cart" replace />

  return <CheckoutForm cart={cart} refreshCart={refreshCart} savedAddresses={addresses.data.data} couriers={couriers.data.data} />
}

function CheckoutForm({ cart, refreshCart, savedAddresses, couriers }) {
  const toast = useToast()
  const navigate = useNavigate()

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
      const { data } = await api.post('/coupons/check', { code: couponCode })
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
      const { data } = await api.post('/checkout', { ...form, coupon_code: coupon?.code })
      toast.success(data.message)
      navigate(`/orders/${data.data.id}`, { replace: true })
      refreshCart() // keranjang sudah dikosongkan oleh backend
    } catch (error) {
      toast.error(errorMessage(error))
      setSubmitting(false)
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
              <h2 className="flex items-center gap-2 font-semibold"><MapPin className="size-5 text-indigo-600" /> Alamat Pengiriman</h2>
              {!showAddressForm && (
                <button onClick={() => setShowAddressForm(true)} className="flex items-center gap-1 text-sm font-semibold text-indigo-600">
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
                      form.address_id === address.id ? 'bg-indigo-50/50 ring-2 ring-indigo-600' : 'ring-slate-200 hover:ring-slate-300'
                    }`}
                  >
                    <input type="radio" checked={form.address_id === address.id} onChange={() => setForm({ ...form, address_id: address.id })} className="mt-1 accent-indigo-600" />
                    <div className="text-sm">
                      <p className="font-semibold">{address.label} · {address.recipient_name} <span className="font-normal text-slate-500">({address.phone})</span></p>
                      <p className="mt-1 text-slate-500">{address.full_text}</p>
                    </div>
                  </label>
                ))}
              </div>
            )}
          </section>

          {/* ========== KURIR ========== */}
          <section className="card p-6">
            <h2 className="mb-4 flex items-center gap-2 font-semibold"><Truck className="size-5 text-indigo-600" /> Pilih Kurir</h2>
            <div className="grid gap-3 sm:grid-cols-2">
              {couriers.map((item) => (
                <label
                  key={item.id}
                  className={`flex cursor-pointer items-center justify-between rounded-xl p-4 ring-1 transition ${
                    form.courier_id === item.id ? 'bg-indigo-50/50 ring-2 ring-indigo-600' : 'ring-slate-200 hover:ring-slate-300'
                  }`}
                >
                  <span className="flex items-center gap-3">
                    <input type="radio" checked={form.courier_id === item.id} onChange={() => setForm({ ...form, courier_id: item.id })} className="accent-indigo-600" />
                    <span className="text-sm">
                      <span className="block font-semibold">{item.name} {item.service}</span>
                      <span className="text-slate-500">Estimasi {item.estimate}</span>
                    </span>
                  </span>
                  <span className="text-sm font-semibold">{formatRupiah(item.cost)}</span>
                </label>
              ))}
            </div>
          </section>

          <section className="card p-6">
            <label className="label">Catatan untuk penjual (opsional)</label>
            <textarea value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} rows={2} className="input" placeholder="Contoh: warna hitam, packing kayu" />
          </section>
        </div>

        {/* ========== RINGKASAN ========== */}
        <aside className="card h-fit space-y-5 p-6 lg:sticky lg:top-24">
          <h2 className="font-semibold">Ringkasan Pesanan</h2>
          <ul className="space-y-3">
            {cart.items.map((item) => (
              <li key={item.id} className="flex items-center gap-3 text-sm">
                <img src={item.product.thumbnail_url} alt="" className="size-12 rounded-lg object-cover" />
                <span className="flex-1">
                  <span className="line-clamp-1 font-medium">{item.product.name}</span>
                  <span className="text-slate-500">{item.quantity} x {formatRupiah(item.product.price)}</span>
                </span>
              </li>
            ))}
          </ul>

          <div className="flex gap-2">
            <div className="relative flex-1">
              <TicketPercent className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
              <input value={couponCode} onChange={(e) => setCouponCode(e.target.value.toUpperCase())} placeholder="Kode kupon" className="input pl-9 uppercase" />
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
      <dt className="text-slate-500">{label}</dt>
      <dd className="font-semibold">{value}</dd>
    </div>
  )
}
