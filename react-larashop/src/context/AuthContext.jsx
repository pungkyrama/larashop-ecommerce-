import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import api from '../lib/api'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  // loading = true selama kita mengecek token yang tersimpan
  const [loading, setLoading] = useState(() => Boolean(localStorage.getItem('token')))

  const fetchUser = useCallback(async () => {
    try {
      const { data } = await api.get('/me')
      setUser(data.data)
    } catch {
      localStorage.removeItem('token')
      setUser(null)
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    if (localStorage.getItem('token')) {
      fetchUser()
    }

    // Dipicu oleh interceptor axios saat API membalas 401
    const handleUnauthorized = () => setUser(null)
    window.addEventListener('auth:unauthorized', handleUnauthorized)

    return () => window.removeEventListener('auth:unauthorized', handleUnauthorized)
  }, [fetchUser])

  const saveSession = (data) => {
    localStorage.setItem('token', data.token)
    setUser(data.user)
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

  return <AuthContext value={{ user, setUser, loading, login, register, logout, fetchUser }}>{children}</AuthContext>
}

export const useAuth = () => useContext(AuthContext)
