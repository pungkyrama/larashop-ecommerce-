import { useState } from 'react'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { validationErrors } from '../lib/format'
import Input from './Input'

const emptyAddress = {
  label: 'Rumah',
  recipient_name: '',
  phone: '',
  province: '',
  city: '',
  district: '',
  postal_code: '',
  full_address: '',
  is_default: false,
}

// Dipakai untuk tambah & edit alamat (prop "address" diisi saat edit)
export default function AddressForm({ address, onSaved, onCancel }) {
  const toast = useToast()
  const [form, setForm] = useState(address ?? emptyAddress)
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)

  const field = (name) => ({
    value: form[name] ?? '',
    onChange: (e) => setForm({ ...form, [name]: e.target.value }),
    error: errors[name],
  })

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setErrors({})
    try {
      const { data } = address ? await api.put(`/addresses/${address.id}`, form) : await api.post('/addresses', form)
      toast.success('Alamat berhasil disimpan.')
      onSaved(data.data)
    } catch (error) {
      setErrors(validationErrors(error))
    } finally {
      setSaving(false)
    }
  }

  return (
    <form onSubmit={handleSubmit} className="grid gap-4 sm:grid-cols-2">
      <Input label="Label Alamat" placeholder="Rumah / Kantor" {...field('label')} />
      <Input label="Nama Penerima" {...field('recipient_name')} />
      <Input label="No. HP" {...field('phone')} />
      <Input label="Provinsi" {...field('province')} />
      <Input label="Kota / Kabupaten" {...field('city')} />
      <Input label="Kecamatan" {...field('district')} />
      <Input label="Kode Pos" {...field('postal_code')} />
      <Input label="Alamat Lengkap" as="textarea" rows={2} className="sm:col-span-2" placeholder="Nama jalan, nomor rumah, RT/RW" {...field('full_address')} />

      <label className="flex items-center gap-2 text-sm text-slate-600 sm:col-span-2">
        <input type="checkbox" checked={form.is_default} onChange={(e) => setForm({ ...form, is_default: e.target.checked })} className="size-4 accent-indigo-600" />
        Jadikan alamat utama
      </label>

      <div className="flex justify-end gap-2 sm:col-span-2">
        {onCancel && <button type="button" onClick={onCancel} className="btn btn-secondary">Batal</button>}
        <button disabled={saving} className="btn btn-primary">{saving ? 'Menyimpan...' : 'Simpan Alamat'}</button>
      </div>
    </form>
  )
}
