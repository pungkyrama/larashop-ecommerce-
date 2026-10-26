import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import { validationErrors } from '../../lib/format'

export default function Login() {
  const { login } = useAuth()
  const toast = useToast()
  const [searchParams] = useSearchParams()
  const [form, setForm] = useState({ email: '', password: '' })
  const [errors, setErrors] = useState({})
  const [loading, setLoading] = useState(false)

  const handleSubmit = async (event) => {
    event.preventDefault()
    setLoading(true)
    setErrors({})
    try {
      const data = await login(form)
      toast.success(data.message)
      // Redirect ditangani oleh <GuestRoute> (kembali ke halaman asal)
    } catch (error) {
      setErrors(validationErrors(error))
      setLoading(false)
    }
  }

  return (
    <AuthCard
      title="Selamat datang kembali"
      subtitle="Masuk untuk melanjutkan belanja"
      footer={<>Belum punya akun? <Link to="/register" className="font-semibold text-indigo-600">Daftar sekarang</Link></>}
    >
      {searchParams.get('verified') && (
        <p className="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">Email berhasil diverifikasi. Silakan masuk.</p>
      )}
      <form onSubmit={handleSubmit} className="space-y-5">
        <Input label="Email" type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} error={errors.email} placeholder="customer@larashop.test" autoFocus />
        <div>
          <div className="mb-1.5 flex justify-between">
            <span className="text-sm font-medium text-slate-700">Password</span>
            <Link to="/forgot-password" className="text-sm font-semibold text-indigo-600">Lupa password?</Link>
          </div>
          <Input type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} error={errors.password} />
        </div>
        <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Memproses...' : 'Masuk'}</button>
      </form>
    </AuthCard>
  )
}
