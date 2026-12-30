import { MapPin, Pencil, Plus, ShoppingCart, TicketPercent, Truck } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router'
import AddressForm from '../components/AddressForm'
import EmptyState from '../components/EmptyState'
import ErrorState from '../components/ErrorState'
import Input from '../components/Input'
import Notice from '../components/Notice'
import { Skeleton } from '../components/Skeleton'
import { PageLoader } from '../components/Spinner'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatNumber, formatRupiah, validationErrors } from '../lib/format'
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

  return <CheckoutLoader cart={cart} cartError={cartError} onRetry={refreshCart} onChanged={refreshCart} onOrdered={refreshCart} />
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

  const reload = () => setAttempt((count) => count + 1)
  const retry = () => {
    setState({ cart: null, error: null })
    reload()
  }

  const line = state.cart?.items[0]
  if (line?.issue) {
    // Stok kurang atau varian bermasalah masih bisa diperbaiki di halaman produknya
    const canFix = ['stock', 'variant'].includes(line.issue.code)

    return (
      <div className="container-page pt-2 pb-8 md:pt-4">
        <EmptyState
          icon={ShoppingCart}
          title={line.product?.name ?? 'Barang tidak ditemukan'}
          description={line.issue.message}
          action={<Link to={canFix ? `/products/${line.product.slug}` : '/products'} className="btn btn-primary">{canFix ? 'Ubah pilihan' : 'Lihat produk lain'}</Link>}
        />
      </div>
    )
  }

  return <CheckoutLoader cart={state.cart} cartError={state.error} onRetry={retry} onChanged={reload} direct={direct} />
}

function CheckoutLoader({ cart, cartError, onRetry, ...formProps }) {
  const addresses = useApi('/addresses')

  const error = cartError ?? addresses.error
  if (error) {
    const retry = () => {
      if (cartError) onRetry()
      if (addresses.error) addresses.retry()
    }
    return (
      <div className="container-page pt-2 pb-8 md:pt-4">
        <ErrorState title="Checkout gagal dimuat" error={error} onRetry={retry} />
      </div>
    )
  }

  if (!cart || !addresses.data) return <PageLoader />

  return <CheckoutForm cart={cart} savedAddresses={addresses.data.data} {...formProps} />
}

/**
 * onChanged = pesanan ditolak karena stok, harga, atau ongkir berubah, jadi isi pesanan perlu dibaca ulang.
 */
function CheckoutForm({ cart, direct, onOrdered, onChanged, savedAddresses }) {
  const toast = useToast()
  const navigate = useNavigate()

  // Jika jawaban server hilang di jalan, menekan tombol lagi mengembalikan pesanan yang sama, bukan membuat yang baru
  const [checkoutId] = useState(createId)
  const [addresses, setAddresses] = useState(savedAddresses)
  const [form, setForm] = useState({
    address_id: savedAddresses.find((address) => address.is_default)?.id ?? savedAddresses[0]?.id ?? null,
    courier_id: null, // null = belum memilih, jadi dipakai yang termurah
    notes: '',
  })
  const [editing, setEditing] = useState(savedAddresses.length === 0 ? 'new' : null) // null = tutup, 'new' = tambah, objek = ubah
  const [couponCode, setCouponCode] = useState('')
  const [coupon, setCoupon] = useState(null)
  const [submitting, setSubmitting] = useState(false)
  const [problem, setProblem] = useState(null)

  const quotes = useApi(form.address_id ? '/shipping/quotes' : null, { address_id: form.address_id, direct })
  const shipping = quotes.data?.data
  const option = form.courier_id ? shipping?.options.find((item) => item.courier_id === form.courier_id) : shipping?.options[0]

  const discount = coupon?.discount ?? 0
  const total = option ? cart.subtotal - discount + option.cost : null

  // Alasan pesanan belum bisa dibuat. Ongkir yang belum diketahui tidak pernah dianggap nol.
  const blocker = [
    [editing, 'Simpan alamat dulu.'],
    [quotes.error, 'Ongkir belum diketahui.'],
    [!shipping, 'Menghitung ongkir...'],
    [shipping?.options.length === 0, 'Belum ada kurir yang melayani alamat ini.'],
    [!option, 'Pilih kurir dulu.'],
  ].find(([isBlocking]) => isBlocking)?.[1]

  const checkCoupon = async (code) => {
    try {
      const { data } = await api.post('/coupons/check', { code, direct })
      setCoupon(data.data)
      return data.message
    } catch (error) {
      setCoupon(null)
      toast.error(errorMessage(error))
    }
  }

  const applyCoupon = async () => {
    const message = await checkCoupon(couponCode)
    if (message) toast.success(message)
  }

  const handleAddressSaved = (address) => {
    const isEdited = addresses.some((item) => item.id === address.id)
    setAddresses((list) => (isEdited ? list.map((item) => (item.id === address.id ? address : item)) : [address, ...list]))
    setForm({ ...form, address_id: address.id })
    setEditing(null)
    if (address.id === form.address_id) quotes.retry() // provinsinya bisa berubah
  }

  const placeOrder = async () => {
    setSubmitting(true)
    setProblem(null)
    try {
      const { data } = await api.post('/checkout', {
        ...form, courier_id: option.courier_id, coupon_code: coupon?.code, checkout_id: checkoutId, total, direct,
      })
      toast.success(data.message)
      navigate(`/orders/${data.data.id}`, { replace: true })
      onOrdered?.() // barang yang dipesan sudah dikeluarkan dari keranjang oleh backend
    } catch (error) {
      setProblem(errorMessage(error))
      setSubmitting(false)

      const refused = validationErrors(error)
      if (refused.coupon_code) setCoupon(null)
      if (refused.cart || refused.total || refused.courier_id || refused.address_id) {
        onChanged()
        quotes.retry()
        if (coupon) checkCoupon(coupon.code)
      }
    }
  }

  return (
    <div className="container-page pt-2 pb-8 md:pt-4">
      <h1 className="section-title mb-8">Checkout</h1>

      <div className="grid gap-8 lg:grid-cols-[1fr_380px]">
        <div className="min-w-0 space-y-6">
          {/* ========== ALAMAT ========== */}
          <section className="card p-6">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-x-4">
              <h2 className="flex items-center gap-2 font-semibold"><MapPin className="size-5 text-brand" /> Alamat Pengiriman</h2>
              {!editing && (
                <div className="flex gap-4 text-sm font-semibold text-brand">
                  <button type="button" onClick={() => setEditing(addresses.find((address) => address.id === form.address_id))} className="flex min-h-11 items-center gap-1 hover:underline">
                    <Pencil className="size-4" /> Ubah
                  </button>
                  <button type="button" onClick={() => setEditing('new')} className="flex min-h-11 items-center gap-1 hover:underline">
                    <Plus className="size-4" /> Alamat Baru
                  </button>
                </div>
              )}
            </div>

            {editing ? (
              <AddressForm address={editing === 'new' ? null : editing} onSaved={handleAddressSaved} onCancel={addresses.length ? () => setEditing(null) : null} />
            ) : (
              <div className="grid gap-3">
                {addresses.map((address) => (
                  <Choice key={address.id} name="address" checked={form.address_id === address.id} onChange={() => setForm({ ...form, address_id: address.id })}>
                    <span className="block font-semibold">{address.label} · {address.recipient_name} <span className="font-normal text-ink/70">({address.phone})</span></span>
                    <span className="mt-1 block text-ink/70">{address.full_text}</span>
                  </Choice>
                ))}
              </div>
            )}
          </section>

          {/* ========== KURIR ========== */}
          <section className="card p-6">
            <h2 className="mb-4 flex items-center gap-2 font-semibold"><Truck className="size-5 text-brand" /> Pilih Kurir</h2>
            <ShippingOptions
              quotes={quotes}
              hasAddress={Boolean(form.address_id)}
              selectedId={option?.courier_id}
              onSelect={(courierId) => setForm({ ...form, courier_id: courierId })}
              onEditAddress={editing ? null : () => setEditing(addresses.find((address) => address.id === form.address_id))}
            />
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
            {discount > 0 && <Row label="Diskon" value={`-${formatRupiah(discount)}`} className="text-emerald-700" />}
            <Row label={shipping ? `Ongkos kirim (${shipping.kilograms} kg)` : 'Ongkos kirim'} value={option ? formatRupiah(option.cost) : '-'} />
            <Row label="Total Bayar" value={option ? formatRupiah(total) : '-'} className="border-t border-slate-100 pt-3 text-base font-bold" />
          </dl>

          {problem && <Notice tone="error">{problem}</Notice>}
          <div>
            <button type="button" onClick={placeOrder} disabled={submitting || Boolean(blocker)} aria-describedby={blocker ? 'checkout-blocker' : undefined} className="btn btn-primary w-full py-3">
              {submitting ? 'Memproses...' : 'Buat Pesanan'}
            </button>
            {blocker && <p id="checkout-blocker" className="mt-2 text-center text-sm text-ink/70">{blocker}</p>}
          </div>
        </aside>
      </div>
    </div>
  )
}

function ShippingOptions({ quotes, hasAddress, selectedId, onSelect, onEditAddress }) {
  if (!hasAddress) return <p className="text-sm text-ink/70">Isi alamat dulu untuk melihat ongkir.</p>

  if (quotes.error) {
    const addressProblem = validationErrors(quotes.error).address_id?.[0]

    return (
      <Notice tone="error">
        <p>{addressProblem ?? `Ongkir gagal dihitung. ${errorMessage(quotes.error)}`}</p>
        {addressProblem
          ? onEditAddress && <button type="button" onClick={onEditAddress} className="btn btn-secondary mt-3">Ubah alamat</button>
          : <button type="button" onClick={quotes.retry} className="btn btn-secondary mt-3">Coba lagi</button>}
      </Notice>
    )
  }

  if (!quotes.data) {
    return (
      <div role="status" aria-label="Menghitung ongkir" className="grid gap-3 sm:grid-cols-2">
        {[1, 2, 3, 4].map((key) => <Skeleton key={key} className="h-18" />)}
      </div>
    )
  }

  const { origin, zone, weight, kilograms, options } = quotes.data.data

  return (
    <div className="space-y-4">
      <p className="text-sm text-ink/70">Dari {origin} · {zone} · {formatNumber(weight)} gram, dihitung {kilograms} kg</p>
      {options.length === 0 && <Notice>Belum ada kurir yang melayani alamat ini. Pilih alamat lain.</Notice>}
      {options.length > 0 && !selectedId && <Notice>Kurir yang tadi Anda pilih tidak melayani alamat ini. Pilih kurir lain.</Notice>}
      <div className="grid gap-3 sm:grid-cols-2">
        {options.map((item) => (
          <Choice key={item.courier_id} name="courier" checked={selectedId === item.courier_id} onChange={() => onSelect(item.courier_id)}>
            <span className="flex flex-wrap justify-between gap-x-3 font-semibold"><span>{item.name}</span> <span>{formatRupiah(item.cost)}</span></span>
            <span className="text-ink/70">Estimasi {item.estimate}</span>
          </Choice>
        ))}
      </div>
      {options.length > 0 && <p className="text-xs text-ink/70">Tarif ini contoh untuk portofolio, bukan tarif resmi kurir.</p>}
    </div>
  )
}

function Choice({ name, checked, onChange, children }) {
  return (
    <label className={`flex cursor-pointer gap-3 rounded-xl p-4 text-sm ring-1 transition ${checked ? 'bg-brand/5 ring-2 ring-brand' : 'ring-ink/15 hover:ring-ink/30'}`}>
      <input type="radio" name={name} checked={checked} onChange={onChange} className="mt-1 shrink-0 accent-brand" />
      <span className="min-w-0 flex-1">{children}</span>
    </label>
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
