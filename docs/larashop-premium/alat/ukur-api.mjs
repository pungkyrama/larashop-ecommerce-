// Mengukur waktu respons API LaraShop. Hanya membaca, kecuali --login yang membuat satu token.
// Pakai : node ukur-api.mjs http://127.0.0.1:PORT [jumlah=30] [--login email password]
// Catat : OPcache aktif atau tidak, baterai atau listrik, basis data, dan aplikasi lain yang berjalan.
const args = process.argv.slice(2)
const li = args.indexOf('--login')
const kredensial = li >= 0 ? args.splice(li, 3).slice(1) : null
const [base, jumlah = '30'] = args
if (!base) throw new Error('Alamat API wajib diisi, contoh http://127.0.0.1:8100')
const n = Number(jumlah)
const q = (a, p) => [...a].sort((x, y) => x - y)[Math.min(a.length - 1, Math.ceil(p * a.length) - 1)]
const asal = 'http://localhost:5173'
const ambil = async (path, token) => {
  const t = performance.now()
  const r = await fetch(base + path, { headers: { Accept: 'application/json', Origin: asal, ...(token && { Authorization: `Bearer ${token}` }) } })
  const isi = await r.arrayBuffer()
  if (!r.ok) throw new Error(`${path} -> ${r.status}. Pastikan port ini benar milik LaraShop.`)
  return { ms: performance.now() - t, byte: isi.byteLength }
}
const izin = (path) => fetch(base + path, { method: 'OPTIONS', headers: { Origin: asal, 'Access-Control-Request-Method': 'GET', 'Access-Control-Request-Headers': 'authorization' } }).then((r) => r.arrayBuffer())
const beranda = ['/api/v1/banners', '/api/v1/categories', '/api/v1/products?featured=1&per_page=4', '/api/v1/products?per_page=8']
const { data } = await (await fetch(`${base}/api/v1/products?per_page=1`, { headers: { Accept: 'application/json' } })).json()
const jalur = ['/up', ...beranda, '/api/v1/products?per_page=12', `/api/v1/products/${data[0].slug}`]
for (const p of jalur) await ambil(p) // pemanasan
const cetak = (nama, a, tambahan = '') => console.log(nama.padEnd(46), 'median', q(a, 0.5).toFixed(0).padStart(5), 'ms | p95', q(a, 0.95).toFixed(0).padStart(5), 'ms', tambahan)
for (const p of jalur) {
  const a = []; let r
  for (let i = 0; i < n; i++) { r = await ambil(p); a.push(r.ms) }
  cetak(p.replace(data[0].slug, '{slug}'), a, `| ${(r.byte / 1024).toFixed(1)} KB`)
}
const ulang = Math.max(3, Math.round(n / 3))
const paralel = async (nama, kerja) => { const a = []; for (let i = 0; i < ulang; i++) { const t = performance.now(); await kerja(); a.push(performance.now() - t) } cetak(nama, a) }
await paralel('BERANDA tamu (4 permintaan)', () => Promise.all(beranda.map((p) => ambil(p))))
if (kredensial) {
  const r = await fetch(`${base}/api/v1/login`, { method: 'POST', headers: { 'content-type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ email: kredensial[0], password: kredensial[1] }) })
  const { token } = await r.json()
  if (!token) throw new Error('Login gagal')
  await paralel('BERANDA login, tanpa permintaan izin CORS', () => Promise.all(beranda.map((p) => ambil(p, token))))
  await paralel('BERANDA login, dengan permintaan izin CORS', () => Promise.all(beranda.map(async (p) => { await izin(p); await ambil(p, token) })))
  await fetch(`${base}/api/v1/logout`, { method: 'POST', headers: { Accept: 'application/json', Authorization: `Bearer ${token}` } })
}
