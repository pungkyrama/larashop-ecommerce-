import InfoPage, { Section } from './InfoPage'

export default function Terms() {
  return (
    <InfoPage
      title="Syarat dan Ketentuan"
      intro="Berlaku sejak 30 Desember 2026. Dengan membuat akun atau memesan di LaraShop, Anda menyetujui aturan di bawah ini."
    >
      <Section
        title="Toko contoh"
        points={[
          'LaraShop adalah proyek portofolio. Produk, harga, stok, dan ulasannya hanya contoh.',
          'Barang tidak benar-benar dijual atau dikirim. Jangan mengirim uang ke rekening yang tampil di toko ini.',
          'Aturan selanjutnya menjelaskan cara kerja toko, seperti pada toko sungguhan.',
        ]}
      />
      <Section
        title="Akun"
        points={[
          'Isi data dengan benar dan jaga kerahasiaan password Anda.',
          'Satu orang bertanggung jawab atas semua kegiatan di akunnya.',
          'Akun yang disalahgunakan bisa dinonaktifkan.',
        ]}
      />
      <Section
        title="Pesanan dan pembayaran"
        points={[
          'Harga dalam rupiah. Total akhir, termasuk ongkir dan diskon, tampil sebelum Anda memesan.',
          'Bayar lewat transfer bank dengan mengunggah bukti, atau lewat pembayaran online jika tersedia.',
          'Batas waktu pembayaran tampil di halaman pesanan. Pesanan yang lewat batas dibatalkan otomatis.',
          'Pesanan yang belum dibayar bisa Anda batalkan sendiri.',
        ]}
      />
      <Section
        title="Pengiriman"
        points={[
          'Ongkir dihitung dari alamat tujuan dan berat barang.',
          'Lama pengiriman adalah perkiraan, bukan jaminan.',
          'Pastikan alamat sudah benar sebelum memesan.',
        ]}
      />
      <Section
        title="Retur dan pengembalian dana"
        points={[
          'Retur bisa diajukan sampai 7 hari setelah pesanan selesai, per barang, dengan alasan dan foto.',
          'Petugas memeriksa pengajuan, lalu menyetujui atau menolaknya disertai alasan.',
          'Dana yang kembali sebesar harga barang setelah diskon. Ongkir ikut kembali jika kesalahan ada di toko.',
          'Pengembalian dana dikirim lewat transfer bank setelah barang diterima dan diperiksa.',
        ]}
      />
      <Section
        title="Ulasan"
        points={[
          'Ulasan hanya bisa ditulis untuk barang dari pesanan yang sudah selesai, satu kali per barang.',
          'Ulasan atau foto yang kasar, menyesatkan, atau memuat data pribadi bisa disembunyikan atau dihapus.',
        ]}
      />
      <Section
        title="Perubahan aturan"
        points={['Aturan ini bisa berubah. Tanggal di bagian atas menunjukkan versi yang berlaku.']}
      />
    </InfoPage>
  )
}
