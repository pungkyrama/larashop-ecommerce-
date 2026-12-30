import { Heart } from 'lucide-react'
import { useState } from 'react'
import { useLocation, useNavigate } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage } from '../lib/format'

export default function WishlistButton({ product, onChange, className = '' }) {
  const { user, loading } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const location = useLocation()
  const [active, setActive] = useState(product.is_wishlisted)
  const [saving, setSaving] = useState(false)

  const toggle = async () => {
    // Selama akun masih diperiksa, token sudah ada, jadi permintaan bisa langsung dikirim
    if (!user && !loading) {
      navigate('/login', { state: { from: location } })
      return
    }
    setSaving(true)
    try {
      const { data } = await api.post(`/wishlist/${product.id}`)
      setActive(data.is_wishlisted)
      toast.success(data.message)
      onChange?.(data.is_wishlisted)
    } catch (error) {
      toast.error(errorMessage(error))
    } finally {
      setSaving(false)
    }
  }

  return (
    <button
      type="button"
      onClick={toggle}
      disabled={saving}
      aria-pressed={active}
      aria-label={`Favorit: ${product.name}`}
      className={`grid size-11 shrink-0 place-items-center rounded-full transition disabled:opacity-60 ${className}`}
    >
      <Heart className={`size-5 ${active ? 'fill-rose-500 text-rose-500' : ''}`} />
    </button>
  )
}
