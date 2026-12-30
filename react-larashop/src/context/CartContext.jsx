import { createContext, useCallback, useContext, useEffect, useRef, useState } from 'react'
import api from '../lib/api'
import { UserError } from '../lib/format'
import {
  countUnits, findLine, finishMerge, forgetMerge, GUEST_CART_KEY, lineKey, MAX_LINES, nextMerge, readConflicts, readGuestItems, setQuantity, writeConflicts,
  writeGuestItems,
} from '../lib/guestCart'
import { useAuth } from './AuthContext'
import { useToast } from './ToastContext'

const CartContext = createContext(null)
const GUEST = 'guest'
const TIMEOUT = { timeout: 20000 }

const emptyCart = { items: [], total_quantity: 0, subtotal: 0 }
const blank = { owner: null, cart: null, cartError: null, conflicts: [], mergeError: null, synced: false }

// Tamu: jumlah barang sudah diketahui, tetapi rinciannya (items) baru diminta ke server saat dibutuhkan
const localCart = () => {
  const items = readGuestItems()
  return items.length ? { items: null, total_quantity: countUnits(items), subtotal: 0 } : emptyCart
}

const previewItems = async (items) => {
  if (items.length === 0) return emptyCart
  const { data } = await api.post('/cart/preview', { items }, TIMEOUT)
  return data.data
}

export function CartProvider({ children }) {
  const { user, loading, error } = useAuth()
  const toast = useToast()

  // null = akun belum diketahui. Data hanya dipakai jika pemiliknya sama, jadi isi akun A tidak pernah tampil di akun B.
  const owner = loading || error ? null : (user?.id ?? GUEST)
  const [view, setView] = useState(blank)
  const { cart, cartError, conflicts, mergeError, synced } = view.owner === owner ? view : blank

  const status = useRef({})
  useEffect(() => {
    status.current = { owner, settled: Boolean(cart || cartError || error) }
  })

  const patch = useCallback((target, changes) => {
    setView((current) => (current.owner === target ? { ...current, ...changes } : current))
  }, [])

  const load = useCallback(
    async (target, isCancelled = () => false) => {
      patch(target, { cartError: null, mergeError: null })

      if (target === GUEST) {
        try {
          const guestCart = await previewItems(readGuestItems())
          if (!isCancelled()) patch(GUEST, { cart: guestCart })
        } catch (failure) {
          if (!isCancelled()) patch(GUEST, { cart: null, cartError: failure })
        }
        return
      }

      // Gabungkan keranjang tamu lebih dulu. Halaman login menunggu sampai "synced".
      let merged = null
      try {
        for (let merge = nextMerge(target); merge; merge = nextMerge(target)) {
          const { data } = await api.post('/cart/merge', merge, TIMEOUT)
          finishMerge(target, merge.merge_id, data.conflicts)
          merged = data.data
        }
      } catch (failure) {
        if (isCancelled()) return
        if (failure.response?.status === 422) forgetMerge(target) // ditolak pasti, mengirim ulang tidak mengubah hasilnya
        patch(target, { mergeError: failure })
      }
      if (isCancelled()) return
      patch(target, { conflicts: readConflicts(target), synced: true })

      if (merged) {
        patch(target, { cart: merged })
        return
      }
      try {
        const { data } = await api.get('/cart')
        if (!isCancelled()) patch(target, { cart: data.data })
      } catch (failure) {
        if (!isCancelled()) patch(target, { cart: null, cartError: failure })
      }
    },
    [patch],
  )

  // Ganti pemilik keranjang setiap kali pengguna masuk atau keluar
  useEffect(() => {
    if (!owner) return
    let cancelled = false
    setView({ ...blank, owner, cart: owner === GUEST ? localCart() : null })
    if (owner !== GUEST) load(owner, () => cancelled)
    return () => {
      cancelled = true
    }
  }, [owner, load])

  // Keranjang tamu berubah di tab lain
  useEffect(() => {
    const handleStorage = (event) => {
      if (event.key === GUEST_CART_KEY) patch(GUEST, { cart: localCart() })
    }
    window.addEventListener('storage', handleStorage)
    return () => window.removeEventListener('storage', handleStorage)
  }, [patch])

  const refreshCart = useCallback(() => (owner ? load(owner) : undefined), [owner, load])

  // target = { product_id, variant_id }
  const changeGuestQuantity = async (target, change) => {
    const before = readGuestItems()
    const current = findLine(before, target)?.quantity ?? 0
    const quantity = change(current)
    const items = setQuantity(before, target, quantity)
    if (items.length > MAX_LINES) throw new UserError(`Keranjang hanya bisa memuat ${MAX_LINES} jenis barang.`)

    const guestCart = await previewItems(items)
    const line = findLine(guestCart.items, target)

    // Mengurangi jumlah selalu boleh, walau sisa stok masih lebih sedikit
    if (line.issue && quantity > current) {
      throw new UserError(line.product ? `${line.product.name}: ${line.issue.message}` : line.issue.message)
    }

    // Tab lain atau tombol lain bisa mengubah keranjang selama menunggu, jadi ubah isi yang terbaru
    const latest = readGuestItems()
    const next = setQuantity(latest, target, change(findLine(latest, target)?.quantity ?? 0))
    writeGuestItems(next)
    patch(GUEST, { cart: JSON.stringify(next) === JSON.stringify(items) ? guestCart : localCart() })

    return line
  }

  const addToCart = async (productId, quantity = 1, variantId = null) => {
    // Produk bisa tampil sebelum akun dan keranjang selesai dimuat. Tunggu, supaya klik pertama tidak ditolak.
    while (!status.current.settled) await new Promise((resolve) => setTimeout(resolve, 50))
    const target = status.current.owner
    if (!target) throw new UserError('Akun Anda belum bisa diperiksa. Periksa koneksi Anda, lalu coba lagi.')

    if (target === GUEST) {
      const line = await changeGuestQuantity({ product_id: productId, variant_id: variantId }, (current) => current + quantity)
      toast.success(`${line.product.name}${line.variant_label ? ` (${line.variant_label})` : ''} ditambahkan ke keranjang.`)
      return
    }
    const { data } = await api.post('/cart/items', { product_id: productId, variant_id: variantId, quantity })
    patch(target, { cart: data.data })
    toast.success(data.message)
  }

  const updateItem = async (item, quantity) => {
    if (owner === GUEST) {
      await changeGuestQuantity(item, () => quantity)
      return
    }
    const { data } = await api.patch(`/cart/items/${item.id}`, { quantity })
    patch(owner, { cart: data.data })
  }

  const removeItem = async (itemId) => {
    if (owner === GUEST) {
      const items = readGuestItems().filter((item) => lineKey(item) !== itemId)
      writeGuestItems(items)
      setView((current) => {
        const rest = current.cart?.items?.filter((item) => item.id !== itemId)
        const removed = current.cart?.items?.find((item) => item.id === itemId)
        if (current.owner !== GUEST || !rest) return current
        return { ...current, cart: { items: rest, total_quantity: countUnits(items), subtotal: current.cart.subtotal - (removed?.subtotal ?? 0) } }
      })
      return
    }
    const { data } = await api.delete(`/cart/items/${itemId}`)
    patch(owner, { cart: data.data })
  }

  const saveConflicts = (list) => {
    writeConflicts(owner, list)
    patch(owner, { conflicts: list })
  }

  /** Harga dan stoknya dibaca ulang di server. Barang yang belum bisa ditambahkan ikut tampil di halaman keranjang. */
  const reorder = async (orderId) => {
    const { data } = await api.post(`/orders/${orderId}/reorder`)
    const isSame = (a, b) => lineKey(a) === lineKey(b) && a.name === b.name
    patch(owner, { cart: data.data })
    saveConflicts([...conflicts.filter((old) => !data.conflicts.some((item) => isSame(item, old))), ...data.conflicts])
    toast[data.conflicts.length ? 'error' : 'success'](data.message)
  }

  const dismissConflict = (conflict) => saveConflicts(conflicts.filter((item) => item !== conflict))

  /** Pakai semua stok yang tersisa, setelah pembeli menyetujuinya. */
  const acceptAvailable = async (conflict) => {
    const { product_id, variant_id } = conflict
    const line = findLine(cart.items, conflict)
    try {
      const { data } = line
        ? await api.patch(`/cart/items/${line.id}`, { quantity: conflict.available })
        : await api.post('/cart/items', { product_id, variant_id, quantity: conflict.available })
      patch(owner, { cart: data.data })
      dismissConflict(conflict)
    } catch (failure) {
      if (failure.response?.status !== 422) throw failure

      // Stok berubah lagi sejak digabung. Tampilkan keadaan terbaru dan biarkan pembeli memutuskan ulang.
      const [latest] = (await previewItems([{ product_id, variant_id, quantity: 1 }])).items
      const reason = latest.issue?.code ?? 'stock'
      const available = reason === 'stock' ? latest.stock : 0
      saveConflicts(conflicts.map((item) => (item === conflict ? { ...item, reason, available } : item)))
      throw failure
    }
  }

  return (
    <CartContext
      value={{
        cart,
        cartError,
        isGuestCart: owner === GUEST,
        merging: owner !== null && owner !== GUEST && !synced,
        mergeError,
        conflicts,
        refreshCart,
        addToCart,
        updateItem,
        removeItem,
        reorder,
        acceptAvailable,
        dismissConflict,
      }}
    >
      {children}
    </CartContext>
  )
}

export const useCart = () => useContext(CartContext)
