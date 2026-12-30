import { usePageTitle } from '../../lib/usePageTitle'

/** Halaman berisi tulisan panjang. Judulnya harus sama dengan PageMeta::INFO_PAGES di Laravel. */
export default function InfoPage({ title, intro, children }) {
  usePageTitle(title)

  return (
    <div className="container-page max-w-3xl pt-2 pb-8 md:pt-4">
      <h1 className="section-title">{title}</h1>
      <p className="mt-3 text-ink/80">{intro}</p>
      <div className="mt-8 space-y-8 leading-relaxed">{children}</div>
    </div>
  )
}

export function Section({ title, points, children }) {
  return (
    <section>
      <h2 className="text-lg font-bold">{title}</h2>
      {points && (
        <ul className="mt-2 list-disc space-y-1.5 pl-5 text-ink/80 marker:text-brand">
          {points.map((point) => <li key={point}>{point}</li>)}
        </ul>
      )}
      {children}
    </section>
  )
}
