import { Minus, Plus } from 'lucide-react'

const buttonClass = 'grid size-12 place-items-center rounded-xl hover:bg-brand/8 disabled:opacity-40'

export default function QuantityStepper({ value, max, onChange }) {
  return (
    <div role="group" aria-label="Jumlah" className="flex w-fit items-center rounded-xl bg-white ring-1 ring-ink/15 ring-inset">
      <button type="button" aria-label="Kurangi jumlah" disabled={value <= 1} onClick={() => onChange(value - 1)} className={buttonClass}><Minus className="size-4" /></button>
      <span aria-live="polite" className="w-8 text-center font-semibold">{value}</span>
      <button type="button" aria-label="Tambah jumlah" disabled={value >= max} onClick={() => onChange(value + 1)} className={buttonClass}><Plus className="size-4" /></button>
    </div>
  )
}
