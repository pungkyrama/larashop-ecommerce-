import { Star } from 'lucide-react'

export default function Rating({ value = 0, size = 'size-4' }) {
  return (
    <div role="img" aria-label={`Rating ${value} dari 5`} className="flex items-center gap-0.5">
      {[1, 2, 3, 4, 5].map((star) => (
        <Star key={star} className={`${size} ${star <= Math.round(value) ? 'fill-amber-400 text-amber-400' : 'fill-ink/15 text-ink/15'}`} />
      ))}
    </div>
  )
}
