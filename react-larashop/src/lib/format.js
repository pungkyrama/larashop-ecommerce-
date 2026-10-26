export const formatRupiah = (value) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value ?? 0)

export const formatDate = (value, withTime = true) =>
  value
    ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', ...(withTime && { timeStyle: 'short' }) }).format(new Date(value))
    : '-'

// Ambil pesan error dari response Laravel
export const errorMessage = (error) => error.response?.data?.message ?? 'Terjadi kesalahan, silakan coba lagi.'

// Ambil error validasi (422) dari Laravel: { field: ['pesan'] }
export const validationErrors = (error) => error.response?.data?.errors ?? {}
