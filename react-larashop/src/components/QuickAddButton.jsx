import { lazy, Suspense, useState } from 'react'
import { Navigate } from 'react-router'
import { useAddToCart } from '../lib/useAddToCart'

// Baru diunduh saat pemilih dibuka, jadi tidak memperlambat gambar pertama beranda.
// Jika gagal diunduh, buka halaman produknya, karena pilihan varian juga ada di sana.
const QuickAddDialog = lazy(() => import('./QuickAddDialog').catch(() => ({ default: ProductPage })))

/**
 * Tombol tambah dari daftar produk. Barang tanpa varian langsung masuk keranjang, barang bervarian membuka pemilih.
 * children berupa fungsi yang menerima status "sedang menambahkan".
 */
export default function QuickAddButton({ product, children, ...props }) {
  const { adding, add } = useAddToCart()
  const [picking, setPicking] = useState(false)

  return (
    <>
      <button type="button" disabled={adding} onClick={() => (product.has_variants ? setPicking(true) : add(product.id))} {...props}>
        {children(adding)}
      </button>
      {picking && (
        <Suspense fallback={null}>
          <QuickAddDialog product={product} onClose={() => setPicking(false)} />
        </Suspense>
      )}
    </>
  )
}

function ProductPage({ product }) {
  return <Navigate to={`/products/${product.slug}`} />
}
