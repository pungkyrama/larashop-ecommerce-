import { ArrowLeft, ArrowRight, Pause, Play, Plus } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router'
import { formatPrice } from '../lib/format'
import QuickAddButton from './QuickAddButton'

const INTERVAL = 7000
const PRELOAD_DELAY = 2500

/**
 * Slide selebar layar dari banner di panel admin.
 * Foto slide pertama sudah ada di HTML dari Laravel (resources/views/storefront/hero.blade.php), jadi susunannya harus sama.
 *
 * slides: isi GET /banners. category dan product boleh kosong.
 */
export default function Hero({ slides }) {
  const [index, setIndex] = useState(0)
  const [ready, setReady] = useState(false) // foto slide lain menyusul, supaya tidak berebut unduhan dengan produk
  const [playing, setPlaying] = useState(() => !matchMedia('(prefers-reduced-motion: reduce)').matches)
  const [held, setHeld] = useState(false) // berhenti selama ditunjuk atau difokus
  const touch = useRef(null)
  const count = slides.length
  const running = playing && !held && count > 1
  const { product } = slides[index]

  const move = (step) => setIndex((current) => (current + step + count) % count)

  useEffect(() => {
    const timer = setTimeout(() => setReady(true), PRELOAD_DELAY)
    return () => clearTimeout(timer)
  }, [])

  useEffect(() => {
    if (!running) return
    const timer = setInterval(() => !document.hidden && setIndex((current) => (current + 1) % count), INTERVAL)
    return () => clearInterval(timer)
  }, [running, count, index])

  const handleKeyDown = ({ key }) => {
    if (key === 'ArrowLeft') move(-1)
    if (key === 'ArrowRight') move(1)
  }

  const handleTouchEnd = ({ changedTouches: [end] }) => {
    const x = end.clientX - touch.current.clientX
    const y = end.clientY - touch.current.clientY
    if (Math.abs(x) > 48 && Math.abs(x) > Math.abs(y) * 1.5) move(x < 0 ? 1 : -1)
  }

  return (
    <section
      aria-roledescription="carousel"
      aria-label="Koleksi pilihan"
      className="hero"
      onMouseEnter={() => setHeld(true)}
      onMouseLeave={() => setHeld(false)}
      onFocus={() => setHeld(true)}
      onBlur={() => setHeld(false)}
      {...(count > 1 && {
        onKeyDown: handleKeyDown,
        onTouchStart: (event) => (touch.current = event.touches[0]),
        onTouchEnd: handleTouchEnd,
      })}
    >
      {slides.map((slide, position) => (position === 0 || position === index || ready) && slide.image_url && (
        <picture key={slide.id} className={`hero-photo ${position === index ? '' : 'opacity-0'}`}>
          <source media="(max-width: 767px)" srcSet={slide.image_small_url} />
          <img
            src={slide.image_url}
            alt=""
            fetchPriority={position === 0 ? 'high' : 'low'}
            decoding={position === 0 ? 'sync' : 'async'}
          />
        </picture>
      ))}

      <div className="container-page flex flex-col justify-end gap-6 pt-28 pb-6 md:gap-11 md:pb-11">
        <div className="grid" aria-live={running ? 'off' : 'polite'}>
          {slides.map((slide, position) => (
            <div key={slide.id} role="group" aria-roledescription="slide" aria-label={`${position + 1} dari ${count}`} inert={position !== index} className="hero-slide">
              <p className="min-h-6 font-semibold text-gold">{slide.category?.name}</p>
              <h2 className="hero-title mt-2 max-w-[9em] break-words">{slide.title}</h2>
              <p className="mt-3 max-w-lg text-white/88 md:mt-4 md:text-lg">{slide.subtitle}</p>
              <div className="mt-5 flex flex-wrap gap-3 md:mt-7">
                <Link to={slide.link || '/products'} aria-label={`Belanja sekarang: ${slide.title}`} className="btn btn-gold min-h-12 px-6 md:text-base">
                  Belanja sekarang <ArrowRight className="size-5" />
                </Link>
                <Link to="/products" className="btn btn-ghost min-h-12 px-6 md:text-base">Semua produk</Link>
              </div>
            </div>
          ))}
        </div>

        <div className="flex flex-col-reverse gap-4 md:min-h-21 md:flex-row md:items-end md:justify-between">
          {count > 1 && (
            <div className="flex items-center gap-3 text-sm font-semibold tabular-nums max-md:justify-between">
              <button type="button" onClick={() => move(-1)} aria-label="Slide sebelumnya" className="btn-ghost grid size-11 place-items-center rounded-full"><ArrowLeft className="size-5" /></button>
              <span aria-hidden="true">{String(index + 1).padStart(2, '0')}</span>
              <span aria-hidden="true" className="h-0.5 flex-1 bg-white/25 md:w-28">
                <span className="block h-full bg-gold transition-transform duration-500" style={{ width: `${100 / count}%`, transform: `translateX(${index * 100}%)` }} />
              </span>
              <span aria-hidden="true">{String(count).padStart(2, '0')}</span>
              <button type="button" onClick={() => move(1)} aria-label="Slide berikutnya" className="btn-ghost grid size-11 place-items-center rounded-full"><ArrowRight className="size-5" /></button>
              <button type="button" onClick={() => setPlaying(!playing)} aria-label={playing ? 'Hentikan pergantian slide' : 'Putar slide otomatis'} className="btn-ghost grid size-11 place-items-center rounded-full">
                {playing ? <Pause className="size-4" /> : <Play className="size-4" />}
              </button>
            </div>
          )}
          {/* Tempatnya disisakan di ponsel, jadi tulisan tidak bergeser saat produk datang */}
          <div className="min-h-21 md:ml-auto">{product && <HeroProduct key={product.id} product={product} animated={index !== 0 || ready} />}</div>
        </div>
      </div>
    </section>
  )
}

// Kartu slide pertama sudah tampil dari HTML, jadi tidak dianimasikan lagi saat React mengambil alih
function HeroProduct({ product, animated }) {
  const [entrance] = useState(animated ? 'nav-enter' : '')

  return (
    <div className={`${entrance} relative flex items-center gap-3.5 rounded-2xl bg-white p-2.5 text-ink md:max-w-sm`}>
      <img src={product.thumbnail_url} alt="" width="64" height="64" className="size-16 shrink-0 rounded-xl object-cover" />
      <div className="min-w-0 flex-1">
        <Link to={`/products/${product.slug}`} className="block truncate text-sm font-semibold outline-none after:absolute after:inset-0 after:rounded-2xl focus-visible:after:outline-2 focus-visible:after:outline-offset-2 focus-visible:after:outline-gold">
          {product.name}
        </Link>
        <p className="mt-0.5 font-bold">{formatPrice(product)}</p>
      </div>
      <QuickAddButton
        product={product}
        aria-label={`${product.has_variants ? 'Pilih varian' : 'Tambah ke keranjang'}: ${product.name}`}
        className="relative z-10 grid size-11 shrink-0 place-items-center rounded-full bg-brand text-white transition hover:bg-brand/90 disabled:opacity-60"
      >
        {() => <Plus className="size-5" />}
      </QuickAddButton>
    </div>
  )
}
