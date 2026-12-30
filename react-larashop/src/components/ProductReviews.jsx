import { MessageSquare } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatDate, validationErrors } from '../lib/format'
import ErrorState from './ErrorState'
import Input from './Input'
import Rating from './Rating'
import { Spinner } from './Spinner'

export default function ProductReviews({ slug, canReview, onReviewed }) {
  const toast = useToast()
  const [reviews, setReviews] = useState([])
  const [meta, setMeta] = useState(null)
  const [form, setForm] = useState({ rating: 5, comment: '' })
  const [photos, setPhotos] = useState([])
  const [photoError, setPhotoError] = useState(null)
  const [submitting, setSubmitting] = useState(false)
  const [loadError, setLoadError] = useState(null)

  const loadReviews = async (page = 1, signal) => {
    setLoadError(null)
    try {
      const { data } = await api.get(`/products/${slug}/reviews`, { params: { page }, signal })
      setReviews((current) => (page === 1 ? data.data : [...current, ...data.data]))
      setMeta(data.meta)
    } catch (error) {
      if (!signal?.aborted) setLoadError(error)
    }
  }

  useEffect(() => {
    const controller = new AbortController()
    loadReviews(1, controller.signal)
    return () => controller.abort()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [slug])

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSubmitting(true)
    setPhotoError(null)

    const body = new FormData()
    Object.entries(form).forEach(([name, value]) => body.append(name, value))
    photos.forEach((photo) => body.append('photos[]', photo))

    try {
      const { data } = await api.post(`/products/${slug}/reviews`, body)
      setReviews((current) => [data.data, ...current])
      toast.success(data.message)
      setMeta((current) => current && { ...current, total: current.total + 1 })
      onReviewed(form.rating)
    } catch (error) {
      const rejected = Object.entries(validationErrors(error)).find(([name]) => name.startsWith('photos'))?.[1][0]
      if (rejected) setPhotoError(rejected)
      else toast.error(errorMessage(error))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <section id="reviews" className="card p-5 sm:p-6">
      <h2 className="text-lg font-semibold">Ulasan Pembeli {meta && <span className="text-ink/70">({meta.total})</span>}</h2>

      {canReview && (
        <form onSubmit={handleSubmit} className="mt-5 space-y-3 rounded-xl bg-brand/5 p-4">
          <p className="text-sm font-medium">Bagaimana pengalaman Anda dengan produk ini?</p>
          <div className="flex gap-1">
            {[1, 2, 3, 4, 5].map((star) => (
              <button type="button" key={star} aria-label={`${star} bintang`} aria-pressed={star === form.rating} onClick={() => setForm({ ...form, rating: star })} className="size-11 text-2xl leading-none">
                <span className={star <= form.rating ? 'text-amber-600' : 'text-ink/25'}>★</span>
              </button>
            ))}
          </div>
          <textarea value={form.comment} onChange={(e) => setForm({ ...form, comment: e.target.value })} rows={3} aria-label="Ulasan" placeholder="Tulis ulasan Anda..." maxLength={1000} className="input" />
          <Input
            label="Foto (boleh dikosongkan)"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            multiple
            onChange={(event) => setPhotos([...event.target.files])}
            error={photoError}
            hint="Paling banyak 4 foto, masing-masing 5 MB. Foto tampil setelah diperiksa petugas."
          />
          <button disabled={submitting} className="btn btn-primary">{submitting ? 'Mengirim...' : 'Kirim Ulasan'}</button>
        </form>
      )}

      <div className="mt-5 divide-y divide-ink/10">
        {!meta && !loadError && (
          <p role="status" className="flex items-center gap-2 py-6 text-sm text-ink/70">
            <Spinner className="size-4" /> Memuat ulasan...
          </p>
        )}
        {meta && reviews.length === 0 && (
          <p className="flex items-center gap-2 py-6 text-sm text-ink/70">
            <MessageSquare className="size-4" /> Belum ada ulasan untuk produk ini.
          </p>
        )}
        {reviews.map((review) => (
          <div key={review.id} className="flex gap-4 py-5">
            <img src={review.user.avatar_url} alt="" className="size-10 rounded-full" />
            <div className="min-w-0">
              <p className="text-sm font-semibold">{review.user.name}</p>
              <div className="mt-1 flex items-center gap-2">
                <Rating value={review.rating} size="size-3.5" />
                <span className="text-xs text-ink/70">{formatDate(review.created_at, false)}</span>
              </div>
              {review.comment && <p className="mt-2 text-sm text-ink/70">{review.comment}</p>}
              {review.photos.length > 0 && (
                <ul className="mt-3 flex flex-wrap gap-2">
                  {review.photos.map((photo, index) => (
                    <li key={photo.id}>
                      <a href={photo.url} target="_blank" rel="noopener" className="block overflow-hidden rounded-xl">
                        <img src={photo.url} alt={`Foto ${index + 1} dari ${review.user.name}, buka ukuran penuh`} width="96" height="96" loading="lazy" className="size-24 bg-ink/5 object-cover" />
                      </a>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </div>
        ))}
      </div>

      {loadError && (
        <ErrorState title="Ulasan gagal dimuat" error={loadError} onRetry={() => loadReviews(meta ? meta.current_page + 1 : 1)} className="mt-2 py-8" />
      )}

      {meta && !loadError && meta.current_page < meta.last_page && (
        <button onClick={() => loadReviews(meta.current_page + 1)} className="btn btn-secondary mt-2 w-full">Lihat ulasan lainnya</button>
      )}
    </section>
  )
}
