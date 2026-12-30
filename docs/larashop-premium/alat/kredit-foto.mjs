// Membuat daftar kredit foto untuk halaman /kredit-foto di toko dari data/sumber-foto.csv.
// Jalankan dari akar proyek setiap kali foto diganti: node docs/larashop-premium/alat/kredit-foto.mjs
import { readFileSync, writeFileSync } from 'node:fs'

const read = (path) => {
  const text = readFileSync(path, 'utf8').replace(/^\uFEFF/, '')
  const rows = [[]]
  // Satu kolom: "teks dengan ""kutip""" atau teks tanpa koma
  for (const [, quoted, plain, end] of text.matchAll(/(?:"((?:[^"]|"")*)"|([^,\r\n]*))(,|\r?\n|$)/g)) {
    rows.at(-1).push(quoted?.replaceAll('""', '"') ?? plain)
    if (end !== ',') rows.push([])
  }
  const [head, ...body] = rows.filter((row) => row.length > 1)
  return body.map((row) => Object.fromEntries(head.map((name, index) => [name, row[index]])))
}

const licenseUrl = (license) => {
  if (license === 'CC0') return 'https://creativecommons.org/publicdomain/zero/1.0/'
  const [, type, version, country] = license.match(/^CC (BY(?:-SA)?) ([\d.]+)(?: (\w+))?$/) ?? []
  return type ? `https://creativecommons.org/licenses/${type.toLowerCase()}/${version}/${country ? `${country}/` : ''}` : null
}

const products = Object.fromEntries(read('laravel-larashop/database/seeders/data/produk.csv').map(({ slug, nama }) => [slug, nama]))
const titleCase = (slug) => slug.replaceAll('-', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase())
const groups = { banners: 'Banner beranda', categories: 'Kategori', products: 'Produk' }

const credits = read('docs/larashop-premium/data/sumber-foto.csv').map(({ slug, alamat_sumber: source, pembuat: author, lisensi: license }) => {
  const [folder, name] = slug.includes('/') ? slug.split('/') : ['products', slug]
  if (folder === 'products' && !products[name]) throw new Error(`Produk tidak dikenal: ${name}`)
  return { group: groups[folder], name: folder === 'products' ? products[name] : titleCase(name), author, license, licenseUrl: licenseUrl(license), source }
})

const order = Object.values(groups)
credits.sort((a, b) => order.indexOf(a.group) - order.indexOf(b.group) || a.name.localeCompare(b.name, 'id'))
writeFileSync('react-larashop/src/pages/info/photo-credits.json', `[\n${credits.map((credit) => `  ${JSON.stringify(credit)}`).join(',\n')}\n]\n`)
console.log(`${credits.length} foto`, Object.entries(Object.groupBy(credits, ({ license }) => license)).map(([name, list]) => `${name}: ${list.length}`).join(', '))
console.log('Tanpa tautan lisensi:', credits.filter((credit) => !credit.licenseUrl).map(({ name, license }) => `${name} (${license})`).join(', ') || '-')
