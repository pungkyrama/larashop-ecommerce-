import { Link } from 'react-router'

export default function NotFound() {
  return (
    <div className="container-page grid min-h-[60vh] place-items-center text-center">
      <div>
        <p className="text-sm font-semibold text-indigo-600">404</p>
        <h1 className="mt-2 text-3xl font-bold tracking-tight">Halaman tidak ditemukan</h1>
        <p className="mt-2 text-slate-500">Maaf, halaman yang Anda cari tidak tersedia.</p>
        <Link to="/" className="btn btn-primary mt-8">Kembali ke Beranda</Link>
      </div>
    </div>
  )
}
