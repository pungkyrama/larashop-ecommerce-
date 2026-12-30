// variant "negative" untuk latar hijau tua, selain itu untuk latar terang
export default function Logo({ symbol = false, variant, alt = 'LaraShop', className = '' }) {
  const file = `${symbol ? 'symbol' : 'larashop'}${variant === 'negative' ? '-negative' : ''}`

  return <img src={`/logo/${file}.svg`} alt={alt} width={symbol ? 48 : 211} height="48" className={`w-auto ${className}`} />
}
