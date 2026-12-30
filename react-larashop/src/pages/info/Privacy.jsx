import InfoPage, { Section } from './InfoPage'

export default function Privacy() {
  return (
    <InfoPage
      title="Kebijakan Privasi"
      intro="Berlaku sejak 30 Desember 2026. Halaman ini menjelaskan data apa yang disimpan LaraShop dan untuk apa. Karena toko ini hanya contoh, sebaiknya jangan memakai data asli yang penting."
    >
      <Section
        title="Data yang disimpan"
        points={[
          'Akun: nama, email, nomor HP jika diisi, foto profil jika diunggah, dan password dalam bentuk acak.',
          'Belanja: alamat, keranjang, favorit, pesanan, dan riwayat statusnya.',
          'Pembayaran dan retur: bukti transfer, foto barang, dan rekening untuk pengembalian dana.',
          'Ulasan: nilai, tulisan, dan foto yang Anda unggah. Nama dan foto profil Anda tampil di sampingnya. Foto ulasan tampil untuk umum setelah disetujui petugas.',
        ]}
      />
      <Section
        title="Kegunaannya"
        points={[
          'Memproses pesanan, pembayaran, pengiriman, dan retur.',
          'Mengirim email verifikasi, ringkasan pesanan, dan perubahan status.',
          'Data tidak dijual dan tidak dipakai untuk iklan.',
        ]}
      />
      <Section
        title="Siapa yang bisa melihatnya"
        points={[
          'Petugas toko, sebatas keperluan pesanan. Bukti transfer dan foto retur tidak bisa dibuka umum.',
          'Midtrans, jika Anda memilih pembayaran online. Yang dikirim adalah nomor transaksi, daftar barang, dan jumlahnya. Data pembayaran Anda isi langsung di halaman Midtrans.',
          'Layanan pengiriman email yang dipakai toko, sebatas alamat dan isi email.',
          'Akun demo dipakai bersama oleh semua pengunjung, jadi jangan menulis data pribadi di sana, misalnya di catatan pesanan. Admin demo tidak bisa melihat data pelanggan yang mendaftar sendiri.',
        ]}
      />
      <Section
        title="Di browser Anda"
        points={[
          'Toko menyimpan tanda masuk dan isi keranjang di browser. Keduanya hilang jika Anda menghapus data situs.',
          'Tidak ada cookie iklan atau pelacak.',
          'Jika halaman mengalami galat, toko mencatat pesan galat, alamat halaman, dan jenis browser tanpa nama atau akun Anda.',
        ]}
      />
      <Section
        title="Berapa lama disimpan"
        points={[
          'Tanda masuk berlaku paling lama 30 hari.',
          'Catatan galat dan cadangan harian dihapus setelah 14 hari.',
          'Data akun dan pesanan disimpan selama akun masih ada.',
        ]}
      />
      <Section
        title="Pilihan Anda"
        points={[
          'Ubah nama, nomor HP, foto, password, dan alamat kapan saja di halaman akun.',
          'Anda bisa meminta salinan atau penghapusan data kepada pengelola toko.',
        ]}
      />
    </InfoPage>
  )
}
