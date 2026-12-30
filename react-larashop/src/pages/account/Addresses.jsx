import { MapPin, Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import AddressForm from '../../components/AddressForm'
import EmptyState from '../../components/EmptyState'
import ErrorState from '../../components/ErrorState'
import { PageLoader } from '../../components/Spinner'
import { useToast } from '../../context/ToastContext'
import api from '../../lib/api'
import { errorMessage } from '../../lib/format'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'

export default function Addresses() {
  usePageTitle('Alamat Saya')
  const toast = useToast()
  const { data, error, retry: loadAddresses } = useApi('/addresses')
  const [editing, setEditing] = useState(null) // null = tutup, 'new' = tambah, objek = edit

  const handleSaved = () => {
    setEditing(null)
    loadAddresses()
  }

  const remove = async (address) => {
    if (!window.confirm(`Hapus alamat "${address.label}"?`)) return
    try {
      const { data: response } = await api.delete(`/addresses/${address.id}`)
      toast.success(response.message)
      loadAddresses()
    } catch (failure) {
      toast.error(errorMessage(failure))
    }
  }

  const makeDefault = async (address) => {
    try {
      await api.put(`/addresses/${address.id}`, { ...address, is_default: true })
      toast.success('Alamat utama diperbarui.')
      loadAddresses()
    } catch (failure) {
      toast.error(errorMessage(failure))
    }
  }

  if (error) {
    return (
      <div className="container-page max-w-4xl py-8">
        <ErrorState title="Alamat gagal dimuat" error={error} onRetry={loadAddresses} />
      </div>
    )
  }
  if (!data) return <PageLoader />

  const addresses = data.data

  return (
    <div className="container-page max-w-4xl py-8">
      <div className="mb-8 flex items-center justify-between">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">Alamat Saya</h1>
        {!editing && (
          <button onClick={() => setEditing('new')} className="btn btn-primary"><Plus className="size-4" /> Tambah Alamat</button>
        )}
      </div>

      {editing && (
        <div className="card mb-6 p-6">
          <h2 className="mb-5 font-semibold">{editing === 'new' ? 'Tambah Alamat Baru' : 'Edit Alamat'}</h2>
          <AddressForm address={editing === 'new' ? null : editing} onSaved={handleSaved} onCancel={() => setEditing(null)} />
        </div>
      )}

      {addresses.length === 0 && !editing ? (
        <EmptyState icon={MapPin} title="Belum ada alamat" description="Tambahkan alamat untuk mempercepat proses checkout." />
      ) : (
        <div className="grid gap-4">
          {addresses.map((address) => (
            <div key={address.id} className={`card p-5 ${address.is_default ? 'ring-2 ring-brand' : ''}`}>
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="text-sm">
                  <p className="flex items-center gap-2 font-semibold">
                    {address.label}
                    {address.is_default && <span className="rounded-full bg-brand/5 px-2 py-0.5 text-xs text-brand">Utama</span>}
                  </p>
                  <p className="mt-1">{address.recipient_name} · {address.phone}</p>
                  <p className="mt-1 text-slate-600">{address.full_text}</p>
                </div>
                <div className="flex items-center gap-1">
                  {!address.is_default && (
                    <button onClick={() => makeDefault(address)} className="btn btn-secondary px-3 py-1.5 text-xs">Jadikan Utama</button>
                  )}
                  <button type="button" aria-label={`Edit alamat ${address.label}`} onClick={() => setEditing(address)} className="grid size-11 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-brand focus-visible:outline-2 focus-visible:outline-brand"><Pencil className="size-4" /></button>
                  <button type="button" aria-label={`Hapus alamat ${address.label}`} onClick={() => remove(address)} className="grid size-11 place-items-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-brand"><Trash2 className="size-4" /></button>
                </div>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
