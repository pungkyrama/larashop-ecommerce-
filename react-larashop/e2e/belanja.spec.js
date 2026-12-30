import { expect, test } from '@playwright/test'

// Data dan harganya dibuat oleh ShoppingFlowSeeder di Laravel
test('tamu mencari produk, mengisi keranjang, masuk, lalu membuat pesanan', async ({ page }) => {
  const errors = []
  page.on('pageerror', (error) => errors.push(error.message))
  const main = page.getByRole('main')

  await page.goto('/')
  await page.getByRole('button', { name: 'Cari produk' }).click()
  await page.getByRole('combobox', { name: 'Cari produk' }).fill('teko')
  await page.keyboard.press('Enter')
  await expect(page).toHaveURL(/\/products\?search=teko/)

  await main.getByRole('link', { name: 'Teko Keramik Uji' }).first().click()
  await expect(page.getByRole('heading', { level: 1, name: 'Teko Keramik Uji' })).toBeVisible()
  await main.getByRole('button', { name: 'Tambah ke keranjang', exact: true }).click()

  await page.getByRole('link', { name: /^Keranjang/ }).first().click()
  await main.getByRole('button', { name: 'Tambah Teko Keramik Uji' }).click()
  await expect(main.getByText('Rp 250.000').first()).toBeVisible()
  await main.getByRole('link', { name: 'Lanjut ke Checkout' }).click()

  // Tamu diminta masuk, lalu kembali ke checkout dengan isi keranjang yang sama
  await expect(page).toHaveURL(/\/login/)
  await page.getByLabel('Email').fill('pembeli@e2e.test')
  await page.getByLabel('Password', { exact: true }).fill('sandi-e2e')
  await main.getByRole('button', { name: 'Masuk', exact: true }).click()
  await expect(page.getByRole('heading', { level: 1, name: 'Checkout' })).toBeVisible()

  // Dua barang, 2 kg, SiCepat REG ke Jakarta: 250.000 + 2 x 9.000
  await main.getByRole('radio', { name: /SiCepat/ }).check()
  await expect(main.getByText('Rp 268.000')).toBeVisible()
  await main.getByRole('button', { name: 'Buat Pesanan' }).click()

  await expect(page).toHaveURL(/\/orders\/\d+$/)
  await expect(page.getByRole('heading', { level: 1, name: /^INV-/ })).toBeVisible()
  await expect(main.getByText('Menunggu Pembayaran').first()).toBeVisible()
  await expect(main.getByText('Rp 268.000').first()).toBeVisible()

  await page.goto('/cart')
  await expect(main.getByRole('link', { name: 'Mulai Belanja' })).toBeVisible()
  expect(errors).toEqual([])
})
