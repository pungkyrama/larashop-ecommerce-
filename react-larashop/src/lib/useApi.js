import { useCallback, useEffect, useState } from 'react'
import api from './api'

const kosong = { data: null, error: null }

/**
 * Ambil data GET untuk satu bagian halaman.
 * path null = belum perlu mengambil apa pun.
 * Hasil lama langsung diabaikan saat path / params berubah, jadi data halaman sebelumnya tidak ikut tampil.
 */
export function useApi(path, params) {
  const key = JSON.stringify([path, params ?? {}])
  const [attempt, setAttempt] = useState(0)
  const [state, setState] = useState({ key, ...kosong })

  useEffect(() => {
    const [url, query] = JSON.parse(key)
    if (!url) return
    const controller = new AbortController()

    api
      .get(url, { params: query, signal: controller.signal })
      .then(({ data }) => setState({ key, data, error: null }))
      .catch((error) => {
        if (!controller.signal.aborted) setState({ key, data: null, error })
      })

    return () => controller.abort()
  }, [key, attempt])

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
