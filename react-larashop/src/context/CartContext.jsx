import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import api from '../lib/api'
import { useAuth } from './AuthContext'
import { useToast } from './ToastContext'

const CartContext = createContext(null)
const emptyCart = { items: [], total_quantity: 0, subtotal: 0 }

export function CartProvider({ children }) {
  const { user } = useAuth()
  const toast = useToast()
  const [cart, setCart] = useState(null) // null = sedang dimuat

  const refreshCart = useCallback(async () => {
    if (!user) {
      setCart(emptyCart)
      return
    }
    const { data } = await api.get('/cart')
    setCart(data.data)
  }, [user])

  // Muat ulang keranjang setiap kali user login / logout
  useEffect(() => {
    refreshCart()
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

  return <CartContext value={{ cart, refreshCart, addToCart, updateItem, removeItem }}>{children}</CartContext>
}

export const useCart = () => useContext(CartContext)
