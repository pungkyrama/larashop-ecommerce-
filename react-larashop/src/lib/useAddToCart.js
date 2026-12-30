import { useState } from 'react'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import { errorMessage } from './format'

// Tombol dikunci selama "adding" supaya klik ganda tidak menambah dua kali
export function useAddToCart() {
  const { addToCart } = useCart()
  const toast = useToast()
  const [adding, setAdding] = useState(false)

  const add = async (productId, quantity = 1, variantId = null) => {
    setAdding(true)
    try {
      await addToCart(productId, quantity, variantId)
    } catch (error) {
      toast.error(errorMessage(error))
    } finally {
      setAdding(false)
    }
  }

  return { adding, add }
}
