import { Heart, LogOut, MapPin, Receipt, Search, ShoppingBag, ShoppingCart, User } from 'lucide-react'
import { useState } from 'react'
import { Link, NavLink, useNavigate } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { useCart } from '../context/CartContext'

export default function Navbar() {
  const { user, logout } = useAuth()
  const { cart } = useCart()
  const navigate = useNavigate()
  const [keyword, setKeyword] = useState('')
  const [menuOpen, setMenuOpen] = useState(false)

  const handleSearch = (event) => {
    event.preventDefault()
    navigate(`/products?search=${encodeURIComponent(keyword)}`)
  }

  const handleLogout = async () => {
    setMenuOpen(false)
    await logout()
    navigate('/')
  }

  const navClass = ({ isActive }) =>
    `rounded-lg px-3 py-2 text-sm font-medium transition ${isActive ? 'text-indigo-600' : 'text-slate-600 hover:text-slate-900'}`

  return (
    <header className="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur-lg">
      <div className="container-page flex h-16 items-center gap-3">
        <Link to="/" className="flex items-center gap-2 text-lg font-bold tracking-tight">
          <span className="grid size-9 place-items-center rounded-xl bg-indigo-600 text-white">
            <ShoppingBag className="size-5" />
          </span>
          <span className="hidden sm:inline">LaraShop</span>
        </Link>

        <nav className="ml-2 hidden items-center md:flex">
          <NavLink to="/" end className={navClass}>Beranda</NavLink>
          <NavLink to="/products" className={navClass}>Produk</NavLink>
        </nav>

        <form onSubmit={handleSearch} className="relative ml-auto w-full max-w-xs">
          <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
          <input value={keyword} onChange={(e) => setKeyword(e.target.value)} placeholder="Cari produk..." className="input bg-slate-50 pl-9" />
        </form>

        {user ? (
          <div className="flex items-center gap-1">
            <Link to="/wishlist" className="rounded-xl p-2.5 text-slate-600 hover:bg-slate-100" title="Wishlist">
              <Heart className="size-5" />
            </Link>
            <Link to="/cart" className="relative rounded-xl p-2.5 text-slate-600 hover:bg-slate-100" title="Keranjang">
              <ShoppingCart className="size-5" />
              {cart?.total_quantity > 0 && (
                <span className="absolute top-1 right-1 grid min-w-4.5 place-items-center rounded-full bg-indigo-600 px-1 text-[10px] font-bold text-white">
                  {cart.total_quantity}
                </span>
              )}
            </Link>

            <div className="relative ml-1">
              <button onClick={() => setMenuOpen(!menuOpen)} className="flex items-center rounded-full ring-2 ring-transparent hover:ring-indigo-100">
                <img src={user.avatar_url} alt={user.name} className="size-9 rounded-full object-cover" />
              </button>

              {menuOpen && (
                <>
                  {/* Overlay transparan: klik di luar menu untuk menutup */}
                  <div className="fixed inset-0 z-10" onClick={() => setMenuOpen(false)} />
                  <div className="card absolute right-0 z-20 mt-2 w-56 overflow-hidden p-1 shadow-xl" onClick={() => setMenuOpen(false)}>
                    <div className="border-b border-slate-100 px-3 py-2.5">
                      <p className="truncate text-sm font-semibold">{user.name}</p>
                      <p className="truncate text-xs text-slate-500">{user.email}</p>
                    </div>
                    <MenuLink to="/orders" icon={Receipt}>Pesanan Saya</MenuLink>
                    <MenuLink to="/wishlist" icon={Heart}>Wishlist</MenuLink>
                    <MenuLink to="/account" icon={User}>Profil</MenuLink>
                    <MenuLink to="/account/addresses" icon={MapPin}>Alamat</MenuLink>
                    <button onClick={handleLogout} className="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50">
                      <LogOut className="size-4" /> Keluar
                    </button>
                  </div>
                </>
              )}
            </div>
          </div>
        ) : (
          <div className="flex items-center gap-2">
            <Link to="/login" className="btn btn-secondary px-4">Masuk</Link>
            <Link to="/register" className="btn btn-primary hidden px-4 sm:inline-flex">Daftar</Link>
          </div>
        )}
      </div>
    </header>
  )
}

function MenuLink({ to, icon: Icon, children }) {
  return (
    <Link to={to} className="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
      <Icon className="size-4 text-slate-400" /> {children}
    </Link>
  )
}
