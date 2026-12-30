import InfoPage, { Section } from './InfoPage'
import credits from './photo-credits.json'

const groups = [...new Set(credits.map(({ group }) => group))]
const linkClass = 'text-brand underline underline-offset-2'

export default function PhotoCredits() {
  return (
    <InfoPage
      title="Kredit Foto"
      intro="Foto di toko ini berasal dari Wikimedia Commons dan dipakai sesuai lisensinya. Semuanya dipotong dan diperkecil. Foto berlisensi CC BY-SA tetap memakai lisensi yang sama setelah diubah."
    >
      {groups.map((group) => (
        <Section key={group} title={group}>
          <ul className="mt-2 divide-y divide-ink/10 text-sm">
            {credits.filter((credit) => credit.group === group).map(({ name, author, license, licenseUrl, source }) => (
              <li key={source + name} className="py-3 break-words">
                <a href={source} target="_blank" rel="noreferrer" className={`${linkClass} font-semibold`}>{name}</a>
                <p className="mt-0.5 text-ink/70">
                  Foto: {author}. Lisensi: {licenseUrl ? <a href={licenseUrl} target="_blank" rel="noreferrer" className={linkClass}>{license}</a> : license}
                </p>
              </li>
            ))}
          </ul>
        </Section>
      ))}
    </InfoPage>
  )
}
