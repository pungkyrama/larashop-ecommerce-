import { ArrowRight, Bell, ChevronDown, Heart, LogOut, MapPin, Receipt, Search, ShoppingCart, User } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { useCart } from '../context/CartContext'
import { formatPrice } from '../lib/format'
import { useApi } from '../lib/useApi'
import Logo from './Logo'

const exploreLinks = [
  { to: '/products', label: 'Semua produk' },
  { to: '/products?featured=1', label: 'Produk unggulan' },
  { to: '/products?sort=popular', label: 'Paling banyak diulas' },
]

const accountLinks = [
  { to: '/orders', label: 'Pesanan Saya', icon: Receipt },
  { to: '/notifications', label: 'Notifikasi', icon: Bell },
  { to: '/wishlist', label: 'Favorit', icon: Heart },
  { to: '/account', label: 'Profil', icon: User },
  { to: '/account/addresses', label: 'Alamat', icon: MapPin },
]

/**
 * Navbar melayang. Menu, pencarian, dan akun memakai satu panel yang sama, jadi hanya satu yang terbuka.
 * Panel yang terbuka disimpan di Layout karena menu bawah ponsel juga bisa membukanya.
 */
export default function Navbar({ panel, onOpen, onClose }) {
  const { user, loading, logout } = useAuth()
  const { cart } = useCart()
  const navigate = useNavigate()
  const [scrolled, setScrolled] = useState(false)
  const [shown, setShown] = useState(null) // panel terakhir, tetap terlihat selama animasi menutup
  const [menuReady, setMenuReady] = useState(false) // kategori baru diambil saat menu akan dibuka

  if (panel && panel !== shown) {
    setShown(panel)
    if (panel === 'menu') setMenuReady(true)
  }

  useEffect(() => {
    const handleScroll = () => setScrolled(window.scrollY > 36)
    handleScroll()
    window.addEventListener('scroll', handleScroll, { passive: true })
    return () => window.removeEventListener('scroll', handleScroll)
  }, [])

  useEffect(() => {
    if (!panel) return
    const handleKeyDown = (event) => event.key === 'Escape' && onClose()
    window.addEventListener('keydown', handleKeyDown)
    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [panel, onClose])

  const triggerProps = (name) => ({
    type: 'button',
    'aria-expanded': panel === name,
    'aria-controls': 'nav-panel',
    onClick: (event) => (panel === name ? onClose() : onOpen(name, event.currentTarget)),
  })

  const handleLogout = async () => {
    await logout()
    navigate('/')
  }

  const state = panel ? `nav-open ${panel === 'menu' ? 'nav-wide' : ''}` : scrolled ? 'nav-compact' : ''
  const quantity = cart?.total_quantity ?? 0
  const unread = user?.unread_notifications ?? 0
  const unreadLabel = unread ? `, ${unread} notifikasi belum dibaca` : ''

  return (
    <>
      <div className={`nav-overlay ${panel ? 'nav-overlay-open' : ''}`} onClick={onClose} aria-hidden="true" />

      <header className="pointer-events-none fixed inset-x-0 top-4 z-50 flex justify-center px-4 md:top-5 md:px-5">
        <nav aria-label="Utama" className={`nav ${state}`}>
          <div className="nav-bar">
            <button
              {...triggerProps('menu')}
              onPointerEnter={() => setMenuReady(true)}
              onFocus={() => setMenuReady(true)}
              aria-label={`${panel === 'menu' ? 'Tutup' : 'Buka'} menu${unreadLabel}`}
              className="relative flex h-11 min-w-11 items-center gap-2 justify-self-start rounded-xl px-2 text-sm font-semibold hover:bg-white/10"
            >
              <span className={`nav-bars ${panel === 'menu' ? 'nav-bars-open' : ''}`} aria-hidden="true">
                <span />
                <span />
              </span>
              <span className="hidden md:inline">Menu</span>
              {/* Di ponsel tombol akun tidak ada, jadi tandanya di sini */}
              {unread > 0 && <span className="absolute top-1.5 right-1.5 size-2.5 rounded-full bg-gold sm:hidden" />}
            </button>

            <Link to="/" aria-label="LaraShop, ke beranda" className="nav-logo rounded-xl px-1">
              <Logo variant="negative" alt="" className="nav-logo-full h-6.5 md:h-9" />
              <Logo variant="negative" alt="" symbol className="nav-logo-symbol h-8" />
            </Link>

            <div className="flex items-center justify-self-end">
              <button {...triggerProps('search')} aria-label={panel === 'search' ? 'Tutup pencarian' : 'Cari produk'} className="nav-icon">
                <Search className="size-5" />
              </button>
              <Link to="/wishlist" aria-label="Favorit" className={`nav-icon ${user ? 'max-sm:hidden' : 'max-lg:hidden'}`}>
                <Heart className="size-5" />
              </Link>
              <Link to="/cart" aria-label={quantity ? `Keranjang, ${quantity} barang` : 'Keranjang'} className="nav-icon">
                <ShoppingCart className="size-5" />
                {quantity > 0 && <span className="nav-badge">{quantity > 99 ? '99+' : quantity}</span>}
              </Link>

              {/* Akun masih diperiksa: sisakan tempatnya supaya tombol Masuk tidak berkedip */}
              {loading && <span className="m-1 hidden size-9 rounded-full bg-white/10 sm:block" />}
              {!loading && user && (
                <button {...triggerProps('account')} aria-label={`Akun saya${unreadLabel}`} className="nav-icon max-sm:hidden">
                  <img src={user.avatar_url} alt="" className="size-9 rounded-full object-cover ring-2 ring-white/20" />
                  {unread > 0 && <span className="nav-badge">{unread > 99 ? '99+' : unread}</span>}
                </button>
              )}
              {!loading && !user && (
                <>
                  <Link to="/login" className="flex h-11 items-center rounded-xl px-3 text-sm font-semibold hover:bg-white/10 max-sm:hidden">Masuk</Link>
                  <Link to="/register" aria-label="Daftar" className="nav-cta ml-1 max-lg:hidden">
                    <WaveText text="Daftar" />
                  </Link>
                </>
              )}
            </div>
          </div>

          <div id="nav-panel" className="nav-panel" inert={!panel}>
            <div className="nav-panel-content">
              {menuReady && (
                <div hidden={shown !== 'menu'}>
                  <MenuPanel user={user} loading={loading} onLogout={handleLogout} />
                </div>
              )}
              <div hidden={shown !== 'search'}>
                <SearchPanel open={panel === 'search'} />
              </div>
              {user && (
                <div hidden={shown !== 'account'} className="px-4 pt-1 pb-5 sm:px-6">
                  <AccountInfo user={user} />
                  <div className="mt-3 grid grid-cols-2 gap-1 md:grid-cols-3">
                    <AccountLinks unread={unread} onLogout={handleLogout} />
                  </div>
                </div>
              )}
            </div>
          </div>
        </nav>
      </header>
    </>
  )
}

function MenuPanel({ user, loading, onLogout }) {
  const { data, error, retry } = useApi('/categories')
  const categories = data?.data.filter((category) => category.products_count > 0) ?? []

  const status = error ? (
    <p className="px-4 py-3 text-sm text-ivory/80">
      Kategori gagal dimuat.{' '}
      <button type="button" onClick={retry} className="font-semibold text-gold underline underline-offset-2">Coba lagi</button>
    </p>
  ) : (
    !data && <p className="px-4 py-3 text-sm text-ivory/80">Memuat kategori...</p>
  )

  return (
    <div className="px-3 pt-1 pb-5 sm:px-5">
      {/* ========== DESKTOP: dua kolom ========== */}
      <div className="max-md:hidden">
        {status || <CategoryTabs categories={categories} />}
        <ul className="mt-4 flex flex-wrap gap-x-2 border-t border-white/10 pt-3">
          {exploreLinks.map(({ to, label }) => (
            <li key={to}>
              <Link to={to} className="nav-link">{label}</Link>
            </li>
          ))}
        </ul>
      </div>

      {/* ========== PONSEL: satu kelompok terbuka ========== */}
      <div className="md:hidden">
        {!loading && !user && (
          <div className="mb-2 grid grid-cols-2 gap-2 p-1">
            <Link to="/login" className="flex h-11 items-center justify-center rounded-full text-sm font-semibold ring-1 ring-white/30 ring-inset">Masuk</Link>
            <Link to="/register" className="nav-cta justify-center">Daftar</Link>
          </div>
        )}
        <MenuGroup title="Kategori" open>
          {status}
          {categories.map((category) => (
            <Link key={category.id} to={`/products?category=${category.slug}`} className="nav-link flex justify-between gap-3">
              {category.name} <span className="text-ivory/70">{category.products_count}</span>
            </Link>
          ))}
        </MenuGroup>
        <MenuGroup title="Jelajahi">
          {exploreLinks.map(({ to, label }) => (
            <Link key={to} to={to} className="nav-link">{label}</Link>
          ))}
        </MenuGroup>
        {user && (
          <MenuGroup title="Akun" count={user.unread_notifications}>
            <AccountInfo user={user} />
            <AccountLinks unread={user.unread_notifications} onLogout={onLogout} />
          </MenuGroup>
        )}
      </div>
    </div>
  )
}

// Kelompok dengan name yang sama saling menutup sendiri di browser
function MenuGroup({ title, open, count, children }) {
  return (
    <details name="nav-menu" open={open} className="group border-t border-white/10 first:border-0">
      <summary className="flex h-12 cursor-pointer list-none items-center justify-between rounded-xl px-3 font-semibold [&::-webkit-details-marker]:hidden">
        <span>{title}<UnreadCount count={count} /></span> <ChevronDown className="size-5 transition group-open:rotate-180" />
      </summary>
      <div className="grid pb-3">{children}</div>
    </details>
  )
}

function CategoryTabs({ categories }) {
  const [activeSlug, setActiveSlug] = useState(null)
  const listRef = useRef(null)
  const index = Math.max(0, categories.findIndex((category) => category.slug === activeSlug))
  const active = categories[index]

  if (!active) return null

  const handleKeyDown = (event) => {
    const last = categories.length - 1
    const next = {
      ArrowDown: index === last ? 0 : index + 1,
      ArrowUp: index === 0 ? last : index - 1,
      Home: 0,
      End: last,
    }[event.key]

    if (next === undefined) return
    event.preventDefault()
    listRef.current.querySelectorAll('[role=tab]')[next].focus() // onFocus ikut mengganti pilihan
  }

  const url = `/products?category=${active.slug}`

  return (
    <div className="grid grid-cols-[14rem_minmax(0,1fr)] gap-4 lg:grid-cols-[17.5rem_minmax(0,1fr)] lg:gap-8">
      <div ref={listRef} role="tablist" aria-orientation="vertical" aria-label="Kategori" onKeyDown={handleKeyDown} className="relative">
        <span className="nav-mark" style={{ transform: `translateY(${index * 100}%)` }} aria-hidden="true" />
        {categories.map((category) => (
          <Link
            key={category.id}
            id={`nav-tab-${category.slug}`}
            to={`/products?category=${category.slug}`}
            role="tab"
            aria-selected={category === active}
            aria-controls="nav-category"
            tabIndex={category === active ? 0 : -1}
            onMouseEnter={() => setActiveSlug(category.slug)}
            onFocus={() => setActiveSlug(category.slug)}
            className={`flex h-11 items-center rounded-xl pl-5 text-lg font-semibold transition lg:text-xl ${category === active ? 'text-ivory' : 'text-ivory/60'}`}
          >
            {category.name}
          </Link>
        ))}
      </div>

      <div
        id="nav-category"
        key={active.id}
        role="tabpanel"
        aria-labelledby={`nav-tab-${active.slug}`}
        className="nav-enter grid content-center items-center gap-6 border-l border-white/10 pl-6 lg:grid-cols-[minmax(0,20rem)_minmax(0,1fr)] lg:pl-8"
      >
        <img src={active.image_url} alt="" width="400" height="400" className="aspect-square w-full rounded-2xl bg-white/5 object-cover max-lg:aspect-video" />
        <div>
          <p className="font-display text-2xl font-bold tracking-tight lg:text-3xl">{active.name}</p>
          <p className="mt-2 text-ivory/80">{active.description}</p>
          <Link to={url} className="nav-cta mt-5">
            Lihat {active.products_count} produk <ArrowRight className="size-4" />
          </Link>
          <div className="mt-4 -ml-3 flex flex-wrap">
            <Link to={`${url}&sort=price_asc`} className="nav-link">Harga terendah</Link>
            <Link to={`${url}&sort=price_desc`} className="nav-link">Harga tertinggi</Link>
            <Link to={`${url}&sort=popular`} className="nav-link">Paling banyak diulas</Link>
          </div>
        </div>
      </div>
    </div>
  )
}

function SearchPanel({ open }) {
  const navigate = useNavigate()
  const inputRef = useRef(null)
  const [keyword, setKeyword] = useState('')
  const [term, setTerm] = useState('') // kata kunci setelah pengguna berhenti mengetik 250 ms
  const [active, setActive] = useState(-1)

  const typed = keyword.trim()
  const ready = open && typed.length >= 2 && term === typed
  const { data, error } = useApi(ready ? '/products' : null, { search: term, per_page: 5 })
  const suggestions = data?.data ?? []

  useEffect(() => {
    if (!open) return
    inputRef.current.focus({ preventScroll: true })
    inputRef.current.select()
  }, [open])

  useEffect(() => {
    const timer = setTimeout(() => setTerm(typed), 250)
    return () => clearTimeout(timer)
  }, [typed])

  const handleKeyDown = (event) => {
    if (!suggestions.length || !['ArrowDown', 'ArrowUp'].includes(event.key)) return
    event.preventDefault()
    // -1 = kembali ke kolom pencarian
    const step = event.key === 'ArrowDown' ? 1 : -1
    setActive(((active + 1 + step + suggestions.length + 1) % (suggestions.length + 1)) - 1)
  }

  const handleSubmit = (event) => {
    event.preventDefault()
    if (suggestions[active]) navigate(`/products/${suggestions[active].slug}`)
    else navigate(typed ? `/products?search=${encodeURIComponent(typed)}` : '/products')
  }

  return (
    <form role="search" onSubmit={handleSubmit} className="px-4 pt-2 pb-5 sm:px-6">
      <div className="flex gap-2">
        <input
          ref={inputRef}
          type="search"
          role="combobox"
          enterKeyHint="search"
          autoComplete="off"
          aria-label="Cari produk"
          aria-autocomplete="list"
          aria-expanded={suggestions.length > 0}
          aria-controls="nav-suggestions"
          aria-activedescendant={active >= 0 ? `nav-suggestion-${active}` : undefined}
          placeholder="Cari nama produk atau SKU"
          value={keyword}
          onChange={(event) => {
            setKeyword(event.target.value)
            setActive(-1)
          }}
          onKeyDown={handleKeyDown}
          className="h-12 min-w-0 flex-1 rounded-full bg-ivory px-5 text-base text-ink placeholder:text-ink/70"
        />
        <button className="nav-cta h-12">Cari</button>
      </div>

      <div id="nav-suggestions" role="listbox" aria-label="Saran produk" className={suggestions.length ? 'mt-3 grid gap-1' : ''}>
        {suggestions.map((product, index) => (
          <Link
            key={product.id}
            id={`nav-suggestion-${index}`}
            to={`/products/${product.slug}`}
            role="option"
            aria-selected={index === active}
            tabIndex={-1}
            className={`nav-link gap-3 py-1.5 ${index === active ? 'bg-white/15' : ''}`}
          >
            <img src={product.thumbnail_url} alt="" width="44" height="44" className="size-11 rounded-lg object-cover" />
            <span className="min-w-0 flex-1 truncate">{product.name}</span>
            <span className="shrink-0 text-sm text-ivory/80">{formatPrice(product)}</span>
          </Link>
        ))}
      </div>
      <p role="status" className="px-3 text-sm text-ivory/80">
        {ready && error && <span className="mt-3 block">Saran gagal dimuat. Tekan Cari untuk melihat hasil lengkap.</span>}
        {ready && data?.data.length === 0 && <span className="mt-3 block">Tidak ada produk dengan nama itu.</span>}
      </p>
    </form>
  )
}

function AccountInfo({ user }) {
  return (
    <div className="min-w-0 px-3 pb-1">
      <p className="truncate font-semibold">{user.name}</p>
      <p className="truncate text-sm text-ivory/80">{user.email}</p>
    </div>
  )
}

function UnreadCount({ count }) {
  if (!count) return null

  return (
    <span className="ml-2 inline-block min-w-5 rounded-full bg-gold px-1.5 text-center text-xs leading-5 font-bold text-ink">
      {count > 99 ? '99+' : count}<span className="sr-only"> notifikasi belum dibaca</span>
    </span>
  )
}

function AccountLinks({ unread, onLogout }) {
  return (
    <>
      {accountLinks.map(({ to, label, icon: Icon }) => (
        <Link key={to} to={to} className="nav-link flex gap-3">
          <Icon className="size-4.5" /> <span>{label}{to === '/notifications' && <UnreadCount count={unread} />}</span>
        </Link>
      ))}
      <button type="button" onClick={onLogout} className="nav-link flex gap-3 text-left">
        <LogOut className="size-4.5" /> Keluar
      </button>
    </>
  )
}

// Huruf naik bergantian saat disorot. Nama tombol dibaca dari aria-label pada tautannya.
function WaveText({ text }) {
  const letters = [...text].map((letter, index) => (
    <span key={index} style={{ transitionDelay: `${index * 20}ms` }}>{letter}</span>
  ))

  return (
    <span className="wave" aria-hidden="true">
      <span>{letters}</span>
      <span>{letters}</span>
    </span>
  )
}
