import { useEffect } from 'react'

/** Judul tab browser. Selama title belum diketahui (undefined), judul lama tetap dipakai. */
export function usePageTitle(title) {
  useEffect(() => {
    if (title) document.title = `${title} - LaraShop`
  }, [title])
}
