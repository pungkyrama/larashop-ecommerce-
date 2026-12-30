import { useEffect } from 'react'
import { Navigate, Outlet, useLocation } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import { intendedPath } from '../lib/redirect'
import ErrorState from './ErrorState'
import { PageLoader } from './Spinner'

// Halaman yang wajib login
export function ProtectedRoute() {
  const { user, loading, error, fetchUser } = useAuth()
  const location = useLocation()

  if (loading) return <PageLoader />

  // Akun belum bisa dicek, jadi jangan paksa login ulang
  if (error) {
    return (
      <div className="container-page py-8">
        <ErrorState title="Akun gagal diperiksa" error={error} onRetry={fetchUser} />
      </div>
    )
  }

  // Simpan halaman asal agar setelah login bisa kembali ke sini
  return user ? <Outlet /> : <Navigate to="/login" replace state={{ from: location }} />
}

// Halaman khusus tamu (login, register, dst.)
export function GuestRoute() {
  const { user, loading } = useAuth()
  const { merging, conflicts, mergeError } = useCart()
  const toast = useToast()
  const location = useLocation()

  // Link verifikasi dari email selalu membuka /login?verified=1, juga saat pengguna sudah masuk
  const justVerified = Boolean(user?.email_verified) && new URLSearchParams(location.search).get('verified') === '1'
  useEffect(() => {
    if (justVerified) toast.success('Email berhasil diverifikasi.')
  }, [justVerified, toast])

  // Setelah masuk, keranjang tamu digabung dulu supaya checkout langsung berisi semua barang
  if (loading || (user && merging)) return <PageLoader />

  if (user) {
    const needsReview = conflicts.length > 0 || mergeError
    return <Navigate to={needsReview ? '/cart' : intendedPath(location.state)} replace />
  }

  return <Outlet />
}
