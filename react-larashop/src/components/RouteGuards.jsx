import { Navigate, Outlet, useLocation } from 'react-router'
import { useAuth } from '../context/AuthContext'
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
  const location = useLocation()

  if (loading) return <PageLoader />

  return user ? <Navigate to={location.state?.from?.pathname ?? '/'} replace /> : <Outlet />
}
