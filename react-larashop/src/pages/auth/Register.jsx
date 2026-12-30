import { useState } from 'react'
import { Link, useLocation } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import Notice from '../../components/Notice'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import { usePageTitle } from '../../lib/usePageTitle'
import { useSubmit } from '../../lib/useSubmit'

export default function Register() {
  usePageTitle('Daftar')
  const { register } = useAuth()
  const toast = useToast()
  const { state } = useLocation() // halaman asal, ikut dibawa kembali ke halaman masuk
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '', password_confirmation: '' })
  const { submit, loading, errors, message } = useSubmit(async () => {
    const data = await register(form)
    toast.success(data.message)
  })

  const field = (name) => ({
    value: form[name],
    onChange: (e) => setForm({ ...form, [name]: e.target.value }),
    error: errors[name],
  })

  return (
    <AuthCard
      title="Buat akun baru"
      subtitle="Untuk menyimpan alamat dan melacak pesanan"
      footer={<>Sudah punya akun? <Link to="/login" state={state} className="font-semibold text-brand underline-offset-2 hover:underline">Masuk</Link></>}
    >
      <form onSubmit={submit} className="space-y-4">
        {message && <Notice tone="error">{message}</Notice>}
        <Input label="Nama Lengkap" autoComplete="name" required autoFocus {...field('name')} />
        <Input label="Email" type="email" autoComplete="email" required {...field('email')} />
        <Input label="No. HP (opsional)" type="tel" autoComplete="tel" {...field('phone')} />
        <Input label="Password" type="password" autoComplete="new-password" required hint="Minimal 8 karakter." {...field('password')} />
        <Input label="Konfirmasi Password" type="password" autoComplete="new-password" required {...field('password_confirmation')} />
        <p className="text-sm text-ink/70">
          Dengan mendaftar, Anda menyetujui <Link to="/syarat-ketentuan" className="text-brand underline underline-offset-2">Syarat dan Ketentuan</Link> serta <Link to="/kebijakan-privasi" className="text-brand underline underline-offset-2">Kebijakan Privasi</Link>.
        </p>
        <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Memproses...' : 'Daftar'}</button>
      </form>
    </AuthCard>
  )
}
