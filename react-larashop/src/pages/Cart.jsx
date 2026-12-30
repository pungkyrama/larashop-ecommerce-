import { Minus, Plus, ShoppingCart, Trash2 } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import EmptyState from '../components/EmptyState'
import ErrorState from '../components/ErrorState'
import Notice from '../components/Notice'
import { PageLoader } from '../components/Spinner'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import { errorMessage, formatRupiah } from '../lib/format'
import { lineKey } from '../lib/guestCart'
import { usePageTitle } from '../lib/usePageTitle'

export default function Cart() {
  const { cart, cartError, isGuestCart, mergeError, conflicts, refreshCart } = useCart()
  usePageTitle('Keranjang Belanja')

  // Rincian keranjang tamu baru diminta ke server saat halaman ini dibuka
  const needsDetails = isGuestCart && cart !== null && cart.items === null
  useEffect(() => {
    if (needsDetails) refreshCart()
  }, [needsDetails, refreshCart])

  if (cartError) {
    return (
      <div className="container-page pt-2 pb-8 md:pt-4">
        <ErrorState title="Keranjang gagal dimuat" error={cartError} onRetry={refreshCart} />
      </div>
    )
  }
  if (!cart?.items) return <PageLoader />

  const hasIssue = cart.items.some((item) => item.issue)

  return (
    <div className="container-page pt-2 pb-8 md:pt-4">
      <h1 className="section-title mb-8">Keranjang Belanja</h1>

      {mergeError && (
        <Notice className="mb-6 flex flex-wrap items-center justify-between gap-3">
          <span>Barang yang Anda pilih sebelum masuk belum digabung. {errorMessage(mergeError)}</span>
          <button type="button" onClick={refreshCart} className="btn btn-secondary">Coba gabungkan lagi</button>
        </Notice>
      )}
      {conflicts.length > 0 && <Conflicts conflicts={conflicts} />}

      {cart.items.length === 0 ? (
        <EmptyState
          icon={ShoppingCart}
          title="Keranjang masih kosong"
          description="Yuk, temukan produk favoritmu dan tambahkan ke keranjang."
          action={<Link to="/products" className="btn btn-primary">Mulai Belanja</Link>}
        />
      ) : (
        <div className="grid gap-8 lg:grid-cols-[1fr_360px]">
          <ul className="card h-fit divide-y divide-slate-100">
            {cart.items.map((item) => <CartLine key={item.id} item={item} />)}
          </ul>

          <div className="card h-fit space-y-4 p-6 lg:sticky lg:top-28">
            <h2 className="font-semibold">Ringkasan Belanja</h2>
            <div className="flex justify-between text-sm">
              <span className="text-slate-600">Total ({cart.total_quantity} barang)</span>
              <span className="font-semibold">{formatRupiah(cart.subtotal)}</span>
            </div>
            {hasIssue ? (
              <>
                <p className="text-sm text-amber-900">Perbaiki barang yang bertanda sebelum melanjutkan.</p>
                <button type="button" disabled className="btn btn-primary w-full py-3">Lanjut ke Checkout</button>
              </>
            ) : (
              <Link to="/checkout" className="btn btn-primary w-full py-3">Lanjut ke Checkout</Link>
            )}
            {isGuestCart && <p className="text-sm text-slate-600">Anda akan diminta masuk atau daftar saat checkout. Isi keranjang tetap tersimpan.</p>}
          </div>
        </div>
      )}
    </div>
  )
}

function CartLine({ item }) {
  const { updateItem, removeItem } = useCart()
  const toast = useToast()
  const [busy, setBusy] = useState(false)
  const { product, issue } = item
  const name = product?.name ?? 'Barang tidak ditemukan'
  const fullName = item.variant_label ? `${name}, ${item.variant_label}` : name
  const stepClass = 'grid size-11 place-items-center rounded-xl text-slate-600 hover:text-brand disabled:cursor-not-allowed disabled:text-slate-300 focus-visible:outline-2 focus-visible:outline-brand'

  const run = async (action) => {
    setBusy(true)
    try {
      await action()
    } catch (error) {
      toast.error(errorMessage(error))
    } finally {
      setBusy(false)
    }
  }

  return (
    <li className="flex gap-4 p-4 sm:p-5">
      {product ? (
        <img src={item.thumbnail_url} alt="" width="96" height="96" className={`size-20 shrink-0 rounded-xl object-cover sm:size-24 ${issue ? 'opacity-60' : ''}`} />
      ) : (
        <span className="grid size-20 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500 sm:size-24"><ShoppingCart className="size-6" /></span>
      )}
      <div className="flex min-w-0 flex-1 flex-col justify-between gap-3 xl:flex-row xl:items-center">
        <div className="min-w-0">
          {product && issue?.code !== 'inactive' ? (
            <Link to={`/products/${product.slug}`} className="font-semibold hover:text-brand">{name}</Link>
          ) : (
            <p className="font-semibold">{name}</p>
          )}
          {item.variant_label && <p className="text-sm text-slate-700">{item.variant_label}</p>}
          {product && issue?.code !== 'variant' && <p className="text-sm text-slate-600">{formatRupiah(item.price)}</p>}
          {issue && (
            <p className="mt-1 flex flex-wrap items-center gap-x-3 text-sm font-medium text-amber-900">
              {issue.message}
              {issue.code === 'stock' && item.stock > 0 && (
                <button type="button" disabled={busy} onClick={() => run(() => updateItem(item, item.stock))} className="min-h-11 font-semibold underline underline-offset-2">
                  Ubah menjadi {item.stock}
                </button>
              )}
              {issue.code === 'variant' && (
                <Link to={`/products/${product.slug}`} className="inline-flex min-h-11 items-center font-semibold underline underline-offset-2">Pilih varian</Link>
              )}
            </p>
          )}
        </div>
        <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
          <div className="flex items-center rounded-xl ring-1 ring-slate-200">
            <button type="button" aria-label={`Kurangi ${fullName}`} disabled={busy || item.quantity <= 1} onClick={() => run(() => updateItem(item, item.quantity - 1))} className={stepClass}><Minus className="size-4" /></button>
            <span aria-live="polite" className="min-w-8 text-center text-sm font-semibold">{item.quantity}</span>
            <button type="button" aria-label={`Tambah ${fullName}`} disabled={busy || ['missing', 'inactive', 'variant'].includes(issue?.code) || item.quantity >= item.stock} onClick={() => run(() => updateItem(item, item.quantity + 1))} className={stepClass}><Plus className="size-4" /></button>
          </div>
          <p className="font-semibold max-sm:order-first max-sm:w-full xl:w-28 xl:text-right">{formatRupiah(item.subtotal)}</p>
          <button type="button" aria-label={`Hapus ${fullName}`} disabled={busy} onClick={() => run(() => removeItem(item.id))} className="ml-auto grid size-11 place-items-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-brand xl:ml-0"><Trash2 className="size-4" /></button>
        </div>
      </div>
    </li>
  )
}

// Barang pilihan tamu atau dari pesanan lama yang tidak bisa ditambahkan utuh. Pembeli yang memutuskan, bukan sistem.
function Conflicts({ conflicts }) {
  const { acceptAvailable, dismissConflict } = useCart()
  const toast = useToast()
  const [busy, setBusy] = useState(false)

  const accept = async (conflict) => {
    setBusy(true)
    try {
      await acceptAvailable(conflict)
    } catch (error) {
      toast.error(errorMessage(error))
    } finally {
      setBusy(false)
    }
  }

  return (
    <Notice className="mb-6">
      <h2 className="font-semibold">Barang yang belum masuk keranjang</h2>
      <p className="mt-1">Jumlah yang Anda pilih sebelum masuk atau dari pesanan lama tidak bisa ditambahkan utuh.</p>
      <ul className="mt-3 divide-y divide-amber-600/20">
        {conflicts.map((conflict) => {
          const canUseRest = conflict.reason === 'stock' && conflict.available > conflict.in_cart

          return (
            <li key={`${lineKey(conflict)}-${conflict.name}`} className="flex flex-wrap items-center justify-between gap-3 py-3">
              <div className="min-w-0">
                <p className="font-semibold">{conflict.name ?? 'Barang yang sudah dihapus dari toko'}{conflict.variant_label && ` (${conflict.variant_label})`}</p>
                <p>
                  Anda memilih {conflict.requested}
                  {conflict.in_cart > 0 && `, di keranjang sudah ada ${conflict.in_cart}`}.{' '}
                  {conflict.reason === 'stock' && (conflict.available > 0 ? `Stok hanya ${conflict.available}.` : 'Stoknya habis.')}
                  {conflict.reason === 'variant' && 'Pilih lagi variannya di halaman produk.'}
                  {['missing', 'inactive'].includes(conflict.reason) && 'Barang ini tidak dijual lagi.'}
                </p>
              </div>
              <div className="flex flex-wrap gap-2">
                {conflict.reason === 'variant' && <Link to={`/products/${conflict.slug}`} className="btn btn-primary">Pilih varian</Link>}
                {canUseRest && <button type="button" disabled={busy} onClick={() => accept(conflict)} className="btn btn-primary">Jadikan {conflict.available}</button>}
                <button type="button" disabled={busy} onClick={() => dismissConflict(conflict)} className="btn btn-secondary">{canUseRest ? 'Lewati' : 'Mengerti'}</button>
              </div>
            </li>
          )
        })}
      </ul>
    </Notice>
  )
}
