import { useId } from 'react'

export default function VariantPicker({ purchase }) {
  const id = useId()
  const { groups, choice, choose, isAvailable, askedFor, pickerRef } = purchase

  if (groups.length === 0) return null

  return (
    <div ref={pickerRef} className="space-y-4">
      {groups.map(({ name, values }) => (
        <fieldset key={name} data-option={name} aria-describedby={askedFor.includes(name) ? `${id}-${name}` : undefined}>
          <legend className="mb-2 text-sm font-semibold">
            {name}
            {choice[name] && <span className="font-normal text-ink/70">: {choice[name]}</span>}
          </legend>
          <div className="flex flex-wrap gap-2">
            {values.map((value) => {
              const available = isAvailable(name, value)

              return (
                <label key={value} className="relative">
                  <input type="radio" name={`${id}-${name}`} value={value} checked={choice[name] === value} onChange={() => choose(name, value)} className="peer sr-only" />
                  <span
                    className={`flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-xl px-3.5 text-sm font-medium ring-1 ring-inset transition peer-checked:bg-brand peer-checked:text-white peer-checked:ring-brand peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand ${
                      available ? 'bg-white ring-ink/20 hover:ring-brand' : 'bg-ink/5 text-ink/70 line-through ring-ink/10'
                    }`}
                  >
                    {value}
                    {!available && <span className="sr-only"> (habis)</span>}
                  </span>
                </label>
              )
            })}
          </div>
          {askedFor.includes(name) && <p id={`${id}-${name}`} role="alert" className="mt-2 text-sm font-medium text-rose-700">Pilih {name.toLowerCase()} dulu.</p>}
        </fieldset>
      ))}
    </div>
  )
}
