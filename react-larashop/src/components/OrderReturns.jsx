import { Undo2 } from 'lucide-react'
import { useState } from 'react'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatDate, formatRupiah } from '../lib/format'
import { useSubmit } from '../lib/useSubmit'
import Input from './Input'
import Notice from './Notice'

const statusStyles = {
  requested: 'bg-amber-50 text-amber-700 ring-amber-600/20',
  approved: 'bg-sky-50 text-sky-700 ring-sky-600/20',
  received: 'bg-sky-50 text-sky-700 ring-sky-600/20',
  refunded: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
  rejected: 'bg-rose-50 text-rose-700 ring-rose-600/20',
  cancelled: 'bg-ink/5 text-ink/70 ring-ink/15',
}

/** Retur yang sudah diajukan dan formulir untuk mengajukan yang baru. */
export default function OrderReturns({ order, onUpdated }) {
  const [open, setOpen] = useState(false)
  const form = order.return_form

  if (!form && !order.returns?.length) return null

  const handleSent = (updated) => {
    setOpen(false)
    onUpdated(updated)
  }

  return (
    <section className="card space-y-5 p-5 sm:p-6">
      <h2 className="flex items-center gap-2 font-semibold"><Undo2 className="size-5 text-brand" /> Retur</h2>

      {order.returns?.map((item) => <ReturnCard key={item.id} item={item} onUpdated={onUpdated} />)}

      {form && !open && (
        <div className="space-y-3 text-sm">
          <p className="text-ink/70">
            Ada masalah dengan barangnya? Anda bisa mengajukan retur sampai <b className="text-ink">{formatDate(form.deadline)}</b>.
          </p>
          <button type="button" onClick={() => setOpen(true)} className="btn btn-secondary">Ajukan Retur</button>
        </div>
      )}
      {form && open && <ReturnForm order={order} onSent={handleSent} onClose={() => setOpen(false)} />}
    </section>
  )
}

function ReturnCard({ item, onUpdated }) {
  const toast = useToast()
  const [busy, setBusy] = useState(false)

  const cancel = async () => {
    if (!window.confirm('Batalkan pengajuan retur ini?')) return
    setBusy(true)
    try {
      const { data } = await api.post(`/returns/${item.id}/cancel`)
      onUpdated(data.data)
      toast.success(data.message)
    } catch (error) {
      toast.error(error.response?.status === 403 ? 'Retur ini sudah ditinjau toko. Muat ulang halaman.' : errorMessage(error))
      setBusy(false)
    }
  }

  return (
    <article className="space-y-3 rounded-xl p-4 text-sm ring-1 ring-ink/10">
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div>
          <h3 className="font-semibold">{item.number}</h3>
          <p className="text-xs text-ink/70">Diajukan {formatDate(item.created_at)}</p>
        </div>
        <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ${statusStyles[item.status]}`}>{item.status_label}</span>
      </div>
      <p>{item.status_note}</p>
      {item.staff_note && <p className="rounded-lg bg-ink/5 p-3">Pesan toko: {item.staff_note}</p>}
      {item.send_to && <p className="rounded-lg bg-ink/5 p-3">Kirim ke: {item.send_to}. Tulis nomor retur di paketnya.</p>}
      <ul className="text-ink/70">
        {item.items.map((line) => (
          <li key={line.id}>{line.quantity} x {line.product_name}{line.variant_label && `, ${line.variant_label}`}</li>
        ))}
      </ul>
      <p className="text-ink/70">Alasan: {item.reason_label}</p>
      {item.refund_amount !== null && (
        <p>
          Dana kembali: <b>{formatRupiah(item.refund_amount)}</b>
          {item.shipping_refund > 0 && `, termasuk ongkir ${formatRupiah(item.shipping_refund)}`}
          {item.refund_reference && `. Referensi ${item.refund_reference}`}
        </p>
      )}
      {item.can_cancel && (
        <button type="button" onClick={cancel} disabled={busy} className="min-h-11 font-semibold text-rose-700 underline underline-offset-2">
          {busy ? 'Membatalkan...' : 'Batalkan pengajuan'}
        </button>
      )}
    </article>
  )
}

function ReturnForm({ order, onSent, onClose }) {
  const toast = useToast()
  const { refund_options: options, reasons, shipping_refundable: shippingRefundable } = order.return_form
  const [quantities, setQuantities] = useState({})
  const [photos, setPhotos] = useState([])
  const [values, setValues] = useState({
    reason: '',
    description: '',
    bank_name: order.payment?.bank_name ?? '',
    account_number: '',
    account_name: order.payment?.account_name ?? '',
  })
  const field = (name) => ({ value: values[name], onChange: (event) => setValues({ ...values, [name]: event.target.value }), error: errors[name], required: true })

  const chosen = Object.entries(quantities).filter(([, quantity]) => quantity > 0)
  const goods = chosen.reduce((total, [id, quantity]) => total + options[id][quantity - 1], 0)
  const storeFault = reasons.find((reason) => reason.value === values.reason)?.store_fault

  const { loading, errors, message, submit } = useSubmit(async () => {
    const body = new FormData()
    chosen.forEach(([id, quantity], index) => {
      body.append(`items[${index}][id]`, id)
      body.append(`items[${index}][quantity]`, quantity)
    })
    Object.entries(values).forEach(([name, value]) => body.append(name, value))
    photos.forEach((photo) => body.append('photos[]', photo))

    const { data } = await api.post(`/orders/${order.id}/returns`, body)
    toast.success(data.message)
    onSent(data.data)
  })
  const photoError = Object.entries(errors).find(([name]) => name.startsWith('photos'))?.[1][0]
  const itemError = Object.entries(errors).find(([name]) => name.startsWith('items'))?.[1][0]

  return (
    <form onSubmit={submit} className="space-y-5 border-t border-ink/10 pt-5">
      <fieldset aria-invalid={itemError ? true : undefined} tabIndex={-1}>
        <legend className="label">Barang yang diretur</legend>
        <ul className="divide-y divide-ink/10 rounded-xl ring-1 ring-ink/10">
          {order.items.filter((item) => options[item.id]).map((item) => (
            <li key={item.id} className="flex items-center gap-3 p-3 text-sm">
              <span className="min-w-0 flex-1">
                <span className="block font-medium break-words">{item.product_name}</span>
                {item.variant_label && <span className="block text-ink/70">{item.variant_label}</span>}
              </span>
              <select
                aria-label={`Jumlah ${item.product_name}${item.variant_label ? `, ${item.variant_label}` : ''} yang diretur`}
                value={quantities[item.id] ?? 0}
                onChange={(event) => setQuantities({ ...quantities, [item.id]: Number(event.target.value) })}
                className="input min-h-11 w-auto shrink-0"
              >
                {[0, ...options[item.id].map((_, index) => index + 1)].map((quantity) => (
                  <option key={quantity} value={quantity}>{quantity === 0 ? 'Tidak' : `${quantity} unit`}</option>
                ))}
              </select>
            </li>
          ))}
        </ul>
        {itemError && <p className="mt-1.5 text-xs text-rose-700">{itemError}</p>}
      </fieldset>

      <Input as="select" label="Alasan" {...field('reason')}>
        <option value="">Pilih alasan</option>
        {reasons.map((reason) => <option key={reason.value} value={reason.value}>{reason.label}</option>)}
      </Input>
      <Input as="textarea" label="Jelaskan masalahnya" rows={3} maxLength={1000} {...field('description')} />
      <Input
        label="Foto barang"
        type="file"
        accept="image/jpeg,image/png,image/webp"
        multiple
        required
        onChange={(event) => setPhotos([...event.target.files])}
        error={photoError}
        hint="1 sampai 4 foto, masing-masing paling besar 5 MB."
      />

      <div className="grid gap-4 sm:grid-cols-2">
        <Input label="Bank untuk pengembalian dana" placeholder="BCA" maxLength={50} {...field('bank_name')} />
        <Input label="Nomor rekening" inputMode="numeric" maxLength={30} {...field('account_number')} />
        <Input label="Nama pemilik rekening" maxLength={100} className="sm:col-span-2" {...field('account_name')} />
      </div>

      {goods > 0 && (
        <p className="rounded-xl bg-ink/5 p-4 text-sm">
          Perkiraan dana kembali: <b>{formatRupiah(goods)}</b>.
          {storeFault && shippingRefundable && order.shipping_cost > 0 && ` Ongkir ${formatRupiah(order.shipping_cost)} ikut dikembalikan jika toko menyatakan kesalahannya dari toko.`}
          {' '}Dana ditransfer setelah barang diterima dan diperiksa.
        </p>
      )}
      {message && <Notice tone="error">{message}</Notice>}

      <div className="flex flex-wrap gap-3">
        <button disabled={loading} className="btn btn-primary">{loading ? 'Mengirim...' : 'Kirim Pengajuan'}</button>
        <button type="button" onClick={onClose} disabled={loading} className="btn btn-secondary">Tutup</button>
      </div>
    </form>
  )
}
