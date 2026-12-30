import { CircleAlert, CircleCheck } from 'lucide-react'
import { createContext, useCallback, useContext, useMemo, useState } from 'react'
import { createId } from '../lib/id'

const ToastContext = createContext(null)

export function ToastProvider({ children }) {
  const [toasts, setToasts] = useState([])

  const show = useCallback((message, type) => {
    const id = createId()
    setToasts((list) => [...list, { id, message, type }])
    setTimeout(() => setToasts((list) => list.filter((toast) => toast.id !== id)), 3500)
  }, [])

  const value = useMemo(
    () => ({
      success: (message) => show(message, 'success'),
      error: (message) => show(message, 'error'),
    }),
    [show],
  )

  return (
    // React 19: <Context value={...}> menggantikan <Context.Provider value={...}>
    <ToastContext value={value}>
      {children}
      <div role="status" className="fixed inset-x-4 bottom-20 z-[60] flex flex-col gap-2 sm:left-auto sm:w-full sm:max-w-sm md:bottom-4">
        {toasts.map((toast) => (
          <div
            key={toast.id}
            className={`flex items-start gap-3 rounded-xl px-4 py-3 text-sm font-medium text-white shadow-xl ${
              toast.type === 'error' ? 'bg-rose-700' : 'bg-ink'
            }`}
          >
            {toast.type === 'error' ? <CircleAlert className="mt-0.5 size-4 shrink-0" /> : <CircleCheck className="mt-0.5 size-4 shrink-0" />}
            {toast.message}
          </div>
        ))}
      </div>
    </ToastContext>
  )
}

export const useToast = () => useContext(ToastContext)
