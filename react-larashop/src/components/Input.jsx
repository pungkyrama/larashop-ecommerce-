import { Eye, EyeOff } from 'lucide-react'
import { useId, useState } from 'react'

// Input dengan label & pesan error validasi dari Laravel
export default function Input({ label, labelAction, hint, error, className = '', as = 'input', type, children, ...props }) {
  const id = useId()
  const [visible, setVisible] = useState(false)
  const Tag = as // 'input' | 'textarea' | 'select'
  const message = Array.isArray(error) ? error[0] : error
  const isPassword = type === 'password'
  const noteId = message || hint ? `${id}-note` : undefined

  return (
    <div className={className}>
      {label && (
        <div className="flex items-baseline justify-between gap-3">
          <label htmlFor={id} className="label">{label}</label>
          {labelAction}
        </div>
      )}
      <div className="relative">
        <Tag
          id={id}
          type={isPassword && visible ? 'text' : type}
          aria-invalid={message ? true : undefined}
          aria-describedby={noteId}
          className={`input ${message ? 'ring-rose-600' : ''} ${isPassword ? 'pr-12' : ''}`}
          {...props}
        >
          {children}
        </Tag>
        {isPassword && (
          <button
            type="button"
            onClick={() => setVisible(!visible)}
            aria-label={visible ? 'Sembunyikan password' : 'Tampilkan password'}
            className="absolute inset-y-0 right-0 grid w-11 place-items-center rounded-xl text-slate-500 hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand"
          >
            {visible ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
          </button>
        )}
      </div>
      {noteId && (
        <p id={noteId} className={`mt-1.5 text-xs ${message ? 'text-rose-700' : 'text-slate-500'}`}>{message || hint}</p>
      )}
    </div>
  )
}
