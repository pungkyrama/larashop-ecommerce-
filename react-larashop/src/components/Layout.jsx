import { MailWarning } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Outlet, useLocation } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage } from '../lib/format'
import Footer from './Footer'
import Navbar from './Navbar'

export default function Layout() {
  const { user } = useAuth()
  const { pathname } = useLocation()

  // Scroll ke atas setiap pindah halaman
  useEffect(() => {
    window.scrollTo(0, 0)
  }, [pathname])

  return (
    <div className="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-900 antialiased">
      <Navbar />
      {user && !user.email_verified && <VerifyEmailBanner />}
      <main className="flex-1">
        <Outlet />
      </main>
      <Footer />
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
