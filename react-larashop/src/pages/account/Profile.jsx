import { Camera } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import Input from '../../components/Input'
import Notice from '../../components/Notice'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import api from '../../lib/api'
import { errorMessage, validationErrors } from '../../lib/format'
import { usePageTitle } from '../../lib/usePageTitle'
import { useSubmit } from '../../lib/useSubmit'

export default function Profile() {
  usePageTitle('Profil Saya')
  const { user, setUser } = useAuth()
  const toast = useToast()

  const [form, setForm] = useState({
    name: user.name,
    phone: user.phone ?? '',
    gender: user.profile?.gender ?? '',
    birth_date: user.profile?.birth_date ?? '',
    bio: user.profile?.bio ?? '',
  })
  const [avatar, setAvatar] = useState(null)
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)

  const [passwords, setPasswords] = useState({ current_password: '', password: '', password_confirmation: '' })

  const saveProfile = async (event) => {
    event.preventDefault()
    setSaving(true)
    setErrors({})

    const body = new FormData()
    Object.entries(form).forEach(([key, value]) => body.append(key, value ?? ''))
    if (avatar) body.append('avatar', avatar)

    try {
      const { data } = await api.post('/me', body)
      setUser(data.data)
      setAvatar(null)
      toast.success(data.message)
    } catch (error) {
      setErrors(validationErrors(error))
      toast.error(errorMessage(error))
    } finally {
      setSaving(false)
    }
  }

  const {
    submit: savePassword,
    loading: savingPassword,
    errors: passwordErrors,
    message: passwordMessage,
  } = useSubmit(async () => {
    const { data } = await api.put('/me/password', passwords)
    setPasswords({ current_password: '', password: '', password_confirmation: '' })
    toast.success(data.message)
  })

  return (
    <div className="container-page max-w-5xl py-8">
      <div className="mb-8 flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">Profil Saya</h1>
        <Link to="/account/addresses" className="btn btn-secondary">Kelola Alamat</Link>
      </div>

      <div className="grid gap-6 lg:grid-cols-[1fr_340px]">
        <form onSubmit={saveProfile} className="card space-y-5 p-6">
          <div className="flex items-center gap-5">
            <label className="group relative cursor-pointer">
              <img src={avatar ? URL.createObjectURL(avatar) : user.avatar_url} alt="" className="size-20 rounded-full object-cover ring-4 ring-slate-100" />
              <span className="absolute inset-0 grid place-items-center rounded-full bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100">
                <Camera className="size-5" />
              </span>
              <input type="file" accept="image/*" className="hidden" onChange={(e) => setAvatar(e.target.files[0])} />
            </label>
            <div>
              <p className="font-semibold">{user.name}</p>
              <p className="text-sm text-slate-500">{user.email}</p>
              {errors.avatar && <p className="text-xs text-rose-600">{errors.avatar[0]}</p>}
            </div>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <Input label="Nama Lengkap" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name} />
            <Input label="No. HP" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} error={errors.phone} />
            <Input label="Jenis Kelamin" as="select" value={form.gender} onChange={(e) => setForm({ ...form, gender: e.target.value })} error={errors.gender}>
              <option value="">- Pilih -</option>
              <option value="male">Laki-laki</option>
              <option value="female">Perempuan</option>
            </Input>
            <Input label="Tanggal Lahir" type="date" value={form.birth_date} onChange={(e) => setForm({ ...form, birth_date: e.target.value })} error={errors.birth_date} />
          </div>
          <Input label="Bio" as="textarea" rows={3} value={form.bio} onChange={(e) => setForm({ ...form, bio: e.target.value })} error={errors.bio} />

          <div className="flex justify-end">
            <button disabled={saving} className="btn btn-primary">{saving ? 'Menyimpan...' : 'Simpan Profil'}</button>
          </div>
        </form>

        <form onSubmit={savePassword} className="card h-fit space-y-4 p-6">
          <h2 className="font-semibold">Ubah Password</h2>
          {passwordMessage && <Notice tone="error">{passwordMessage}</Notice>}
          <Input label="Password Saat Ini" type="password" autoComplete="current-password" value={passwords.current_password} onChange={(e) => setPasswords({ ...passwords, current_password: e.target.value })} error={passwordErrors.current_password} />
          <Input label="Password Baru" type="password" autoComplete="new-password" value={passwords.password} onChange={(e) => setPasswords({ ...passwords, password: e.target.value })} error={passwordErrors.password} />
          <Input label="Konfirmasi Password Baru" type="password" autoComplete="new-password" value={passwords.password_confirmation} onChange={(e) => setPasswords({ ...passwords, password_confirmation: e.target.value })} />
          <button disabled={savingPassword} className="btn btn-primary w-full">{savingPassword ? 'Menyimpan...' : 'Ubah Password'}</button>
        </form>
      </div>
    </div>
  )
}
