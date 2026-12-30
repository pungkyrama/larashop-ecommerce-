import { useState } from 'react'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { useApi } from '../lib/useApi'
import { useSubmit } from '../lib/useSubmit'
import Input from './Input'
import Notice from './Notice'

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
  const { data: provinces, error: provincesError, retry: loadProvinces } = useApi('/provinces')
  const { submit, loading, errors, message } = useSubmit(async () => {
    const { data } = address ? await api.put(`/addresses/${address.id}`, form) : await api.post('/addresses', form)
    toast.success('Alamat berhasil disimpan.')
    onSaved(data.data)
  })

  const field = (name) => ({
    value: form[name] ?? '',
    onChange: (e) => setForm({ ...form, [name]: e.target.value }),
    error: errors[name],
  })

  return (
    <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
      {message && <Notice tone="error" className="sm:col-span-2">{message}</Notice>}
      {provincesError && (
        <Notice tone="error" className="sm:col-span-2">
          Daftar provinsi gagal dimuat. <button type="button" onClick={loadProvinces} className="font-semibold underline">Coba lagi</button>
        </Notice>
      )}
      <Input label="Label Alamat" placeholder="Rumah / Kantor" {...field('label')} />
      <Input label="Nama Penerima" {...field('recipient_name')} />
      <Input label="No. HP" {...field('phone')} />
      {/* Provinsi menentukan ongkir. Alamat lama yang provinsinya diketik bebas harus dipilih ulang. */}
      <Input label="Provinsi" as="select" {...field('province')} value={provinces?.data.includes(form.province) ? form.province : ''} disabled={!provinces}>
        <option value="">{provinces ? 'Pilih provinsi' : provincesError ? 'Gagal dimuat' : 'Memuat...'}</option>
        {provinces?.data.map((province) => <option key={province}>{province}</option>)}
      </Input>
      <Input label="Kota / Kabupaten" {...field('city')} />
      <Input label="Kecamatan" {...field('district')} />
      <Input label="Kode Pos" {...field('postal_code')} />
      <Input label="Alamat Lengkap" as="textarea" rows={2} className="sm:col-span-2" placeholder="Nama jalan, nomor rumah, RT/RW" {...field('full_address')} />

      <label className="flex items-center gap-2 text-sm text-slate-600 sm:col-span-2">
        <input type="checkbox" checked={form.is_default} onChange={(e) => setForm({ ...form, is_default: e.target.checked })} className="size-4 accent-brand" />
        Jadikan alamat utama
      </label>

      <div className="flex justify-end gap-2 sm:col-span-2">
        {onCancel && <button type="button" onClick={onCancel} className="btn btn-secondary">Batal</button>}
        <button disabled={loading} className="btn btn-primary">{loading ? 'Menyimpan...' : 'Simpan Alamat'}</button>
      </div>
    </form>
  )
}
