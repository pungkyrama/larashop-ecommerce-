import { createId } from './id'

/**
 * Keranjang tamu di browser. Hanya ID produk dan jumlah yang disimpan. Nama, harga, dan stok selalu diminta ke server.
 *
 * Saat login, isinya dipindah ke catatan gabung milik akun itu sebelum dikirim. Catatan baru dihapus setelah server
 * menjawab, jadi pengiriman yang terputus bisa diulang dengan merge_id yang sama dan tidak pindah ke akun lain.
 */
export const GUEST_CART_KEY = 'guest_cart'
export const MAX_LINES = 50
const MAX_QUANTITY = 9999

const mergeKey = (userId) => `cart_merge:${userId}`
const conflictsKey = (userId) => `cart_conflicts:${userId}`

const read = (key) => {
  try {
    return JSON.parse(localStorage.getItem(key))
  } catch {
    return null // isi localStorage bisa rusak atau diubah pengguna
  }
}

const write = (key, value) => {
  if (value === null || value.length === 0) {
    localStorage.removeItem(key)
  } else {
    localStorage.setItem(key, JSON.stringify(value))
  }
}

export const countUnits = (items) => items.reduce((total, item) => total + item.quantity, 0)

export function readGuestItems() {
  const saved = read(GUEST_CART_KEY)
  const seen = new Set()

  return (Array.isArray(saved) ? saved : [])
    .filter((item) => {
      const valid = Number.isInteger(item?.product_id) && Number.isInteger(item.quantity) && item.quantity > 0
      if (!valid || seen.has(item.product_id)) return false
      seen.add(item.product_id)
      return true
    })
    .slice(0, MAX_LINES)
    .map(({ product_id, quantity }) => ({ product_id, quantity: Math.min(quantity, MAX_QUANTITY) }))
}

export const writeGuestItems = (items) => write(GUEST_CART_KEY, items)

export function setQuantity(items, productId, quantity) {
  const exists = items.some((item) => item.product_id === productId)

  return exists
    ? items.map((item) => (item.product_id === productId ? { ...item, quantity } : item))
    : [...items, { product_id: productId, quantity }]
}

/** Penggabungan berikutnya untuk akun ini: yang belum selesai lebih dulu, lalu keranjang tamu. */
export function nextMerge(userId) {
  const pending = read(mergeKey(userId))
  if (pending?.merge_id && pending.items?.length) return pending

  const items = readGuestItems()
  if (items.length === 0) return null

  const merge = { merge_id: createId(), items }
  write(mergeKey(userId), merge)
  writeGuestItems([])

  return merge
}

export const forgetMerge = (userId) => localStorage.removeItem(mergeKey(userId))

export const readConflicts = (userId) => read(conflictsKey(userId)) ?? []
export const writeConflicts = (userId, conflicts) => write(conflictsKey(userId), conflicts)

/** Server sudah menjawab. Jawaban kedua untuk catatan yang sama diabaikan, supaya konfliknya tidak dobel. */
export function finishMerge(userId, mergeId, conflicts) {
  if (read(mergeKey(userId))?.merge_id !== mergeId) return

  const earlier = readConflicts(userId)
  const requestedBefore = (id) => earlier.find((item) => item.product_id === id)?.requested ?? 0
  const added = conflicts.map((item) => ({ ...item, requested: item.requested + requestedBefore(item.product_id) }))
  const others = earlier.filter((item) => !conflicts.some((conflict) => conflict.product_id === item.product_id))

  writeConflicts(userId, [...others, ...added])
  forgetMerge(userId)
}

/** Dipanggil saat pengguna keluar, supaya tidak ada sisa data akun di browser ini. */
export function forgetAccount(userId) {
  forgetMerge(userId)
  localStorage.removeItem(conflictsKey(userId))
}
