import { Receipt } from 'lucide-react'
import { Link, useSearchParams } from 'react-router'
import EmptyState from '../components/EmptyState'
import ErrorState from '../components/ErrorState'
import Pagination from '../components/Pagination'
import ReorderButton from '../components/ReorderButton'
import { PageLoader } from '../components/Spinner'
import StatusBadge from '../components/StatusBadge'
import { formatDate, formatRupiah } from '../lib/format'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'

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
  usePageTitle('Pesanan Saya')
  const [searchParams, setSearchParams] = useSearchParams()
  const status = searchParams.get('status') ?? ''
  const { data, error, retry } = useApi('/orders', Object.fromEntries(searchParams))
  const orders = data?.data

  return (
    <div className="container-page pt-2 pb-8 md:pt-4">
      <h1 className="section-title mb-6">Pesanan Saya</h1>

      <div className="no-scrollbar -mx-1 mb-5 flex gap-2 overflow-x-auto p-1">
        {tabs.map((tab) => (
          <button
            key={tab.value}
            onClick={() => setSearchParams(tab.value ? { status: tab.value } : {})}
            className={`rounded-full px-4 py-2 text-sm font-medium whitespace-nowrap transition ${
              status === tab.value ? 'bg-brand text-white' : 'bg-white text-ink/70 ring-1 ring-ink/10 hover:bg-ink/5'
            }`}
          >
            {tab.label}
          </button>
        ))}
      </div>

      {error ? (
        <ErrorState title="Pesanan gagal dimuat" error={error} onRetry={retry} />
      ) : !orders ? (
        <PageLoader />
      ) : orders.length === 0 ? (
        <EmptyState icon={Receipt} title="Belum ada pesanan" description="Pesanan yang Anda buat akan muncul di sini." action={<Link to="/products" className="btn btn-primary">Belanja Sekarang</Link>} />
      ) : (
        <div className="space-y-4">
          {orders.map((order) => (
            <article key={order.id} className="card transition hover:border-brand/30 hover:shadow-lg hover:shadow-ink/5">
              <Link to={`/orders/${order.id}`} className="block rounded-[inherit] p-5">
                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-ink/10 pb-4">
                  <div>
                    <p className="font-semibold">{order.invoice_number}</p>
                    <p className="text-xs text-ink/70">{formatDate(order.created_at)}</p>
                  </div>
                  <StatusBadge status={order.status} label={order.status_label} />
                </div>
                <div className="flex items-center gap-4 pt-4">
                  <img src={order.items[0]?.thumbnail_url} alt="" className="size-16 rounded-xl bg-ink/5 object-cover" />
                  <div className="flex-1 text-sm">
                    <p className="font-medium">{order.items[0]?.product_name}</p>
                    {order.items_count > 1 && <p className="text-ink/70">+{order.items_count - 1} produk lainnya</p>}
                  </div>
                  <div className="text-right">
                    <p className="text-xs text-ink/70">Total Belanja</p>
                    <p className="font-bold">{formatRupiah(order.total)}</p>
                  </div>
                </div>
              </Link>
              {order.status === 'completed' && (
                <div className="flex justify-end px-5 pb-5"><ReorderButton orderId={order.id} /></div>
              )}
            </article>
          ))}
          <Pagination meta={data.meta} onChange={(page) => setSearchParams({ ...Object.fromEntries(searchParams), page })} />
        </div>
      )}
    </div>
  )
}
