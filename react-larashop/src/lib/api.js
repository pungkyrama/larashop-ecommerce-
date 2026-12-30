import axios from 'axios'

// Instance axios dengan baseURL dari file .env
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
})

// Sisipkan token Sanctum ke setiap request
api.interceptors.request.use((config) => {
  // Pengambilan data yang menggantung dianggap gagal, supaya tombol "Coba lagi" muncul
  if (config.method === 'get' && !config.timeout) {
    config.timeout = 20000
  }

  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// Jika token tidak valid / kedaluwarsa (401) -> hapus token & beri tahu AuthContext
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401 && localStorage.getItem('token')) {
      localStorage.removeItem('token')
      window.dispatchEvent(new Event('auth:unauthorized'))
    }
    return Promise.reject(error)
  },
)

export default api
