import { Bell } from 'lucide-react'
import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import EmptyState from '../components/EmptyState'
import ErrorState from '../components/ErrorState'
import Pagination from '../components/Pagination'
import { PageLoader } from '../components/Spinner'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatDate } from '../lib/format'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'

export default function Notifications() {
  usePageTitle('Notifikasi')
  const toast = useToast()
  const { user, setUser } = useAuth()
  const [searchParams, setSearchParams] = useSearchParams()
  const { data, error, retry, setData } = useApi('/notifications', Object.fromEntries(searchParams))
  const [saving, setSaving] = useState(false)
  const notifications = data?.data

  const showUnread = (response) => setUser((current) => current && { ...current, unread_notifications: response.data.data.unread })

  // Halaman tujuannya langsung terbuka. Jika penandanya gagal tersimpan, notifikasi ini hanya tetap terlihat baru.
  const markRead = (notification) => {
    if (!notification.is_read) api.post(`/notifications/${notification.id}/read`).then(showUnread).catch(() => {})
  }

  const markAllRead = async () => {
    setSaving(true)
    try {
      showUnread(await api.post('/notifications/read'))
      setData((current) => ({ ...current, data: current.data.map((item) => ({ ...item, is_read: true })) }))
    } catch (failure) {
      toast.error(errorMessage(failure))
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="container-page max-w-3xl pt-2 pb-8 md:pt-4">
      <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 className="section-title">Notifikasi</h1>
        {user.unread_notifications > 0 && (
          <button type="button" onClick={markAllRead} disabled={saving} className="btn btn-secondary">Tandai semua dibaca</button>
        )}
      </div>

      {error ? (
        <ErrorState title="Notifikasi gagal dimuat" error={error} onRetry={retry} />
      ) : !notifications ? (
        <PageLoader />
      ) : notifications.length === 0 ? (
        <EmptyState icon={Bell} title="Belum ada notifikasi" description="Kabar tentang pesanan dan retur Anda akan muncul di sini." />
      ) : (
        <>
          <ul className="card divide-y divide-ink/10 overflow-hidden">
            {notifications.map((notification) => (
              <li key={notification.id}>
                <Link
                  to={notification.path}
                  onClick={() => markRead(notification)}
                  className={`flex gap-3 p-5 transition hover:bg-ink/5 focus-visible:-outline-offset-2 ${notification.is_read ? '' : 'bg-brand/5'}`}
                >
                  <span aria-hidden="true" className={`mt-1.5 size-2 shrink-0 rounded-full ${notification.is_read ? '' : 'bg-brand'}`} />
                  <span className="min-w-0 text-sm">
                    <span className="block font-semibold break-words">
                      {notification.title}
                      {!notification.is_read && <span className="sr-only"> (belum dibaca)</span>}
                    </span>
                    <span className="block break-words text-ink/70">{notification.body}</span>
                    <span className="mt-1 block text-xs text-ink/70">{formatDate(notification.created_at)}</span>
                  </span>
                </Link>
              </li>
            ))}
          </ul>
          <Pagination meta={data.meta} onChange={(page) => setSearchParams({ page })} />
        </>
      )}
    </div>
  )
}
