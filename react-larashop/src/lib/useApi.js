import { useCallback, useEffect, useState } from 'react'
import api from './api'

const kosong = { data: null, error: null }

/**
 * Ambil data GET untuk satu bagian halaman.
 * path null = belum perlu mengambil apa pun.
 * initialData = isi yang sudah dibawa HTML dari Laravel. Jika ada, tidak ada permintaan ke server.
 * Hasil lama langsung diabaikan saat path / params berubah, jadi data halaman sebelumnya tidak ikut tampil.
 */
export function useApi(path, params, initialData = null) {
  const key = JSON.stringify([path, params ?? {}])
  const [attempt, setAttempt] = useState(0)
  const [state, setState] = useState({ key, data: initialData, error: null })

  useEffect(() => {
    const [url, query] = JSON.parse(key)
    if (!url || initialData) return
    const controller = new AbortController()
    const { signal } = controller
    const load = () => api.get(url, { params: query, signal }).then((response) => response.data)

    // index.html sudah memulai permintaan pertama sebelum JavaScript siap. Dipakai sekali, dan diulang biasa jika gagal.
    const early = window.earlyRequest?.key === key ? window.earlyRequest.data : null
    if (early) window.earlyRequest = null

    ;(early?.catch(load) ?? load())
      .then((data) => {
        if (!signal.aborted) setState({ key, data, error: null })
      })
      .catch((error) => {
        if (!signal.aborted) setState({ key, data: null, error })
      })

    return () => controller.abort()
  }, [key, attempt, initialData])

  const { data, error } = state.key === key ? state : kosong

  const retry = useCallback(() => {
    setState({ key, ...kosong })
    setAttempt((count) => count + 1)
  }, [key])

  // Ubah data yang sudah tampil tanpa mengambil ulang, misalnya setelah menghapus satu item
  const setData = useCallback(
    (update) => setState((current) => (current.key === key ? { ...current, data: update(current.data) } : current)),
    [key],
  )

  return { data, error, loading: !data && !error, retry, setData }
}
