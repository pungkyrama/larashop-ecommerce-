// Ditulis sendiri karena Intl.NumberFormat memperlambat gambar pertama beranda di ponsel. Hasilnya sama.
const groupThousands = (digits) => digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.')

export const formatNumber = (value) => {
  const [whole, decimals] = String(value).split('.')
  return groupThousands(whole) + (decimals ? `,${decimals}` : '')
}

export const formatRupiah = (value) => {
  const amount = Math.round(value ?? 0)
  return `${amount < 0 ? '-' : ''}Rp\u00a0${groupThousands(String(Math.abs(amount)))}`
}

/** Harga di kartu produk. Varian dengan harga berbeda ditulis "Mulai Rp 50.000". */
export const formatPrice = ({ price, max_price: maxPrice }) => (maxPrice > price ? `Mulai ${formatRupiah(price)}` : formatRupiah(price))

export const formatDate = (value, withTime = true) =>
  value
    ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', ...(withTime && { timeStyle: 'short' }) }).format(new Date(value))
    : '-'

// Galat dari toko sendiri yang pesannya sudah siap dibaca pengguna
export class UserError extends Error {}

// Ambil pesan error dari response Laravel. Jaringan putus dan server bermasalah punya pesan sendiri.
export const errorMessage = (error) => {
  if (error instanceof UserError) return error.message

  const { status, data } = error.response ?? {}

  if (!status) return 'Tidak dapat terhubung ke server. Periksa koneksi Anda, lalu coba lagi.'
  if (status >= 500) return 'Server sedang bermasalah. Silakan coba lagi sebentar lagi.'
  if (status === 429) return 'Terlalu banyak percobaan. Tunggu sebentar, lalu coba lagi.'

  return data?.message || 'Terjadi kesalahan, silakan coba lagi.'
}

// Ambil error validasi (422) dari Laravel: { field: ['pesan'] }
export const validationErrors = (error) => error.response?.data?.errors ?? {}
