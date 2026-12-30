import { MailWarning } from 'lucide-react'
import { Suspense, useCallback, useEffect, useRef, useState } from 'react'
import { Outlet, useLocation } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage } from '../lib/format'
import { useScrollPosition } from '../lib/useScrollPosition'
import BottomNav from './BottomNav'
import ErrorBoundary from './ErrorBoundary'
import Footer from './Footer'
import Navbar from './Navbar'
import { PageLoader } from './Spinner'

export default function Layout() {
  const { user } = useAuth()
  const location = useLocation()
  const { pathname } = location
  const showVerify = user && !user.email_verified
  const [panel, setPanel] = useState(null) // panel navbar yang terbuka: 'menu', 'search', 'account'
  const triggerRef = useRef(null)
  const restoreFocus = useRef(false)
  const firstLocation = useRef(location)

  const openPanel = useCallback((name, trigger) => {
    triggerRef.current = trigger
    setPanel(name)
  }, [])

  const closePanel = useCallback(() => {
    restoreFocus.current = true
    setPanel(null)
  }, [])

  useScrollPosition()

  // Pindah halaman menutup panel tanpa mengembalikan fokus ke tombolnya
  useEffect(() => {
    setPanel(null)
  }, [location])

  // Alamat resmi dari server hanya benar untuk halaman pertama. Jika dibiarkan, tombol Bagikan di ponsel mengirim alamat yang salah.
  useEffect(() => {
    if (location !== firstLocation.current) document.querySelector('link[rel="canonical"]')?.remove()
  }, [location])

  useEffect(() => {
    if (!panel && restoreFocus.current) triggerRef.current?.focus()
    restoreFocus.current = false
  }, [panel])

  return (
    // Foto beranda mulai dari tepi atas layar, di belakang navbar. Halaman lain memberi jarak.
    <div className={`flex min-h-screen flex-col bg-white pb-18 font-sans text-ink antialiased md:pb-0 ${pathname === '/' && !showVerify ? '' : 'pt-26 md:pt-28'}`}>
      <a href="#konten" className="sr-only z-[70] rounded-lg bg-white px-4 py-2 font-semibold focus:not-sr-only focus:fixed focus:top-2 focus:left-2">
        Lewati ke konten
      </a>
      <Navbar panel={panel} onOpen={openPanel} onClose={closePanel} />
      <div inert={panel !== null} className="flex flex-1 flex-col">
        {showVerify && <VerifyEmailBanner />}
        <main id="konten" tabIndex={-1} className="flex-1 outline-none">
          <ErrorBoundary resetKey={pathname}>
            <Suspense fallback={<PageLoader />}>
              <Outlet />
            </Suspense>
          </ErrorBoundary>
        </main>
        <Footer />
      </div>
      {/* Halaman produk punya bilah beli sendiri di ponsel */}
      {!/^\/(checkout|products\/.+)$/.test(pathname) && <BottomNav hidden={panel !== null} onOpenMenu={(trigger) => openPanel('menu', trigger)} />}
    </div>
  )
}

function VerifyEmailBanner() {
  const toast = useToast()
  const [sending, setSending] = useState(false)

  const resend = async () => {
    setSending(true)
    try {
      const { data } = await api.post('/email/verification-notification')
      toast.success(data.message)
    } catch (error) {
      toast.error(errorMessage(error))
    } finally {
      setSending(false)
    }
  }

  return (
    <div className="border-b border-amber-200 bg-amber-50">
      <div className="container-page flex flex-wrap items-center gap-2 py-2.5 text-sm text-amber-800">
        <MailWarning className="size-4" />
        Email Anda belum diverifikasi. Cek inbox email Anda untuk link verifikasi.
        <button onClick={resend} disabled={sending} className="font-semibold underline underline-offset-2">
          {sending ? 'Mengirim...' : 'Kirim ulang link'}
        </button>
      </div>
    </div>
  )
}
