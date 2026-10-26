import { ShoppingBag } from 'lucide-react'

export default function Footer() {
  return (
    <footer className="mt-16 border-t border-slate-200 bg-white">
      <div className="container-page flex flex-col items-center justify-between gap-4 py-8 text-sm text-slate-500 sm:flex-row">
        <div className="flex items-center gap-2 font-semibold text-slate-700">
          <ShoppingBag className="size-4 text-indigo-600" /> LaraShop
        </div>
        <p>&copy; {new Date().getFullYear()} LaraShop · Dibuat dengan Laravel 13 & React</p>
      </div>
    </footer>
  )
}
