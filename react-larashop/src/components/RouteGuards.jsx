import { Navigate, Outlet, useLocation } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { PageLoader } from './Spinner'

// Halaman yang wajib login
export function ProtectedRoute() {
  const { user, loading } = useAuth()
  const location = useLocation()

  if (loading) return <PageLoader />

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
