import { Receipt } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import EmptyState from '../components/EmptyState'
import Pagination from '../components/Pagination'
import { PageLoader } from '../components/Spinner'
import StatusBadge from '../components/StatusBadge'
import api from '../lib/api'
import { formatDate, formatRupiah } from '../lib/format'

const tabs = [
  { value: '', label: 'Semua' },
  { value: 'pending', label: 'Belum Bayar' },
  { value: 'paid', label: 'Dibayar' },
  { value: 'processing', label: 'Diproses' },
  { value: 'shipped', label: 'Dikirim' },
  { value: 'completed', label: 'Selesai' },
  { value: 'cancelled', label: 'Dibatalkan' },
]

export default function Orders() {
  const [searchParams, setSearchParams] = useSearchParams()
  const [orders, setOrders] = useState(null)
  const [meta, setMeta] = useState(null)
  const status = searchParams.get('status') ?? ''

  useEffect(() => {
    setOrders(null)
    api.get('/orders', { params: Object.fromEntries(searchParams) }).then(({ data }) => {
      setOrders(data.data)
      setMeta(data.meta)
    })
  }, [searchParams])

  return (
    <div className="container-page py-8">
      <h1 className="mb-6 text-2xl font-bold tracking-tight sm:text-3xl">Pesanan Saya</h1>

      <div className="mb-6 flex gap-2 overflow-x-auto pb-1">
        {tabs.map((tab) => (
          <button
            key={tab.value}
            onClick={() => setSearchParams(tab.value ? { status: tab.value } : {})}
            className={`rounded-full px-4 py-2 text-sm font-medium whitespace-nowrap transition ${
              status === tab.value ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50'
            }`}
          >
            {tab.label}
          </button>
        ))}
      </div>

      {!orders ? (
        <PageLoader />
      ) : orders.length === 0 ? (
        <EmptyState icon={Receipt} title="Belum ada pesanan" description="Pesanan yang Anda buat akan muncul di sini." action={<Link to="/products" className="btn btn-primary">Belanja Sekarang</Link>} />
      ) : (
        <div className="space-y-4">
          {orders.map((order) => (
            <Link key={order.id} to={`/orders/${order.id}`} className="card block p-5 transition hover:border-indigo-200 hover:shadow-lg hover:shadow-slate-200/60">
              <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                  <p className="font-semibold">{order.invoice_number}</p>
                  <p className="text-xs text-slate-500">{formatDate(order.created_at)}</p>
                </div>
                <StatusBadge status={order.status} label={order.status_label} />
              </div>
              <div className="flex items-center gap-4 pt-4">
                <img src={order.items[0]?.thumbnail_url} alt="" className="size-16 rounded-xl bg-slate-100 object-cover" />
                <div className="flex-1 text-sm">
                  <p className="font-medium">{order.items[0]?.product_name}</p>
                  {order.items_count > 1 && <p className="text-slate-500">+{order.items_count - 1} produk lainnya</p>}
                </div>
                <div className="text-right">
                  <p className="text-xs text-slate-500">Total Belanja</p>
                  <p className="font-bold">{formatRupiah(order.total)}</p>
                </div>
              </div>
            </Link>
          ))}
          <Pagination meta={meta} onChange={(page) => setSearchParams({ ...Object.fromEntries(searchParams), page })} />
        </div>
      )}
    </div>
  )
}
