import { LayoutDashboard, Store } from 'lucide-react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { Link, useLocation, useSearchParams } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import Notice from '../../components/Notice'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'
import { useSubmit } from '../../lib/useSubmit'

const TAB = 'flex min-h-11 items-center justify-center gap-2 rounded-full text-sm font-semibold transition'

export default function Login() {
  usePageTitle('Masuk')
  const { login, sessionExpired } = useAuth()
  const toast = useToast()
  const { state } = useLocation() // halaman asal, ikut dibawa ke halaman daftar
  const [searchParams] = useSearchParams()
  const [form, setForm] = useState({ email: '', password: '' })
  const { submit, loading, errors, message } = useSubmit(async () => {
    const data = await login(form)
    toast.success(data.message)
    // Redirect ditangani oleh <GuestRoute> (kembali ke halaman asal)
  })

  // Akun demo hanya dikirim server di komputer pengembangan, atau di toko contoh dengan DEMO_LOGIN=true
  const demo = useApi('/demo-login').data?.data
  const submitButton = useRef(null)
  const fillDemo = useCallback(() => {
    if (!demo) return
    setForm(demo)
    submitButton.current?.focus()
  }, [demo])

  // Dibuka lewat tab "Pembeli" di halaman masuk panel
  const wantsDemo = searchParams.has('demo')
  useEffect(() => {
    if (wantsDemo) fillDemo()
  }, [wantsDemo, fillDemo])

  return (
    <AuthCard
      title="Selamat datang kembali"
      subtitle="Masuk untuk melanjutkan belanja"
      footer={<>Belum punya akun? <Link to="/register" state={state} className="font-semibold text-brand underline-offset-2 hover:underline">Daftar sekarang</Link></>}
    >
      {/* Admin dan staf masuk lewat panel Laravel, bukan lewat toko */}
      <nav aria-label="Masuk sebagai" className="mb-6">
        <p className="mb-2 text-sm font-medium">Masuk sebagai</p>
        <div className="grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
          <button type="button" onClick={fillDemo} aria-current="page" className={`${TAB} bg-brand text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand`}>
            <Store className="size-4" /> Pembeli
          </button>
          <a href={`${import.meta.env.VITE_ADMIN_URL}/login${demo ? '?demo=1' : ''}`} className={`${TAB} text-ink/70 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-brand`}>
            <LayoutDashboard className="size-4" /> Admin
          </a>
        </div>
        {demo && (
          <p className="mt-2 text-xs text-slate-600">
            {form.email === demo.email ? 'Akun demo sudah terisi. Tekan Masuk.' : 'Klik Pembeli atau Admin untuk mengisi akun demo.'}
          </p>
        )}
      </nav>

      {searchParams.get('verified') && <Notice tone="success" className="mb-5">Email berhasil diverifikasi. Silakan masuk.</Notice>}
      {sessionExpired && <Notice className="mb-5">Sesi Anda sudah berakhir. Masuk lagi untuk melanjutkan.</Notice>}
      <form onSubmit={submit} className="space-y-5">
        {message && <Notice tone="error">{message}</Notice>}
        <Input label="Email" type="email" autoComplete="email" required value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} error={errors.email} autoFocus />
        <Input
          label="Password"
          labelAction={<Link to="/forgot-password" state={state} className="text-sm font-semibold text-brand underline-offset-2 hover:underline">Lupa password?</Link>}
          type="password"
          autoComplete="current-password"
          required
          value={form.password}
          onChange={(e) => setForm({ ...form, password: e.target.value })}
          error={errors.password}
        />
        <button ref={submitButton} disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Memproses...' : 'Masuk'}</button>
      </form>
    </AuthCard>
  )
}
