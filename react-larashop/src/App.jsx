import { lazy } from 'react'
import { Route, Routes } from 'react-router'
import ErrorState from './components/ErrorState.jsx'
import Layout from './components/Layout.jsx'
import { GuestRoute, ProtectedRoute } from './components/RouteGuards.jsx'
import Home from './pages/Home.jsx'
import NotFound from './pages/NotFound.jsx'
import ProductDetail from './pages/ProductDetail.jsx'
import Products from './pages/Products.jsx'

// Halaman yang jarang dibuka baru diunduh saat diperlukan. Jika gagal, tampil pesan dan tombol, bukan layar kosong.
const page = (load) => lazy(() => load().catch((error) => ({ default: () => <PageFailed error={error} /> })))

const Addresses = page(() => import('./pages/account/Addresses.jsx'))
const Profile = page(() => import('./pages/account/Profile.jsx'))
const ForgotPassword = page(() => import('./pages/auth/ForgotPassword.jsx'))
const Login = page(() => import('./pages/auth/Login.jsx'))
const Register = page(() => import('./pages/auth/Register.jsx'))
const ResetPassword = page(() => import('./pages/auth/ResetPassword.jsx'))
const PhotoCredits = page(() => import('./pages/info/PhotoCredits.jsx'))
const Privacy = page(() => import('./pages/info/Privacy.jsx'))
const Terms = page(() => import('./pages/info/Terms.jsx'))
const Cart = page(() => import('./pages/Cart.jsx'))
const Checkout = page(() => import('./pages/Checkout.jsx'))
const Notifications = page(() => import('./pages/Notifications.jsx'))
const OrderDetail = page(() => import('./pages/OrderDetail.jsx'))
const Orders = page(() => import('./pages/Orders.jsx'))
const Wishlist = page(() => import('./pages/Wishlist.jsx'))

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        {/* Halaman publik */}
        <Route index element={<Home />} />
        <Route path="products" element={<Products />} />
        <Route path="products/:slug" element={<ProductDetail />} />
        <Route path="cart" element={<Cart />} />
        <Route path="syarat-ketentuan" element={<Terms />} />
        <Route path="kebijakan-privasi" element={<Privacy />} />
        <Route path="kredit-foto" element={<PhotoCredits />} />

        {/* Hanya untuk tamu (belum login) */}
        <Route element={<GuestRoute />}>
          <Route path="login" element={<Login />} />
          <Route path="register" element={<Register />} />
          <Route path="forgot-password" element={<ForgotPassword />} />
          <Route path="reset-password" element={<ResetPassword />} />
        </Route>

        {/* Wajib login */}
        <Route element={<ProtectedRoute />}>
          <Route path="checkout" element={<Checkout />} />
          <Route path="orders" element={<Orders />} />
          <Route path="orders/:id" element={<OrderDetail />} />
          <Route path="wishlist" element={<Wishlist />} />
          <Route path="notifications" element={<Notifications />} />
          <Route path="account" element={<Profile />} />
          <Route path="account/addresses" element={<Addresses />} />
        </Route>

        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  )
}

function PageFailed({ error }) {
  return (
    <div className="container-page py-8">
      <ErrorState title="Halaman gagal dimuat" error={error} onRetry={() => window.location.reload()} />
    </div>
  )
}
