import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { useApi } from '../lib/useApi'
import Logo from './Logo'

// Dipakai sampai teks dari panel admin datang, atau jika gagal dimuat
const defaultText = { about: 'Toko ini adalah proyek portofolio. Produk, harga, dan ulasannya hanya contoh.' }

const shopLinks = [
  ['/products', 'Semua produk'],
  ['/products?featured=1', 'Produk unggulan'],
  ['/products?sort=popular', 'Paling banyak diulas'],
]

const accountLinks = [
  ['/orders', 'Pesanan saya'],
  ['/wishlist', 'Favorit'],
  ['/cart', 'Keranjang'],
]

const infoLinks = [
  ['/syarat-ketentuan', 'Syarat dan ketentuan'],
  ['/kebijakan-privasi', 'Kebijakan privasi'],
  ['/kredit-foto', 'Kredit foto'],
]

export default function Footer() {
  const { user } = useAuth()
  const ref = useRef(null)
  const [near, setNear] = useState(false) // teksnya baru diminta saat footer hampir terlihat, supaya tidak berebut dengan isi halaman
  const { data } = useApi(near ? '/footer' : null)
  const { about, email, phone, hours } = data?.data ?? defaultText

  useEffect(() => {
    const observer = new IntersectionObserver(([entry]) => entry.isIntersecting && setNear(true), { rootMargin: '800px' })
    observer.observe(ref.current)
    return () => observer.disconnect()
  }, [])

  return (
    <footer ref={ref} className="mt-16 bg-night text-ivory">
      <div className="container-page grid gap-8 py-10 sm:grid-cols-3 lg:grid-cols-[2fr_1fr_1fr_1fr]">
        <div className="sm:col-span-full lg:col-span-1">
          <Logo variant="negative" className="h-9" />
          <p className="mt-4 max-w-sm text-sm break-words text-ivory/80">{about}</p>
          {(email || phone || hours) && (
            <address className="mt-3 text-sm text-ivory/80 not-italic">
              {email && <a href={`mailto:${email}`} className="flex min-h-10 items-center break-all hover:text-ivory hover:underline">{email}</a>}
              {phone && <a href={`tel:${phone.replace(/[^\d+]/g, '')}`} className="flex min-h-10 items-center hover:text-ivory hover:underline">{phone}</a>}
              {hours && <p className="py-2">{hours}</p>}
            </address>
          )}
        </div>
        <LinkList title="Belanja" links={shopLinks} />
        <LinkList title="Akun" links={[...accountLinks, user ? ['/account', 'Profil'] : ['/login', 'Masuk']]} />
        <LinkList title="Informasi" links={infoLinks} />
      </div>
      <p className="container-page border-t border-white/10 py-5 text-sm text-ivory/80">&copy; {new Date().getFullYear()} LaraShop</p>
    </footer>
  )
}

function LinkList({ title, links }) {
  return (
    <nav aria-label={title}>
      <p className="font-semibold">{title}</p>
      <ul className="mt-2 text-sm text-ivory/80">
        {links.map(([to, label]) => (
          <li key={to}>
            <Link to={to} className="flex min-h-10 items-center hover:text-ivory hover:underline">{label}</Link>
          </li>
        ))}
      </ul>
    </nav>
  )
}
