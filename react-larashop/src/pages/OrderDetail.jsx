import { CircleCheck, Clock, Landmark, TriangleAlert, Upload } from 'lucide-react'
import { useCallback, useEffect, useState } from 'react'
import { Link, useParams } from 'react-router'
import ErrorState from '../components/ErrorState'
import Input from '../components/Input'
import Notice from '../components/Notice'
import OnlinePayment from '../components/OnlinePayment'
import OrderReturns from '../components/OrderReturns'
import ReorderButton from '../components/ReorderButton'
import { PageLoader } from '../components/Spinner'
import StatusBadge from '../components/StatusBadge'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatDate, formatRupiah, validationErrors } from '../lib/format'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import NotFound from './NotFound'

const steps = [
  { value: 'pending', label: 'Dibuat' },
  { value: 'paid', label: 'Dibayar' },
  { value: 'processing', label: 'Diproses' },
  { value: 'shipped', label: 'Dikirim' },
  { value: 'completed', label: 'Selesai' },
]

export default function OrderDetail() {
  const { id } = useParams()
  const toast = useToast()
  const { data: response, error, retry, setData } = useApi(`/orders/${id}`)
  const order = response?.data
  usePageTitle(order?.invoice_number)
  const setOrder = useCallback((updated) => setData((current) => ({ ...current, data: updated })), [setData])

  // Aksi tombol: cancel / complete
  const runAction = async (action, confirmText) => {
    if (!window.confirm(confirmText)) return
    try {
      const { data } = await api.post(`/orders/${id}/${action}`)
      setOrder(data.data)
      toast.success(data.message)
    } catch (error) {
      toast.error(errorMessage(error))
      if (error.response?.status === 422) retry() // statusnya baru saja berubah, misalnya sudah dibayar
    }
  }

  // Hanya 404 / 403 yang berarti pesanan tidak ada. Gangguan jaringan bisa dicoba lagi.
  if ([403, 404].includes(error?.response?.status)) return <NotFound />
  if (error) {
    return (
      <div className="container-page pt-2 pb-8 md:pt-4">
        <ErrorState title="Pesanan gagal dimuat" error={error} onRetry={retry} />
      </div>
    )
  }
  if (!order) return <PageLoader />

  const currentStep = steps.findIndex((step) => step.value === order.status)

  return (
    <div className="container-page max-w-5xl space-y-6 pt-2 pb-8 md:pt-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <Link to="/orders" className="text-sm text-ink/70 hover:text-brand">&larr; Pesanan Saya</Link>
          <h1 className="section-title mt-1 break-words">{order.invoice_number}</h1>
          <p className="text-sm text-ink/70">Dibuat {formatDate(order.created_at)}</p>
        </div>
        <StatusBadge status={order.status} label={order.status_label} />
      </div>

      {order.online_payment?.notice && <Notice>{order.online_payment.notice}</Notice>}

      {/* ========== PROGRESS STATUS ========== */}
      {order.status === 'cancelled' ? (
        <div className="card border-rose-200 bg-rose-50 p-5 text-sm text-rose-700">Pesanan ini telah dibatalkan.</div>
      ) : (
        <div className="card p-6">
          <ol className="grid grid-cols-5">
            {steps.map((step, index) => (
              <li key={step.value} className="relative flex flex-col items-center gap-2 text-center">
                {index > 0 && <span className={`absolute top-4 right-1/2 h-0.5 w-full ${index <= currentStep ? 'bg-brand' : 'bg-ink/15'}`} />}
                <span className={`relative z-10 grid size-8 place-items-center rounded-full text-xs font-bold ${index <= currentStep ? 'bg-brand text-white' : 'bg-ink/5 text-ink/70'}`}>
                  {index < currentStep ? <CircleCheck className="size-4" /> : index + 1}
                </span>
                <span className={`text-xs font-medium ${index <= currentStep ? 'text-ink' : 'text-ink/70'}`}>{step.label}</span>
              </li>
            ))}
          </ol>
        </div>
      )}

      <div className="grid gap-6 lg:grid-cols-[1fr_340px]">
        <div className="space-y-6">
          {/* ========== PEMBAYARAN ========== */}
          {order.status === 'pending' && <PaymentSection order={order} onUpdated={setOrder} />}

          {/* ========== ITEM ========== */}
          <section className="card divide-y divide-ink/10">
            {order.items.map((item) => (
              <div key={item.id} className="flex items-center gap-3 p-4 sm:gap-4 sm:p-5">
                <img src={item.thumbnail_url} alt="" className="size-14 shrink-0 rounded-xl bg-ink/5 object-cover sm:size-16" />
                <div className="min-w-0 flex-1 text-sm">
                  <p className="font-semibold">{item.product_name}</p>
                  {item.variant_label && <p>{item.variant_label}</p>}
                  <p className="text-ink/70">{item.quantity} x {formatRupiah(item.price)}</p>
                  {order.status === 'completed' && item.product_slug && (
                    <Link to={`/products/${item.product_slug}`} className="mt-1 inline-block text-xs font-semibold text-brand">Beri ulasan &rarr;</Link>
                  )}
                </div>
                <p className="font-semibold">{formatRupiah(item.subtotal)}</p>
              </div>
            ))}
            <dl className="space-y-2 p-5 text-sm">
              <div className="flex justify-between"><dt className="text-ink/70">Subtotal</dt><dd>{formatRupiah(order.subtotal)}</dd></div>
              {order.discount > 0 && (
                <div className="flex justify-between text-emerald-700"><dt>Diskon {order.coupon_code && `(${order.coupon_code})`}</dt><dd>-{formatRupiah(order.discount)}</dd></div>
              )}
              <div className="flex justify-between"><dt className="text-ink/70">Ongkir {order.courier_name}</dt><dd>{formatRupiah(order.shipping_cost)}</dd></div>
              <div className="flex justify-between border-t border-ink/10 pt-3 text-base font-bold"><dt>Total</dt><dd>{formatRupiah(order.total)}</dd></div>
            </dl>
          </section>

          <OrderReturns order={order} onUpdated={setOrder} />
        </div>

        <aside className="space-y-6">
          <section className="card space-y-3 p-5 text-sm">
            <h2 className="font-semibold">Pengiriman</h2>
            <p className="font-medium">{order.recipient_name} · {order.phone}</p>
            <p className="text-ink/70">{order.shipping_address}</p>
            {order.courier_name && <p>{order.courier_name}{order.shipping_estimate && `, estimasi ${order.shipping_estimate}`}</p>}
            {order.shipment?.tracking_number && (
              <p className="rounded-lg bg-ink/5 p-3">No. Resi: <b className="font-mono">{order.shipment.tracking_number}</b></p>
            )}
            {order.notes && <p className="rounded-lg bg-amber-50 p-3 text-amber-800">Catatan: {order.notes}</p>}
          </section>

          {(order.can?.cancel || order.can?.complete) && (
            <section className="card space-y-2 p-5">
              {order.can.complete && (
                <button onClick={() => runAction('complete', 'Konfirmasi pesanan sudah diterima?')} className="btn btn-primary w-full">Pesanan Diterima</button>
              )}
              {order.can.cancel && (
                <button onClick={() => runAction('cancel', 'Yakin ingin membatalkan pesanan ini?')} className="btn btn-danger w-full">Batalkan Pesanan</button>
              )}
            </section>
          )}

          {order.status !== 'pending' && <ReorderButton orderId={order.id} className="w-full" />}

          <section className="card p-5">
            <h2 className="mb-4 font-semibold">Riwayat</h2>
            <ol className="space-y-4 border-l border-ink/10 pl-4">
              {order.histories.map((history, index) => (
                <li key={index} className="relative text-sm">
                  <span className="absolute top-1.5 -left-[21px] size-2 rounded-full bg-brand ring-4 ring-white" />
                  <p className="font-medium">{history.status_label}</p>
                  <p className="text-ink/70">{history.note}</p>
                  <p className="text-xs text-ink/70">{formatDate(history.created_at)}</p>
                </li>
              ))}
            </ol>
          </section>
        </aside>
      </div>
    </div>
  )
}

function PaymentSection({ order, onUpdated }) {
  const toast = useToast()
  const [form, setForm] = useState({ bank_name: '', account_name: '', proof: null })
  const [errors, setErrors] = useState({})
  const [uploading, setUploading] = useState(false)
  const payment = order.payment

  const handleSubmit = async (event) => {
    event.preventDefault()
    setUploading(true)
    setErrors({})

    // Upload file wajib memakai FormData (multipart/form-data)
    const body = new FormData()
    body.append('bank_name', form.bank_name)
    body.append('account_name', form.account_name)
    if (form.proof) body.append('proof', form.proof)

    try {
      const { data } = await api.post(`/orders/${order.id}/payment`, body)
      onUpdated(data.data)
      toast.success(data.message)
    } catch (error) {
      setErrors(validationErrors(error))
      toast.error(errorMessage(error))
    } finally {
      setUploading(false)
    }
  }

  return (
    <section className="card space-y-5 p-6">
      {/* Selama bukti diperiksa server tidak mengirim tenggat, karena pesanan tidak akan dibatalkan otomatis */}
      {order.payment_deadline && (
        <div className="flex items-start gap-3 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
          <Clock className="mt-0.5 size-5 shrink-0" />
          <p>
            {payment?.status === 'rejected' ? 'Unggah ulang bukti transfer' : 'Selesaikan pembayaran'} sebelum{' '}
            <b>{formatDate(order.payment_deadline)}</b> atau pesanan akan dibatalkan otomatis.
          </p>
        </div>
      )}

      {order.can?.pay_online && (
        <div className="border-b border-ink/10 pb-6">
          <OnlinePayment order={order} onUpdated={onUpdated} />
        </div>
      )}

      <div>
        <h2 className="mb-3 flex items-center gap-2 font-semibold"><Landmark className="size-5 text-brand" /> {order.can?.pay_online ? 'Atau transfer ke rekening berikut' : 'Transfer ke rekening berikut'}</h2>
        <p className="mb-3 flex items-start gap-3 rounded-xl bg-rose-50 p-4 text-sm font-semibold text-rose-800">
          <TriangleAlert className="mt-0.5 size-5 shrink-0" /> Contoh, jangan transfer. Toko ini proyek portofolio dan nomor rekening di bawah bukan milik toko.
        </p>
        <div className="grid gap-3 sm:grid-cols-2">
          {order.bank_accounts?.map((account) => (
            <div key={account.number} className="rounded-xl bg-ink/5 p-4 text-sm">
              <p className="font-semibold">{account.bank}</p>
              <p className="font-mono text-lg tracking-wider">{account.number}</p>
              <p className="text-ink/70">a.n. {account.name}</p>
            </div>
          ))}
        </div>
        <p className="mt-3 text-sm">Jumlah transfer: <b className="text-brand">{formatRupiah(order.total)}</b></p>
      </div>

      {payment?.has_proof && (
        <div className={`rounded-xl p-4 text-sm ${payment.status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-sky-50 text-sky-700'}`}>
          {payment.status === 'rejected'
            ? `Bukti pembayaran ditolak admin${payment.rejection_reason ? `: ${payment.rejection_reason}` : ''}. Silakan unggah ulang bukti yang benar.`
            : 'Bukti pembayaran sudah diunggah dan sedang diverifikasi admin.'}{' '}
          <ProofPreview key={order.histories[0]?.created_at} orderId={order.id} />
        </div>
      )}

      {order.can?.pay && (
        <form onSubmit={handleSubmit} className="grid gap-4 border-t border-ink/10 pt-5 sm:grid-cols-2">
          <Input label="Bank Pengirim" placeholder="BCA" value={form.bank_name} onChange={(e) => setForm({ ...form, bank_name: e.target.value })} error={errors.bank_name} />
          <Input label="Nama Pemilik Rekening" value={form.account_name} onChange={(e) => setForm({ ...form, account_name: e.target.value })} error={errors.account_name} />
          <div className="sm:col-span-2">
            <label className="label">Bukti Transfer</label>
            <input type="file" accept="image/*" onChange={(e) => setForm({ ...form, proof: e.target.files[0] })}
              className="block w-full text-sm text-ink/70 file:mr-4 file:rounded-lg file:border-0 file:bg-brand/5 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand" />
            {errors.proof && <p className="mt-1.5 text-xs text-rose-700">{errors.proof[0]}</p>}
          </div>
          <button disabled={uploading} className="btn btn-primary sm:col-span-2">
            <Upload className="size-4" /> {uploading ? 'Mengunggah...' : payment?.has_proof ? 'Unggah Ulang Bukti' : 'Kirim Bukti Pembayaran'}
          </button>
        </form>
      )}
    </section>
  )
}

// Bukti transfer bersifat privat, jadi gambarnya diambil lewat axios supaya token login ikut terkirim
function ProofPreview({ orderId }) {
  const toast = useToast()
  const [url, setUrl] = useState(null)
  const [loading, setLoading] = useState(false)

  // Lepaskan gambar dari memori saat ditutup atau pindah halaman
  useEffect(() => () => url && URL.revokeObjectURL(url), [url])

  const toggle = async () => {
    if (url) return setUrl(null)
    setLoading(true)
    try {
      const { data } = await api.get(`/orders/${orderId}/payment/proof`, { responseType: 'blob' })
      setUrl(URL.createObjectURL(data))
    } catch (error) {
      toast.error(error.response?.status === 404 ? 'Berkas bukti tidak ditemukan.' : errorMessage(error))
    } finally {
      setLoading(false)
    }
  }

  return (
    <>
      <button type="button" onClick={toggle} disabled={loading} aria-expanded={Boolean(url)} className="font-semibold underline">
        {loading ? 'Memuat...' : url ? 'Tutup bukti' : 'Lihat bukti'}
      </button>
      {url && <img src={url} alt="Bukti transfer Anda" className="mt-3 max-h-80 rounded-lg" />}
    </>
  )
}
