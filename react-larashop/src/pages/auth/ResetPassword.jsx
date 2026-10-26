import { useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import { useToast } from '../../context/ToastContext'
import api from '../../lib/api'
import { validationErrors } from '../../lib/format'

export default function ResetPassword() {
  // Link dari email: /reset-password?token=xxx&email=yyy
  const [searchParams] = useSearchParams()
  const navigate = useNavigate()
  const toast = useToast()
  const [form, setForm] = useState({
    token: searchParams.get('token') ?? '',
    email: searchParams.get('email') ?? '',
    password: '',
    password_confirmation: '',
  })
  const [errors, setErrors] = useState({})
  const [loading, setLoading] = useState(false)

  const handleSubmit = async (event) => {
    event.preventDefault()
    setLoading(true)
    setErrors({})
    try {
      const { data } = await api.post('/reset-password', form)
      toast.success(data.message)
      navigate('/login')
    } catch (error) {
      setErrors(validationErrors(error))
      setLoading(false)
    }
  }

  return (
    <AuthCard title="Reset password" subtitle="Buat password baru untuk akun Anda">
      <form onSubmit={handleSubmit} className="space-y-4">
        <Input label="Email" type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} error={errors.email} />
        <Input label="Password Baru" type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} error={errors.password} />
        <Input label="Konfirmasi Password Baru" type="password" value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} />
        <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Menyimpan...' : 'Simpan Password'}</button>
      </form>
    </AuthCard>
  )
}
