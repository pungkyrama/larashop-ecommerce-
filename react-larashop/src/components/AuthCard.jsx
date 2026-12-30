import { Link } from 'react-router'
import Logo from './Logo'

export default function AuthCard({ title, subtitle, children, footer }) {
  return (
    <div className="container-page grid min-h-[calc(100vh-7rem)] place-items-center py-12">
      <div className="w-full max-w-md">
        <div className="mb-8 text-center">
          <Link to="/" aria-label="Kembali ke beranda" className="inline-block rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand">
            <Logo symbol className="h-12" />
          </Link>
          <h1 className="mt-5 font-display text-[1.75rem] font-bold tracking-tight">{title}</h1>
          {subtitle && <p className="mt-1 text-sm text-slate-600">{subtitle}</p>}
        </div>
        <div className="card p-6 shadow-xl shadow-ink/5 sm:p-8">{children}</div>
        {footer && <p className="mt-6 text-center text-sm text-slate-600">{footer}</p>}
      </div>
    </div>
  )
}
