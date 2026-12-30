import { useRef, useState } from 'react'
import { formatPrice, formatRupiah } from './format'

/** Kelompok pilihan sesuai urutan varian: [{ name: 'Ukuran', values: ['S', 'M'] }] */
const optionGroups = (variants) => {
  const groups = new Map()
  for (const { options } of variants) {
    for (const { name, value } of options) groups.set(name, (groups.get(name) ?? new Set()).add(value))
  }
  return [...groups].map(([name, values]) => ({ name, values: [...values] }))
}

const matches = (variant, choice) => variant.options.every(({ name, value }) => !choice[name] || choice[name] === value)

/**
 * Pilihan varian dan jumlah untuk halaman produk dan pemilih cepat.
 *
 * Varian tidak dipilihkan otomatis supaya ukuran tidak salah beli, kecuali jika pilihannya memang hanya satu.
 */
export function usePurchase(product) {
  const variants = product.variants ?? []
  const groups = optionGroups(variants)
  const [choice, setChoice] = useState(() => Object.fromEntries(groups.filter(({ values }) => values.length === 1).map(({ name, values }) => [name, values[0]])))
  const [wanted, setWanted] = useState(1)
  const [asked, setAsked] = useState(false)
  const pickerRef = useRef(null)

  const missing = product.has_variants ? groups.filter(({ name }) => !choice[name]).map(({ name }) => name) : []
  const chosen = product.has_variants && missing.length === 0
  const variant = chosen ? variants.find((item) => matches(item, choice)) : undefined
  const stock = chosen ? (variant?.stock ?? 0) : product.stock
  const soldOut = stock === 0

  return {
    groups,
    choice,
    variant,
    missing,
    stock,
    soldOut,
    pickerRef,
    price: variant ? formatRupiah(variant.price) : formatPrice(product),
    soldOutLabel: chosen && !variant ? 'Tidak tersedia' : 'Stok habis',
    askedFor: asked ? missing : [],
    quantity: Math.max(1, Math.min(wanted, stock)),
    setQuantity: setWanted,
    /** Jumlah turun mengikuti stok varian baru dan tidak naik sendiri saat pindah varian lagi. */
    choose: (name, value) => {
      const next = { ...choice, [name]: value }
      const nextStock = groups.every((group) => next[group.name]) ? variants.find((item) => matches(item, next))?.stock : 0
      setChoice(next)
      if (nextStock) setWanted((current) => Math.min(current, nextStock))
    },
    /** Apakah nilai ini masih punya stok, dengan pilihan lain yang sudah dipilih. */
    isAvailable: (name, value) => variants.some((item) => item.stock > 0 && matches(item, { ...choice, [name]: value })),
    /** true jika siap dibeli. Jika belum, tunjukkan pilihan yang kurang dan arahkan fokus ke sana. */
    confirmChoice: () => {
      if (missing.length === 0) return !soldOut
      setAsked(true)
      pickerRef.current?.querySelector(`fieldset[data-option="${CSS.escape(missing[0])}"] input`)?.focus()
      return false
    },
  }
}
