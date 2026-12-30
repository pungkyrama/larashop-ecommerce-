import { useState } from 'react'
import { Link, useLocation, useSearchParams } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import Notice from '../../components/Notice'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import { usePageTitle } from '../../lib/usePageTitle'
import { useSubmit } from '../../lib/useSubmit'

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

  return (
    <AuthCard
      title="Selamat datang kembali"
      subtitle="Masuk untuk melanjutkan belanja"
      footer={<>Belum punya akun? <Link to="/register" state={state} className="font-semibold text-brand underline-offset-2 hover:underline">Daftar sekarang</Link></>}
    >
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
        <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Memproses...' : 'Masuk'}</button>
      </form>
    </AuthCard>
  )
}
