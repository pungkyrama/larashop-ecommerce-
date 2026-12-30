import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import api from '../lib/api'
import { useAuth } from './AuthContext'
import { useToast } from './ToastContext'

const CartContext = createContext(null)
const emptyCart = { items: [], total_quantity: 0, subtotal: 0 }

export function CartProvider({ children }) {
  const { user } = useAuth()
  const toast = useToast()
  const [cart, setCart] = useState(null) // null = sedang dimuat atau gagal dimuat
  const [cartError, setCartError] = useState(null)
  const userId = user?.id

  const refreshCart = useCallback(
    async (signal) => {
      setCartError(null)
      if (!userId) {
        setCart(emptyCart)
        return
      }
      try {
        const { data } = await api.get('/cart', { signal })
        setCart(data.data)
      } catch (error) {
        if (signal?.aborted) return
        setCart(null)
        setCartError(error)
      }
    },
    [userId],
  )

  // Muat ulang keranjang setiap kali user login / logout
  useEffect(() => {
    const controller = new AbortController()
    setCart(null)
    refreshCart(controller.signal)
    return () => controller.abort()
  }, [refreshCart])

  const addToCart = async (productId, quantity = 1) => {
    const { data } = await api.post('/cart/items', { product_id: productId, quantity })
    setCart(data.data)
    toast.success(data.message)
  }

  const updateItem = async (itemId, quantity) => {
    const { data } = await api.patch(`/cart/items/${itemId}`, { quantity })
    setCart(data.data)
  }

  const removeItem = async (itemId) => {
    const { data } = await api.delete(`/cart/items/${itemId}`)
    setCart(data.data)
  }

  return <CartContext value={{ cart, cartError, refreshCart, addToCart, updateItem, removeItem }}>{children}</CartContext>
}

export const useCart = () => useContext(CartContext)
