import { Link } from 'react-router'
import { usePageTitle } from '../lib/usePageTitle'

export default function NotFound() {
  usePageTitle('Halaman tidak ditemukan')

  return (
    <div className="container-page grid min-h-[60vh] place-items-center text-center">
      <div>
        <p className="text-sm font-semibold text-brand">404</p>
        <h1 className="mt-2 text-3xl font-bold tracking-tight">Halaman tidak ditemukan</h1>
        <p className="mt-2 text-ink/70">Maaf, halaman yang Anda cari tidak tersedia.</p>
        <Link to="/" className="btn btn-primary mt-8">Kembali ke Beranda</Link>
      </div>
    </div>
  )
}
