import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import api from '../lib/api'
import { forgetAccount } from '../lib/guestCart'

const AuthContext = createContext(null)
const REFRESH_AFTER = 60000

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  // loading = true selama kita mengecek token yang tersimpan
  const [loading, setLoading] = useState(() => Boolean(localStorage.getItem('token')))
  // error = akun belum bisa dicek (jaringan putus / server bermasalah). Token tetap disimpan.
  const [error, setError] = useState(null)
  const [sessionExpired, setSessionExpired] = useState(false)

  const fetchUser = useCallback(async (signal) => {
    setLoading(true)
    setError(null)
    try {
      const { data } = await api.get('/me', { signal })
      setUser(data.data)
    } catch (failure) {
      if (signal?.aborted) return
      setUser(null)
      const status = failure.response?.status
      if (status === 403) {
        localStorage.removeItem('token') // akun dinonaktifkan
      } else if (status !== 401) {
        setError(failure) // 401 sudah ditangani interceptor axios
      }
    }
    setLoading(false)
  }, [])

  useEffect(() => {
    const controller = new AbortController()
    if (localStorage.getItem('token')) {
      fetchUser(controller.signal)
    }

    // Dipicu oleh interceptor axios saat API membalas 401
    const handleUnauthorized = () => {
      setUser(null)
      setSessionExpired(true)
    }

    // Pengguna masuk, keluar, atau ganti akun di tab lain. Tab ini harus memakai akun yang sama.
    const handleStorage = (event) => {
      if (event.key !== 'token') return
      if (event.newValue) {
        setSessionExpired(false)
        fetchUser()
      } else {
        setUser(null)
        setError(null)
      }
    }

    window.addEventListener('auth:unauthorized', handleUnauthorized)
    window.addEventListener('storage', handleStorage)

    return () => {
      controller.abort()
      window.removeEventListener('auth:unauthorized', handleUnauthorized)
      window.removeEventListener('storage', handleStorage)
    }
  }, [fetchUser])

  // Email biasanya diverifikasi di tab lain, dan notifikasi bisa bertambah, jadi periksa lagi saat pengguna kembali ke tab ini
  const signedIn = Boolean(user)
  const awaitingVerification = signedIn && !user.email_verified
  useEffect(() => {
    if (!signedIn) return
    let checkedAt = Date.now()

    const refresh = async () => {
      if (document.visibilityState !== 'visible' || (!awaitingVerification && Date.now() - checkedAt < REFRESH_AFTER)) return
      checkedAt = Date.now()
      try {
        const { data } = await api.get('/me')
        setUser((current) => (current?.id === data.data.id ? data.data : current))
      } catch {
        // Data lama tetap dipakai. Sesi yang ditolak sudah ditangani interceptor axios.
      }
    }
    document.addEventListener('visibilitychange', refresh)
    return () => document.removeEventListener('visibilitychange', refresh)
  }, [signedIn, awaitingVerification])

  const saveSession = (data) => {
    localStorage.setItem('token', data.token)
    setUser(data.user)
    setError(null)
    setSessionExpired(false)
  }

  const login = async (credentials) => {
    const { data } = await api.post('/login', credentials)
    saveSession(data)
    return data
  }

  const register = async (payload) => {
    const { data } = await api.post('/register', payload)
    saveSession(data)
    return data
  }

  const logout = async () => {
    try {
      await api.post('/logout')
    } catch {
      // Pengguna tetap dikeluarkan dari browser ini walau server tidak terjangkau
    }
    if (user) forgetAccount(user.id)
    localStorage.removeItem('token')
    setUser(null)
    setSessionExpired(false)
  }

  return (
    <AuthContext value={{ user, setUser, loading, error, sessionExpired, login, register, logout, fetchUser }}>{children}</AuthContext>
  )
}

export const useAuth = () => useContext(AuthContext)
