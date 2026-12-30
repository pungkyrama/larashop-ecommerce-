import { useLayoutEffect, useRef } from 'react'
import { useLocation, useNavigationType } from 'react-router'

/**
 * Halaman baru dimulai dari atas. Tombol kembali dan maju memulihkan posisi gulir terakhir.
 */
export function useScrollPosition() {
  const { key, hash } = useLocation()
  const navigationType = useNavigationType()
  const positions = useRef(new Map())

  useLayoutEffect(() => {
    const controller = new AbortController()
    const { signal } = controller
    const target = hash ? undefined : navigationType === 'POP' ? positions.current.get(key) : 0

    if (target !== undefined) window.scrollTo(0, target)

    // Isi halaman datang belakangan, jadi ulangi sampai halaman cukup panjang atau pengguna menggulir sendiri
    if (target > 0) {
      const observer = new ResizeObserver(() => {
        window.scrollTo(0, target)
        if (Math.abs(window.scrollY - target) < 2) observer.disconnect()
      })
      observer.observe(document.body)
      const stop = () => observer.disconnect()
      const timer = setTimeout(stop, 5000)
      for (const type of ['wheel', 'touchstart', 'pointerdown', 'keydown']) window.addEventListener(type, stop, { passive: true, signal })
      signal.addEventListener('abort', () => {
        clearTimeout(timer)
        stop()
      })
    }

    window.addEventListener('scroll', () => positions.current.set(key, window.scrollY), { passive: true, signal })
    return () => controller.abort()
  }, [key, hash, navigationType])
}
