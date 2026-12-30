import { X } from 'lucide-react'
import { useEffect, useId, useRef, useState } from 'react'
import { Link } from 'react-router'
import { useCart } from '../context/CartContext'
import { errorMessage } from '../lib/format'
import { useApi } from '../lib/useApi'
import { usePurchase } from '../lib/usePurchase'
import ErrorState from './ErrorState'
import QuantityStepper from './QuantityStepper'
import { Skeleton } from './Skeleton'
import VariantPicker from './VariantPicker'

export default function QuickAddDialog({ product, onClose }) {
  const { data, error, retry } = useApi(`/products/${product.slug}`)
  const dialogRef = useRef(null)
  const titleId = useId()
  const close = () => dialogRef.current.close() // fokus kembali ke tombol yang membukanya

  useEffect(() => {
    dialogRef.current.showModal()
  }, [])

  return (
    <dialog ref={dialogRef} aria-labelledby={titleId} onClose={onClose} onClick={(event) => event.target === event.currentTarget && close()} className="sheet">
      <div className="flex max-h-[85dvh] flex-col">
        <div className="flex items-center justify-between gap-3 border-b border-ink/10 py-2 pr-2 pl-5">
          <h2 id={titleId} className="min-w-0 truncate font-semibold">{product.name}</h2>
          <button type="button" onClick={close} aria-label="Tutup pilihan" className="grid size-11 shrink-0 place-items-center rounded-full hover:bg-brand/8"><X className="size-5" /></button>
        </div>
        {error && <ErrorState title="Pilihan gagal dimuat" error={error} onRetry={retry} className="py-10" />}
        {!data && !error && (
          <div role="status" aria-label="Memuat pilihan" className="space-y-4 p-5">
            <Skeleton className="h-28" />
            <Skeleton className="h-11 w-60" />
            <Skeleton className="h-12" />
          </div>
        )}
        {data && <QuickAddForm product={data.data} onAdded={close} />}
      </div>
    </dialog>
  )
}

function QuickAddForm({ product, onAdded }) {
  const { addToCart } = useCart()
  const purchase = usePurchase(product)
  const { variant, quantity, soldOut } = purchase
  const [adding, setAdding] = useState(false)
  const [error, setError] = useState(null)

  // Pesan gagal ditulis di sini, karena toast tertutup oleh dialog
  const submit = async () => {
    if (!purchase.confirmChoice()) return
    setAdding(true)
    setError(null)
    try {
      await addToCart(product.id, quantity, variant?.id)
      onAdded()
    } catch (failure) {
      setError(errorMessage(failure))
      setAdding(false)
    }
  }

  return (
    <>
      <div className="min-h-0 flex-1 space-y-5 overflow-y-auto overscroll-contain p-5">
        <div className="flex gap-4">
          <img src={variant?.image_url ?? product.thumbnail_url} alt="" width="112" height="112" className="size-28 shrink-0 rounded-xl bg-ink/5 object-cover" />
          <div className="min-w-0 space-y-1.5">
            <p className="text-xl font-bold">{purchase.price}</p>
            <p aria-live="polite" className={`text-sm font-medium ${soldOut ? 'text-rose-700' : 'text-emerald-800'}`}>{soldOut ? purchase.soldOutLabel : `Stok ${purchase.stock}`}</p>
            <Link to={`/products/${product.slug}`} className="inline-flex min-h-11 items-center text-sm font-semibold text-brand hover:underline">Lihat detail produk</Link>
          </div>
        </div>
        <VariantPicker purchase={purchase} />
        {!soldOut && <QuantityStepper value={quantity} max={purchase.stock} onChange={purchase.setQuantity} />}
        {error && <p role="alert" className="text-sm font-medium text-rose-700">{error}</p>}
      </div>
      <div className="border-t border-ink/10 p-4">
        <button type="button" onClick={submit} disabled={adding || soldOut} className="btn btn-primary min-h-12 w-full">
          {soldOut ? purchase.soldOutLabel : adding ? 'Menambahkan...' : 'Tambah ke keranjang'}
        </button>
      </div>
    </>
  )
}
