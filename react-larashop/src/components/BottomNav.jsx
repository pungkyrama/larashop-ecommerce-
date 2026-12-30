import { Heart, House, LayoutGrid, ShoppingCart, User } from 'lucide-react'
import { NavLink } from 'react-router'
import { useCart } from '../context/CartContext'

const itemClass = 'relative flex h-16 flex-col items-center justify-center gap-1 text-xs font-medium'
const linkClass = ({ isActive }) => `${itemClass} ${isActive ? 'text-brand' : 'text-ink/70'}`

// Menu bawah, hanya di layar ponsel
export default function BottomNav({ hidden, onOpenMenu }) {
  const { cart } = useCart()
  const quantity = cart?.total_quantity ?? 0

  return (
    <nav
      aria-label="Menu bawah"
      inert={hidden}
      className={`fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-ink/10 bg-white transition-transform md:hidden ${hidden ? 'translate-y-full' : ''}`}
    >
      <NavLink to="/" end className={linkClass}><House className="size-5" /> Beranda</NavLink>
      <button type="button" onClick={(event) => onOpenMenu(event.currentTarget)} className={`${itemClass} text-ink/70`}>
        <LayoutGrid className="size-5" /> Kategori
      </button>
      <NavLink to="/wishlist" className={linkClass}><Heart className="size-5" /> Favorit</NavLink>
      <NavLink to="/cart" aria-label={quantity ? `Keranjang, ${quantity} barang` : 'Keranjang'} className={linkClass}>
        <ShoppingCart className="size-5" /> Keranjang
        {quantity > 0 && <span className="nav-badge right-1/2 translate-x-5">{quantity > 99 ? '99+' : quantity}</span>}
      </NavLink>
      <NavLink to="/account" className={linkClass}><User className="size-5" /> Akun</NavLink>
    </nav>
  )
}
