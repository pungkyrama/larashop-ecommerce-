import { CreditCard, RefreshCw } from 'lucide-react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { useSearchParams } from 'react-router'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage } from '../lib/format'
import Notice from './Notice'

const isUnfinished = (payment) => ['open', 'pending'].includes(payment?.status)

/**
 * Bayar online lewat halaman Midtrans. Alamat halaman ini setelah pembeli kembali tidak dipercaya,
 * jadi hasilnya selalu ditanyakan ke server.
 */
export default function OnlinePayment({ order, onUpdated }) {
  const toast = useToast()
  const [searchParams, setSearchParams] = useSearchParams()
  const [busy, setBusy] = useState(null) // 'open' | 'check'
  const [problem, setProblem] = useState(null)
  const checked = useRef(false)
  const payment = order.online_payment

  const check = useCallback(async () => {
    setBusy('check')
    setProblem(null)
    try {
      const { data } = await api.post(`/orders/${order.id}/payment/online/check`)
      onUpdated(data.data)
      return data.data
    } catch (error) {
      setProblem(errorMessage(error))
    } finally {
      setBusy(null)
    }
  }, [order.id, onUpdated])

  // Periksa sekali saat halaman dibuka, misalnya setelah pembeli kembali dari halaman Midtrans
  useEffect(() => {
    if (checked.current || !isUnfinished(payment)) return
    checked.current = true
    check().then((updated) => {
      if (updated?.status === 'paid') toast.success('Pembayaran sudah kami terima.')
      if (searchParams.has('transaction_status')) setSearchParams({}, { replace: true })
    })
  }, [payment, check, toast, searchParams, setSearchParams])

  // Tombol "kembali" browser bisa menampilkan lagi halaman ini dari memori, lengkap dengan tombol yang masih menunggu
  useEffect(() => {
    const handleReturn = (event) => event.persisted && check()
    window.addEventListener('pageshow', handleReturn)
    return () => window.removeEventListener('pageshow', handleReturn)
  }, [check])

  const open = async () => {
    setBusy('open')
    setProblem(null)
    try {
      const { data } = await api.post(`/orders/${order.id}/payment/online`)
      window.location.assign(data.data.redirect_url)
    } catch (error) {
      setProblem(errorMessage(error))
      setBusy(null)
      // Pesanan mungkin sudah lunas atau dibatalkan dari tempat lain
      if (error.response?.status === 403) check()
    }
  }

  const manualCheck = async () => {
    const updated = await check()
    if (updated?.status === 'paid') toast.success('Pembayaran sudah kami terima.')
    else if (updated) toast.success('Belum ada pembayaran yang masuk.')
  }

  return (
    <div>
      <h2 className="flex items-center gap-2 font-semibold"><CreditCard className="size-5 text-brand" /> Bayar online</h2>
      <p className="mt-2 text-sm text-ink/70">
        {payment?.status === 'pending'
          ? `Menunggu pembayaran lewat ${payment.method}. Status pesanan berubah sendiri setelah uangnya masuk.`
          : 'QRIS, e-wallet, virtual account, kartu, atau gerai ritel. Tidak perlu mengunggah bukti.'}
      </p>
      <div className="mt-4 flex flex-wrap gap-3">
        <button type="button" onClick={open} disabled={Boolean(busy)} className="btn btn-primary">
          {busy === 'open' ? 'Membuka halaman...' : isUnfinished(payment) ? 'Lanjutkan pembayaran' : 'Bayar sekarang'}
        </button>
        {isUnfinished(payment) && (
          <button type="button" onClick={manualCheck} disabled={Boolean(busy)} className="btn btn-secondary">
            <RefreshCw className={`size-4 ${busy === 'check' ? 'animate-spin' : ''}`} /> {busy === 'check' ? 'Memeriksa...' : 'Cek status'}
          </button>
        )}
      </div>
      {problem && <Notice tone="error" className="mt-4">{problem}</Notice>}
      <p className="mt-3 text-xs text-ink/70">Mode uji Midtrans. Jangan membayar dengan uang sungguhan.</p>
    </div>
  )
}
