# Setup ERP DK untuk Checkout "Ambil Sendiri" di Toko BOQ

Untuk: tim ERP DK
Dari: tim toko online BOQ (boq.co.id)
Tanggal: 22 Desember 2026

## Tujuan

Pembeli di toko online bisa memilih **Ambil sendiri** saat checkout, lalu mengambil pesanannya di gudang atau toko BOQ.
Daftar lokasi pickup tidak diisi di toko. Toko mengambilnya langsung dari ERP lewat `GET /api/v1/pickup-locations`,
jadi lokasi mana yang tampil sepenuhnya mengikuti pengaturan di ERP.

## Kondisi sekarang (dicek dengan kunci API BOQ)

| Endpoint | Hasil | Arti |
|---|---|---|
| `GET /api/v1/pickup-locations` | `{"data": []}` (200) | Izin kunci sudah benar, tapi belum ada gudang yang bisa dipakai untuk pickup |
| `GET /api/v1/stock` | 0 baris | Pengguna pemilik kunci tidak melihat gudang mana pun |

Menurut dokumentasi API, stok dan gudang dibatasi pada **cabang pengguna integrasi**. Karena hasil keduanya kosong,
kemungkinan besar pengguna pemilik kunci API BOQ belum terhubung ke cabang yang punya gudang.

## Yang perlu disiapkan di ERP

1. **Pengguna integrasi masuk ke cabang yang benar.**
   Hubungkan pengguna pemilik kunci API BOQ (Pengaturan › Integrasi API) ke cabang tempat gudang pickup berada.
   Kalau pickup bisa dilakukan di beberapa cabang, hubungkan ke semua cabang itu.

2. **Tandai gudang pickup dengan "Melayani ambil sendiri".**
   Hanya gudang yang ditandai yang muncul di `/pickup-locations` dan di checkout toko.

3. **Lengkapi data yang dilihat pembeli.** Semua data di bawah tampil di halaman checkout:

   | Data | Sumber di ERP | Contoh |
   |---|---|---|
   | Nama lokasi | Nama gudang | Toko Surabaya |
   | Alamat | Alamat gudang | Jl. Kenjeran 12 |
   | Kota | Kota gudang | Kota Surabaya |
   | Telepon | Telepon cabang | 031-555123 |
   | Jam buka | Jam buka gudang | Senin–Sabtu 08.00–16.00 |

4. **Jangan ubah kode gudang setelah dipakai.**
   Toko menyimpan kode gudang (misalnya `GD-001`) di setiap pesanan pickup, lalu mengirimnya sebagai `warehouse_code`
   saat membuat SO. Kalau kode diganti, pesanan lama tidak bisa dicocokkan lagi.

5. **Pastikan cakupan kunci API.**
   - `sales_orders.write`: wajib, untuk `/pickup-locations` dan pembuatan SO.
   - `stock.read`: wajib, supaya stok gudang terbaca di toko.

6. **Isi stok barang di gudang pickup.**
   SO pickup memesan stok di gudang yang dipilih pembeli. Kalau stok di gudang itu kurang, toko mengirim SO sebagai backorder.

## Cara mengecek setelah disetel

```bash
curl -H "Authorization: Bearer <kunci BOQ>" -H "Accept: application/json" \
  https://erp.boq.co.id/api/v1/pickup-locations
```

Hasil yang diharapkan berisi minimal satu lokasi:

```json
{
  "data": [
    {
      "code": "GD-001",
      "name": "Toko Surabaya",
      "branch": "Pusat",
      "address": "Jl. Kenjeran 12",
      "city": "Kota Surabaya",
      "phone": "031-555123",
      "hours": "Senin–Sabtu 08.00–16.00"
    }
  ]
}
```

Cek juga stok:

```bash
curl -H "Authorization: Bearer <kunci BOQ>" -H "Accept: application/json" \
  "https://erp.boq.co.id/api/v1/stock?per_page=10"
```

Hasilnya harus berisi baris stok dengan `warehouse.code` gudang tersebut.

## Yang terjadi di toko setelah ERP siap

- Di checkout web dan aplikasi HP, muncul pilihan **Ambil sendiri · \<nama lokasi\>** dengan alamat, jam buka, dan ongkir Rp 0.
- Toko menyimpan daftar lokasi selama 10 menit. Perubahan di ERP tampil di toko paling lambat 10 menit kemudian.
- Pesanan pickup dikirim ke ERP sebagai SO dengan:
  - `fulfillment: "pickup"`
  - `warehouse_code`: kode gudang yang dipilih pembeli
  - tanpa alamat kirim, kurir, dan layanan kurir
- Kalau ERP tidak mengirim lokasi sama sekali, pilihan Ambil sendiri tidak muncul. Checkout tetap berjalan dengan ekspedisi biasa.

## Permintaan lain ke tim ERP (terkait)

1. **Jenis persediaan di API.** "Jenis persediaan" kategori (Barang dagang, Bahan baku, dan seterusnya) belum ada di respons
   `/categories` dan `/products`. Mohon ditambahkan, misalnya `inventory_type` di kategori dan di barang. Toko akan memakainya
   untuk menampilkan barang dagang saja. Sementara ini toko memakai daftar nama kategori yang diisi manual.
2. **Atribut Material per barang.** Atribut Material sudah ada (SS201, SS304, SS316, ST37, dan seterusnya), tapi belum diisi
   di barang. Contohnya Blind Flange A182-F304 seharusnya diisi SS304. Toko memakai atribut ini untuk section
   "Belanja per Material" di beranda.
