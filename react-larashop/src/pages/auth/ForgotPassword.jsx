import { useState } from 'react'
import { Link } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import api from '../../lib/api'
import { validationErrors } from '../../lib/format'

export default function ForgotPassword() {
  const [email, setEmail] = useState('')
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const [loading, setLoading] = useState(false)

  const handleSubmit = async (event) => {
    event.preventDefault()
    setLoading(true)
    setErrors({})
    try {
      const { data } = await api.post('/forgot-password', { email })
      setMessage(data.message)
    } catch (error) {
      setErrors(validationErrors(error))
    } finally {
      setLoading(false)
    }
  }

  return (
    <AuthCard
      title="Lupa password?"
      subtitle="Kami akan mengirim link reset ke email Anda"
      footer={<Link to="/login" className="font-semibold text-indigo-600">&larr; Kembali ke halaman masuk</Link>}
    >
      {message ? (
        <p className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{message}</p>
      ) : (
        <form onSubmit={handleSubmit} className="space-y-5">
          <Input label="Email" type="email" value={email} onChange={(e) => setEmail(e.target.value)} error={errors.email} autoFocus />
          <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Mengirim...' : 'Kirim Link Reset'}</button>
        </form>
      )}
    </AuthCard>
  )
}
