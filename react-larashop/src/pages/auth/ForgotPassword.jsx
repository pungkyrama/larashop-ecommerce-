import { useState } from 'react'
import { Link, useLocation } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import Notice from '../../components/Notice'
import api from '../../lib/api'
import { usePageTitle } from '../../lib/usePageTitle'
import { useSubmit } from '../../lib/useSubmit'

export default function ForgotPassword() {
  usePageTitle('Lupa Password')
  const { state } = useLocation()
  const [email, setEmail] = useState('')
  const [sent, setSent] = useState('')
  const { submit, loading, errors, message } = useSubmit(async () => {
    const { data } = await api.post('/forgot-password', { email })
    setSent(data.message)
  })

  return (
    <AuthCard
      title="Lupa password?"
      subtitle="Kami akan mengirim link reset ke email Anda"
      footer={<Link to="/login" state={state} className="font-semibold text-brand underline-offset-2 hover:underline">Kembali ke halaman masuk</Link>}
    >
      {sent ? (
        <Notice tone="success">{sent}</Notice>
      ) : (
        <form onSubmit={submit} className="space-y-5">
          {message && <Notice tone="error">{message}</Notice>}
          <Input label="Email" type="email" autoComplete="email" required value={email} onChange={(e) => setEmail(e.target.value)} error={errors.email} autoFocus />
          <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Mengirim...' : 'Kirim Link Reset'}</button>
        </form>
      )}
    </AuthCard>
  )
}
