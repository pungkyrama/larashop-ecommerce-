// Input dengan label & pesan error validasi dari Laravel
export default function Input({ label, error, className = '', as = 'input', children, ...props }) {
  const Tag = as // 'input' | 'textarea' | 'select'
  const message = Array.isArray(error) ? error[0] : error

  return (
    <div className={className}>
      {label && <label className="label">{label}</label>}
      <Tag className={`input ${message ? 'ring-rose-500' : ''}`} {...props}>
        {children}
      </Tag>
      {message && <p className="mt-1.5 text-xs text-rose-600">{message}</p>}
    </div>
  )
}
