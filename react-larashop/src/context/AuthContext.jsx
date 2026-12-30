import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import api from '../lib/api'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  // loading = true selama kita mengecek token yang tersimpan
  const [loading, setLoading] = useState(() => Boolean(localStorage.getItem('token')))
  // error = akun belum bisa dicek (jaringan putus / server bermasalah). Token tetap disimpan.
  const [error, setError] = useState(null)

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
    const handleUnauthorized = () => setUser(null)
    window.addEventListener('auth:unauthorized', handleUnauthorized)

    return () => {
      controller.abort()
      window.removeEventListener('auth:unauthorized', handleUnauthorized)
    }
  }, [fetchUser])

  const saveSession = (data) => {
    localStorage.setItem('token', data.token)
    setUser(data.user)
    setError(null)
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
    } finally {
      localStorage.removeItem('token')
      setUser(null)
    }
  }

  return <AuthContext value={{ user, setUser, loading, error, login, register, logout, fetchUser }}>{children}</AuthContext>
}

export const useAuth = () => useContext(AuthContext)
