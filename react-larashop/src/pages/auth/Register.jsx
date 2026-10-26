import { useState } from 'react'
import { Link } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import { validationErrors } from '../../lib/format'

export default function Register() {
  const { register } = useAuth()
  const toast = useToast()
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '', password_confirmation: '' })
  const [errors, setErrors] = useState({})
  const [loading, setLoading] = useState(false)

  const field = (name) => ({
    value: form[name],
    onChange: (e) => setForm({ ...form, [name]: e.target.value }),
    error: errors[name],
  })

  const handleSubmit = async (event) => {
    event.preventDefault()
    setLoading(true)
    setErrors({})
    try {
      const data = await register(form)
      toast.success(data.message)
    } catch (error) {
      setErrors(validationErrors(error))
      setLoading(false)
    }
  }

  return (
    <AuthCard
      title="Buat akun baru"
      subtitle="Gratis dan hanya butuh 1 menit"
      footer={<>Sudah punya akun? <Link to="/login" className="font-semibold text-indigo-600">Masuk</Link></>}
    >
      <form onSubmit={handleSubmit} className="space-y-4">
        <Input label="Nama Lengkap" autoFocus {...field('name')} />
        <Input label="Email" type="email" {...field('email')} />
        <Input label="No. HP (opsional)" {...field('phone')} />
        <Input label="Password" type="password" {...field('password')} />
        <Input label="Konfirmasi Password" type="password" {...field('password_confirmation')} />
        <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Memproses...' : 'Daftar'}</button>
      </form>
    </AuthCard>
  )
}
