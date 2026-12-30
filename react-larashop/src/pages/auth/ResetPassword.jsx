import { useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import Notice from '../../components/Notice'
import { useToast } from '../../context/ToastContext'
import api from '../../lib/api'
import { usePageTitle } from '../../lib/usePageTitle'
import { useSubmit } from '../../lib/useSubmit'

export default function ResetPassword() {
  usePageTitle('Reset Password')
  // Link dari email: /reset-password?token=xxx&email=yyy
  const [searchParams] = useSearchParams()
  const token = searchParams.get('token') ?? ''
  const navigate = useNavigate()
  const toast = useToast()
  const [form, setForm] = useState({ email: searchParams.get('email') ?? '', password: '', password_confirmation: '' })
  const { submit, loading, errors, message } = useSubmit(async () => {
    const { data } = await api.post('/reset-password', { ...form, token })
    toast.success(data.message)
    navigate('/login')
  })

  const requestNewLink = <Link to="/forgot-password" className="font-semibold text-brand underline-offset-2 hover:underline">Minta link baru</Link>

  if (!token) {
    return (
      <AuthCard title="Link reset tidak lengkap" footer={requestNewLink}>
        <p className="text-sm text-slate-600">Buka lagi link dari email, atau salin alamatnya secara utuh ke browser.</p>
      </AuthCard>
    )
  }

  return (
    <AuthCard title="Reset password" subtitle="Buat password baru untuk akun Anda" footer={<>Link sudah kedaluwarsa? {requestNewLink}</>}>
      <form onSubmit={submit} className="space-y-4">
        {message && <Notice tone="error">{message}</Notice>}
        <Input label="Email" type="email" autoComplete="email" required value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} error={errors.email} />
        <Input label="Password Baru" type="password" autoComplete="new-password" required hint="Minimal 8 karakter." value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} error={errors.password} />
        <Input label="Konfirmasi Password Baru" type="password" autoComplete="new-password" required value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} />
        <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Menyimpan...' : 'Simpan Password'}</button>
      </form>
    </AuthCard>
  )
}
