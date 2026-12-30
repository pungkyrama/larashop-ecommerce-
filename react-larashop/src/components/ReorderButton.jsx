import { ShoppingCart } from 'lucide-react'
import { useState } from 'react'
import { useNavigate } from 'react-router'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import { errorMessage } from '../lib/format'

/** Masukkan lagi isi pesanan lama ke keranjang, lalu buka keranjangnya. */
export default function ReorderButton({ orderId, className = '' }) {
  const { reorder } = useCart()
  const toast = useToast()
  const navigate = useNavigate()
  const [busy, setBusy] = useState(false)

  const handleClick = async () => {
    setBusy(true)
    try {
      await reorder(orderId)
      navigate('/cart')
    } catch (error) {
      toast.error(errorMessage(error))
      setBusy(false)
    }
  }

  return (
    <button type="button" onClick={handleClick} disabled={busy} className={`btn btn-secondary ${className}`}>
      <ShoppingCart className="size-4" /> {busy ? 'Menambahkan...' : 'Beli Lagi'}
    </button>
  )
}
