# Dokumentasi API ERP DK

## Memakai kunci API

Kirim kunci di header setiap permintaan. Kunci hanya tampil sekali saat dibuat; simpan di aplikasi Anda, bukan di kode yang dibagikan.

```bash
curl -H "Authorization: Bearer <kunci>" -H "Accept: application/json" \
  https://erp.boq.co.id/api/v1/products?per_page=50
```

Daftar berhalaman: `page`, `per_page` (maks. 100), dan `updated_since` (ISO 8601) untuk mengambil yang berubah saja. Angka uang dan qty berupa teks desimal, waktu ISO 8601.

## GET `/api/v1/products`

Daftar barang beserta kategori, foto, atribut, varian, satuan, harga dasar, harga per level, dan harga bertingkat. updated_since ikut perubahan varian, harga, foto, dan atribut.

Cakupan: `products.read` (Lihat barang).

| Parameter | Arti |
|---|---|
| `search` | Cari kode, nama, atau SKU |
| `code` | Kode barang persis |
| `sku` | SKU varian persis |
| `category_id` | Kategori beserta turunannya |
| `active` | 1 = hanya aktif, 0 = hanya nonaktif |
| `updated_since` | Hanya yang berubah sejak waktu ini (ISO 8601) |
| `page` | Halaman (mulai 1) |
| `per_page` | Baris per halaman (maks. 100, bawaan 50) |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/products?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 12,
      "code": "BRG-00012",
      "name": "Baut hex M10",
      "type": "single",
      "category_id": 4,
      "category": "Baut > Baut hex",
      "base_unit": "PCS",
      "active": true,
      "vat_exempt": false,
      "weight": "0.0120",
      "carton_qty": "550.0000",
      "description": null,
      "units": [
        {
          "code": "PCS",
          "factor": "1.0000"
        },
        {
          "code": "DUS",
          "factor": "550.0000"
        }
      ],
      "attributes": [
        {
          "id": 1,
          "name": "Material",
          "unit": null,
          "value": "Stainless 304"
        }
      ],
      "images": [
        {
          "id": 7,
          "variant_id": null,
          "position": 0,
          "url": "https://erp.example.com/api/v1/product-images/7/large?v=1763260800",
          "thumb_url": "https://erp.example.com/api/v1/product-images/7/thumb?v=1763260800"
        }
      ],
      "variants": [
        {
          "id": 31,
          "sku": "BRG-00012",
          "name": null,
          "options": [],
          "base_price": "1500.00",
          "weight": null,
          "barcodes": [
            "2000000000312"
          ],
          "active": true,
          "attributes": [
            {
              "id": 2,
              "name": "Panjang",
              "unit": "mm",
              "value": "25"
            }
          ],
          "prices": [
            {
              "price_level_id": 2,
              "price_level": "Grosir",
              "unit": "DUS",
              "price": "780000.00"
            }
          ],
          "tiers": [
            {
              "price_level_id": null,
              "price_level": null,
              "unit": "PCS",
              "min_qty": "1000.0000",
              "price": "1400.00",
              "starts_on": null,
              "ends_on": null
            }
          ]
        }
      ],
      "updated_at": "2026-11-16T09:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## GET `/api/v1/products/{id}`

Satu barang (bentuk sama dengan daftar).

Cakupan: `products.read` (Lihat barang).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/products/1
```

Contoh jawaban:

```json
{
  "data": {
    "id": 12,
    "code": "BRG-00012",
    "name": "Baut hex M10"
  }
}
```

## GET `/api/v1/categories`

Kategori barang (datar + parent_id; path = jalur Induk > Anak).

Cakupan: `products.read` (Lihat barang).

| Parameter | Arti |
|---|---|
| `active` | 1 = hanya aktif |
| `updated_since` | Hanya yang berubah sejak waktu ini (ISO 8601) |
| `page` | Halaman |
| `per_page` | Maks. 100 |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/categories?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 4,
      "parent_id": 3,
      "name": "Baut hex",
      "path": "Baut > Baut hex",
      "active": true,
      "updated_at": "2026-11-16T09:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## GET `/api/v1/price-levels`

Level harga (dipakai prices/tiers barang dan price_level pelanggan).

Cakupan: `products.read` (Lihat barang).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/price-levels
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 2,
      "name": "Grosir",
      "position": 2,
      "active": true,
      "updated_at": "2026-11-16T09:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## GET `/api/v1/product-images/{id}/{size}`

Unduh foto barang (size = large atau thumb, WebP). Alamatnya ada di images barang; simpan di sistem Anda, unduh ulang bila ?v= berubah.

Cakupan: `products.read` (Lihat barang).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/product-images/1/{size}
```

Contoh jawaban:

```json
[]
```

## GET `/api/v1/customers`

Daftar pelanggan.

Cakupan: `customers.read` (Lihat pelanggan).

| Parameter | Arti |
|---|---|
| `search` | Cari kode atau nama |
| `code` | Kode pelanggan persis |
| `active` | 1 = hanya aktif, 0 = hanya nonaktif |
| `updated_since` | Hanya yang berubah sejak waktu ini (ISO 8601) |
| `page` | Halaman |
| `per_page` | Maks. 100 |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/customers?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 5,
      "code": "PLG-00005",
      "name": "Toko Maju",
      "contact_name": "Budi",
      "phone": "0811",
      "email": null,
      "address": "Jl. Mawar 2",
      "city": "Kota Surabaya",
      "tax_id": null,
      "payment_terms": 30,
      "credit_limit": "50000000.00",
      "price_level": "Grosir",
      "active": true,
      "updated_at": "2026-11-16T09:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## GET `/api/v1/customers/{id}`

Satu pelanggan.

Cakupan: `customers.read` (Lihat pelanggan).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/customers/1
```

Contoh jawaban:

```json
{
  "data": {
    "id": 5,
    "code": "PLG-00005",
    "name": "Toko Maju"
  }
}
```

## GET `/api/v1/stock`

Saldo stok per varian × gudang (satuan dasar), hanya gudang di cabang pengguna integrasi; units = tersedia per satuan jual (satuan utuh, dibulatkan ke bawah).

Cakupan: `stock.read` (Lihat stok).

| Parameter | Arti |
|---|---|
| `sku` | SKU varian persis |
| `warehouse_id` | Id gudang |
| `warehouse_code` | Kode gudang |
| `available_only` | 1 = hanya saldo yang tersedia > 0 |
| `updated_since` | Hanya saldo yang berubah sejak waktu ini (ISO 8601) |
| `page` | Halaman |
| `per_page` | Maks. 100 |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/stock?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "variant_id": 31,
      "sku": "BRG-00012",
      "product": "Baut hex M10",
      "variant": null,
      "unit": "PCS",
      "warehouse": {
        "id": 1,
        "code": "GD-PST",
        "name": "Gudang Pusat"
      },
      "on_hand": "12000.0000",
      "reserved": "1100.0000",
      "available": "10900.0000",
      "units": [
        {
          "code": "PCS",
          "factor": "1.0000",
          "available": "10900.0000"
        },
        {
          "code": "DUS",
          "factor": "100.0000",
          "available": "109"
        }
      ],
      "updated_at": "2026-11-16T09:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## GET `/api/v1/stock/bundles`

Ketersediaan barang paket per gudang: paket tidak punya saldo sendiri, dihitung dari komponen versi terakhir (jumlah paket utuh yang bisa dibentuk). Webhook stock.changed ikut menyebut paket yang komponennya berubah.

Cakupan: `stock.read` (Lihat stok).

| Parameter | Arti |
|---|---|
| `sku` | SKU paket persis |
| `warehouse_id` | Id gudang |
| `warehouse_code` | Kode gudang |
| `page` | Halaman |
| `per_page` | Maks. 100 |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/stock/bundles?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "variant_id": 40,
      "sku": "PKT-BAUT",
      "product": "Paket baut M8 isi 10",
      "variant": null,
      "unit": "PKT",
      "warehouses": [
        {
          "id": 1,
          "code": "GD-PST",
          "name": "Gudang Pusat",
          "on_hand": "120.0000",
          "reserved": "10.0000",
          "available": "110.0000"
        }
      ],
      "updated_at": "2026-11-16T09:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## GET `/api/v1/sales-orders`

Daftar SO beserta baris, pengiriman (kurir, resi, diterima), invoice (sisa piutang), dan pembayaran DP.

Cakupan: `sales_orders.read` (Lihat sales order).

| Parameter | Arti |
|---|---|
| `external_ref` | Nomor pesanan di sistem Anda |
| `partner_ref` | Kode mitra yang membuat SO |
| `status` | draft, pending, confirmed, partial, done, cancelled (pisahkan koma) |
| `customer_id` | Id pelanggan |
| `code` | Nomor SO |
| `page` | Halaman (mulai 1) |
| `per_page` | Maks. 100 |
| `updated_since` | Hanya yang berubah sejak waktu ini (ISO 8601) |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-orders?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 81,
      "code": "SO-2611-0012",
      "status": "confirmed",
      "backorder": false,
      "external_ref": "ORD-778812",
      "partner_ref": null,
      "date": "2026-11-17",
      "ship_date": null,
      "payment_terms": 0,
      "tax_mode": "inclusive",
      "customer": {
        "id": 5,
        "code": "PLG-00005",
        "external_ref": "USR-1209",
        "name": "Budi Santoso"
      },
      "warehouse": {
        "id": 1,
        "code": "GD-PST"
      },
      "subtotal": "150000.00",
      "discount_amount": "0.00",
      "tax_amount": "16216.00",
      "total": "165000.00",
      "lines": [
        {
          "id": 301,
          "kind": "item",
          "sku": "BT-M8",
          "description": null,
          "account_code": null,
          "unit": "PCS",
          "qty": "100.0000",
          "factor": "1.0000",
          "price": "1500.00",
          "discount_percent": "0.0000",
          "amount": "150000.00",
          "base_qty": "100.0000",
          "delivered_base_qty": "0.0000",
          "invoiced_base_qty": "0.0000"
        },
        {
          "id": 302,
          "kind": "service",
          "sku": null,
          "description": "Ongkos kirim JNE REG",
          "account_code": "4104",
          "unit": null,
          "qty": "1.0000",
          "factor": "1.0000",
          "price": "15000.00",
          "discount_percent": "0.0000",
          "amount": "15000.00",
          "base_qty": "1.0000",
          "delivered_base_qty": "0.0000",
          "invoiced_base_qty": "0.0000"
        }
      ],
      "deliveries": [
        {
          "id": 44,
          "code": "SJ-2611-0009",
          "date": "2026-11-18",
          "status": "posted",
          "courier": "JNE",
          "tracking_no": "JNE0012345",
          "received_at": null
        }
      ],
      "invoices": [],
      "payments": [
        {
          "id": 12,
          "code": "UMJ-2611-0003",
          "date": "2026-11-17",
          "status": "posted",
          "total": "165000.00",
          "reference": "MID-998877"
        }
      ],
      "updated_at": "2026-11-17T10:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## POST `/api/v1/sales-orders`

Buat SO (draf, atau langsung dikonfirmasi dengan confirm = true: stok dipesan; stok kurang = 422 tanpa SO tertinggal). external_ref sama dengan SO yang belum dibatalkan = 409. Kirim header Idempotency-Key supaya kirim ulang aman.

Cakupan: `sales_orders.write` (Buat/konfirmasi/batalkan sales order).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-orders
```

Contoh jawaban:

```json
{
  "data": {
    "id": 81,
    "code": "SO-2611-0012",
    "status": "confirmed",
    "backorder": false,
    "external_ref": "ORD-778812",
    "partner_ref": null,
    "date": "2026-11-17",
    "ship_date": null,
    "payment_terms": 0,
    "tax_mode": "inclusive",
    "customer": {
      "id": 5,
      "code": "PLG-00005",
      "external_ref": "USR-1209",
      "name": "Budi Santoso"
    },
    "warehouse": {
      "id": 1,
      "code": "GD-PST"
    },
    "subtotal": "150000.00",
    "discount_amount": "0.00",
    "tax_amount": "16216.00",
    "total": "165000.00",
    "lines": [
      {
        "id": 301,
        "kind": "item",
        "sku": "BT-M8",
        "description": null,
        "account_code": null,
        "unit": "PCS",
        "qty": "100.0000",
        "factor": "1.0000",
        "price": "1500.00",
        "discount_percent": "0.0000",
        "amount": "150000.00",
        "base_qty": "100.0000",
        "delivered_base_qty": "0.0000",
        "invoiced_base_qty": "0.0000"
      },
      {
        "id": 302,
        "kind": "service",
        "sku": null,
        "description": "Ongkos kirim JNE REG",
        "account_code": "4104",
        "unit": null,
        "qty": "1.0000",
        "factor": "1.0000",
        "price": "15000.00",
        "discount_percent": "0.0000",
        "amount": "15000.00",
        "base_qty": "1.0000",
        "delivered_base_qty": "0.0000",
        "invoiced_base_qty": "0.0000"
      }
    ],
    "deliveries": [
      {
        "id": 44,
        "code": "SJ-2611-0009",
        "date": "2026-11-18",
        "status": "posted",
        "courier": "JNE",
        "tracking_no": "JNE0012345",
        "received_at": null
      }
    ],
    "invoices": [],
    "payments": [
      {
        "id": 12,
        "code": "UMJ-2611-0003",
        "date": "2026-11-17",
        "status": "posted",
        "total": "165000.00",
        "reference": "MID-998877"
      }
    ],
    "updated_at": "2026-11-17T10:00:00+07:00"
  }
}
```

## GET `/api/v1/sales-orders/{id}`

Satu SO (bentuk sama dengan daftar).

Cakupan: `sales_orders.read` (Lihat sales order).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-orders/1
```

Contoh jawaban:

```json
{
  "data": {
    "id": 81,
    "code": "SO-2611-0012",
    "status": "confirmed",
    "backorder": false,
    "external_ref": "ORD-778812",
    "partner_ref": null,
    "date": "2026-11-17",
    "ship_date": null,
    "payment_terms": 0,
    "tax_mode": "inclusive",
    "customer": {
      "id": 5,
      "code": "PLG-00005",
      "external_ref": "USR-1209",
      "name": "Budi Santoso"
    },
    "warehouse": {
      "id": 1,
      "code": "GD-PST"
    },
    "subtotal": "150000.00",
    "discount_amount": "0.00",
    "tax_amount": "16216.00",
    "total": "165000.00",
    "lines": [
      {
        "id": 301,
        "kind": "item",
        "sku": "BT-M8",
        "description": null,
        "account_code": null,
        "unit": "PCS",
        "qty": "100.0000",
        "factor": "1.0000",
        "price": "1500.00",
        "discount_percent": "0.0000",
        "amount": "150000.00",
        "base_qty": "100.0000",
        "delivered_base_qty": "0.0000",
        "invoiced_base_qty": "0.0000"
      },
      {
        "id": 302,
        "kind": "service",
        "sku": null,
        "description": "Ongkos kirim JNE REG",
        "account_code": "4104",
        "unit": null,
        "qty": "1.0000",
        "factor": "1.0000",
        "price": "15000.00",
        "discount_percent": "0.0000",
        "amount": "15000.00",
        "base_qty": "1.0000",
        "delivered_base_qty": "0.0000",
        "invoiced_base_qty": "0.0000"
      }
    ],
    "deliveries": [
      {
        "id": 44,
        "code": "SJ-2611-0009",
        "date": "2026-11-18",
        "status": "posted",
        "courier": "JNE",
        "tracking_no": "JNE0012345",
        "received_at": null
      }
    ],
    "invoices": [],
    "payments": [
      {
        "id": 12,
        "code": "UMJ-2611-0003",
        "date": "2026-11-17",
        "status": "posted",
        "total": "165000.00",
        "reference": "MID-998877"
      }
    ],
    "updated_at": "2026-11-17T10:00:00+07:00"
  }
}
```

## GET `/api/v1/sales-deliveries/{id}/pdf`

PDF surat jalan (tanpa harga, dengan QR bukti terima bila aktif). Butuh izin lihat pengiriman pengguna kunci. ?download=1 = sebagai lampiran.

Cakupan: `sales_orders.read` (Lihat sales order).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-deliveries/1/pdf
```

## GET `/api/v1/pickup-locations`

Gudang yang melayani ambil sendiri (pilihan Pickup di checkout): kode, nama, cabang, alamat, kota, telepon cabang, jam buka. Kirim kodenya sebagai warehouse_code dengan fulfillment = pickup.

Cakupan: `sales_orders.write` (Buat/konfirmasi/batalkan sales order).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/pickup-locations
```

Contoh jawaban:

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

## POST `/api/v1/custom-items/files`

Unggah lampiran barang custom (desain/merek; gambar atau PDF ≤ 10 MB, multipart file). Hasil attachment_path dipakai di custom_items.

Cakupan: `sales_orders.write` (Buat/konfirmasi/batalkan sales order).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/custom-items/files
```

Contoh jawaban:

```json
{
  "data": {
    "attachment_path": "tenants/1/custom-items/upload/…webp",
    "attachment_name": "logo-mitra.png"
  }
}
```

## POST `/api/v1/sales-orders/{id}/confirm`

Konfirmasi SO draf (stok dipesan). Body opsional: backorder.

Cakupan: `sales_orders.write` (Buat/konfirmasi/batalkan sales order).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-orders/1/confirm
```

Contoh jawaban:

```json
{
  "data": {
    "id": 81,
    "code": "SO-2611-0012",
    "status": "confirmed",
    "backorder": false,
    "external_ref": "ORD-778812",
    "partner_ref": null,
    "date": "2026-11-17",
    "ship_date": null,
    "payment_terms": 0,
    "tax_mode": "inclusive",
    "customer": {
      "id": 5,
      "code": "PLG-00005",
      "external_ref": "USR-1209",
      "name": "Budi Santoso"
    },
    "warehouse": {
      "id": 1,
      "code": "GD-PST"
    },
    "subtotal": "150000.00",
    "discount_amount": "0.00",
    "tax_amount": "16216.00",
    "total": "165000.00",
    "lines": [
      {
        "id": 301,
        "kind": "item",
        "sku": "BT-M8",
        "description": null,
        "account_code": null,
        "unit": "PCS",
        "qty": "100.0000",
        "factor": "1.0000",
        "price": "1500.00",
        "discount_percent": "0.0000",
        "amount": "150000.00",
        "base_qty": "100.0000",
        "delivered_base_qty": "0.0000",
        "invoiced_base_qty": "0.0000"
      },
      {
        "id": 302,
        "kind": "service",
        "sku": null,
        "description": "Ongkos kirim JNE REG",
        "account_code": "4104",
        "unit": null,
        "qty": "1.0000",
        "factor": "1.0000",
        "price": "15000.00",
        "discount_percent": "0.0000",
        "amount": "15000.00",
        "base_qty": "1.0000",
        "delivered_base_qty": "0.0000",
        "invoiced_base_qty": "0.0000"
      }
    ],
    "deliveries": [
      {
        "id": 44,
        "code": "SJ-2611-0009",
        "date": "2026-11-18",
        "status": "posted",
        "courier": "JNE",
        "tracking_no": "JNE0012345",
        "received_at": null
      }
    ],
    "invoices": [],
    "payments": [
      {
        "id": 12,
        "code": "UMJ-2611-0003",
        "date": "2026-11-17",
        "status": "posted",
        "total": "165000.00",
        "reference": "MID-998877"
      }
    ],
    "updated_at": "2026-11-17T10:00:00+07:00"
  }
}
```

## POST `/api/v1/sales-orders/{id}/cancel`

Batalkan SO yang belum dikirim (stok yang dipesan dilepas). Body opsional: reason.

Cakupan: `sales_orders.write` (Buat/konfirmasi/batalkan sales order).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-orders/1/cancel
```

Contoh jawaban:

```json
{
  "data": {
    "id": 81,
    "status": "cancelled"
  }
}
```

## GET `/api/v1/spec-templates`

Template spesifikasi per kategori untuk form pesanan barang custom/ODM (isian, jenis number/choice/text, satuan, pilihan, wajib).

Cakupan: `spec_templates.read` (Lihat template spesifikasi barang custom).

| Parameter | Arti |
|---|---|
| `category_id` | Hanya kategori ini |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/spec-templates?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 3,
      "name": "Pupuk custom",
      "category": {
        "id": 12,
        "name": "Pupuk NPK"
      },
      "fields": [
        {
          "key": "formula",
          "label": "Formula",
          "kind": "text",
          "unit": null,
          "options": [],
          "required": true
        },
        {
          "key": "kemasan",
          "label": "Kemasan",
          "kind": "choice",
          "unit": null,
          "options": [
            "Sak 25 kg",
            "Sak 50 kg"
          ],
          "required": true
        }
      ]
    }
  ]
}
```

## GET `/api/v1/sales/summary`

Ringkasan penjualan satu pelanggan (customer_id) atau satu mitra (partner_ref): omzet bersih (DPP, sama dengan Laporan penjualan ERP), per bulan, jumlah SO, dan sisa piutang hari ini. Tanpa HPP/margin. Rentang maks. 2 tahun.

Cakupan: `sales_summary.read` (Lihat ringkasan penjualan per pelanggan/mitra).

| Parameter | Arti |
|---|---|
| `from` | YYYY-MM-DD (wajib) |
| `to` | YYYY-MM-DD (wajib) |
| `customer_id` | Pelanggan (salah satu dengan partner_ref) |
| `partner_ref` | Kode mitra pembuat SO |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales/summary?per_page=10
```

Contoh jawaban:

```json
{
  "data": {
    "from": "2026-01-01",
    "to": "2026-12-31",
    "customer_id": null,
    "partner_ref": "SLS-01",
    "sales": {
      "sales": "12500000.00",
      "returns": "250000.00",
      "net": "12250000.00",
      "invoices": 14
    },
    "months": [
      {
        "month": "2026-11",
        "net": "3100000.00",
        "invoices": 4
      }
    ],
    "orders": {
      "created": 16,
      "confirmed": 15,
      "value": "13800000.00"
    },
    "receivable": {
      "outstanding": "2200000.00",
      "overdue": "0.00",
      "invoices": 2,
      "as_of": "2026-12-08"
    }
  }
}
```

## GET `/api/v1/sales-invoices`

Daftar invoice beserta DP yang dipotong dan sisa piutang.

Cakupan: `sales_invoices.read` (Lihat invoice penjualan).

| Parameter | Arti |
|---|---|
| `status` | draft, posted, cancelled |
| `customer_id` | Id pelanggan |
| `sales_order_id` | Invoice untuk SO ini |
| `partner_ref` | Invoice dari SO bertanda mitra ini |
| `code` | Nomor invoice |
| `page` | Halaman (mulai 1) |
| `per_page` | Maks. 100 |
| `updated_since` | Hanya yang berubah sejak waktu ini (ISO 8601) |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-invoices?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 30,
      "code": "FJ-2611-0004",
      "status": "posted",
      "date": "2026-11-18",
      "due_date": "2026-11-18",
      "customer": {
        "id": 5,
        "code": "PLG-00005",
        "external_ref": "USR-1209",
        "name": "Budi Santoso"
      },
      "sales_order_ids": [
        81
      ],
      "total": "165000.00",
      "advance_amount": "165000.00",
      "receivable": {
        "amount": "0.00",
        "paid": "0.00",
        "returned": "0.00",
        "remaining": "0.00",
        "status": "paid"
      },
      "lines": [],
      "updated_at": "2026-11-18T09:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## GET `/api/v1/sales-invoices/{id}`

Satu invoice (tax_invoice = nomor faktur pajak keluaran bila sudah diisi keuangan).

Cakupan: `sales_invoices.read` (Lihat invoice penjualan).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-invoices/1
```

Contoh jawaban:

```json
{
  "data": {
    "id": 30,
    "code": "FJ-2611-0004",
    "tax_invoice": {
      "no": "04002600123456789",
      "file_url": "/api/v1/sales-invoices/30/tax-invoice"
    },
    "pdf_url": "/api/v1/sales-invoices/30/pdf"
  }
}
```

## GET `/api/v1/sales-invoices/{id}/pdf`

PDF invoice (A4, kop perusahaan; sama dengan Unduh PDF di ERP). ?download=1 = sebagai lampiran. Invoice dibatalkan = 422.

Cakupan: `sales_invoices.read` (Lihat invoice penjualan).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-invoices/1/pdf
```

## GET `/api/v1/sales-invoices/{id}/tax-invoice`

File faktur pajak keluaran (PDF/gambar) yang diunggah keuangan; 404 bila belum ada.

Cakupan: `sales_invoices.read` (Lihat invoice penjualan).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-invoices/1/tax-invoice
```

## POST `/api/v1/sales-orders/{id}/payments`

Catat uang yang sudah diterima (payment gateway/transfer) sebagai DP atas SO. Pengguna kunci berizin posting DP = langsung diposting ke kas/bank; selain itu menunggu verifikasi keuangan. Invoice memotong DP ini otomatis. reference sama untuk SO yang sama = jawaban yang sama (tanpa DP dobel).

Cakupan: `payments.write` (Catat pembayaran pesanan).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-orders/1/payments
```

Contoh jawaban:

```json
{
  "data": {
    "id": 12,
    "code": "UMJ-2611-0003",
    "sales_order_id": 81,
    "date": "2026-11-17",
    "status": "posted",
    "amount": "165000.00",
    "total": "165000.00",
    "reference": "MID-998877",
    "updated_at": "2026-11-17T10:05:00+07:00"
  }
}
```

## POST `/api/v1/sales-orders/{id}/refunds`

Catat uang yang sudah dikembalikan ke pembeli (refund payment gateway/transfer balik) sebagai pengembalian DP SO: dibagi ke DP SO yang masih bersisa (terlama dulu), jurnal kas/bank keluar. Paling banyak sisa pembayaran yang belum dipotong invoice. Pesanan yang sudah ditagih: pakai retur penjualan. reference sama = jawaban yang sama (tanpa refund dobel).

Cakupan: `refunds.write` (Catat refund pesanan).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-orders/1/refunds
```

Contoh jawaban:

```json
{
  "data": {
    "sales_order_id": 81,
    "reference": "RF-5521",
    "amount": "165000.00",
    "date": "2026-11-18",
    "payments": [
      {
        "payment_id": 12,
        "payment_code": "UMJ-2611-0003",
        "amount": "165000.00"
      }
    ],
    "updated_at": "2026-11-18T10:00:00+07:00"
  }
}
```

## GET `/api/v1/sales-quotations`

Penawaran yang sudah dikirim ke pelanggan (status sent, accepted, rejected, expired); draf dan menunggu persetujuan tidak tampil.

Cakupan: `sales_quotations.read` (Lihat penawaran).

| Parameter | Arti |
|---|---|
| `customer_id` | Id pelanggan |
| `customer_external_ref` | Id pembeli di sistem Anda |
| `code` | Nomor dokumen |
| `page` | Halaman (mulai 1) |
| `per_page` | Maks. 100 |
| `updated_since` | Hanya yang berubah sejak waktu ini (ISO 8601) |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-quotations?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 15,
      "code": "QT-2611-0007",
      "date": "2026-11-12",
      "valid_until": "2026-11-26",
      "status": "sent",
      "customer": {
        "id": 5,
        "code": "PLG-00005",
        "external_ref": "USR-1209",
        "name": "PT Maju"
      },
      "tax_mode": "exclusive",
      "dp_percent": "30.00",
      "subtotal": "15000000.00",
      "discount_amount": "0.00",
      "tax_amount": "1650000.00",
      "total": "16650000.00",
      "lines": [
        {
          "kind": "item",
          "sku": "BT-M8",
          "description": null,
          "unit": "DUS",
          "qty": "100.0000",
          "price": "150000.00",
          "discount_percent": "0.0000",
          "amount": "15000000.00"
        }
      ],
      "pdf_url": "/api/v1/sales-quotations/15/pdf",
      "updated_at": "2026-11-12T10:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## GET `/api/v1/sales-quotations/{id}`

Satu penawaran.

Cakupan: `sales_quotations.read` (Lihat penawaran).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-quotations/1
```

Contoh jawaban:

```json
{
  "data": {
    "id": 15,
    "code": "QT-2611-0007",
    "date": "2026-11-12",
    "valid_until": "2026-11-26",
    "status": "sent",
    "customer": {
      "id": 5,
      "code": "PLG-00005",
      "external_ref": "USR-1209",
      "name": "PT Maju"
    },
    "tax_mode": "exclusive",
    "dp_percent": "30.00",
    "subtotal": "15000000.00",
    "discount_amount": "0.00",
    "tax_amount": "1650000.00",
    "total": "16650000.00",
    "lines": [
      {
        "kind": "item",
        "sku": "BT-M8",
        "description": null,
        "unit": "DUS",
        "qty": "100.0000",
        "price": "150000.00",
        "discount_percent": "0.0000",
        "amount": "15000000.00"
      }
    ],
    "pdf_url": "/api/v1/sales-quotations/15/pdf",
    "updated_at": "2026-11-12T10:00:00+07:00"
  }
}
```

## GET `/api/v1/sales-quotations/{id}/pdf`

PDF penawaran (surat dengan kop, sama dengan yang dikirim ke pelanggan). ?download=1 = sebagai lampiran.

Cakupan: `sales_quotations.read` (Lihat penawaran).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-quotations/1/pdf
```

## GET `/api/v1/proforma-invoices`

Proforma yang sudah diterbitkan (tagihan DP atau pelunasan sebelum invoice); draf dan dibatalkan tidak tampil. Filter tambahan sales_order_id.

Cakupan: `proformas.read` (Lihat proforma invoice).

| Parameter | Arti |
|---|---|
| `customer_id` | Id pelanggan |
| `customer_external_ref` | Id pembeli di sistem Anda |
| `code` | Nomor dokumen |
| `page` | Halaman (mulai 1) |
| `per_page` | Maks. 100 |
| `updated_since` | Hanya yang berubah sejak waktu ini (ISO 8601) |
| `sales_order_id` | Proforma untuk SO ini |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/proforma-invoices?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 4,
      "code": "PI-2611-0002",
      "date": "2026-11-13",
      "valid_until": "2026-11-20",
      "status": "issued",
      "source": {
        "sales_order_id": 81,
        "sales_quotation_id": null,
        "code": "SO-2611-0012"
      },
      "customer": {
        "id": 5,
        "code": "PLG-00005",
        "external_ref": "USR-1209",
        "name": "PT Maju"
      },
      "tax_mode": "exclusive",
      "total": "16650000.00",
      "charge_mode": "dp_percent",
      "charge_amount": "4995000.00",
      "bank_details": "BCA 123-456 a.n. PT Contoh",
      "lines": [],
      "pdf_url": "/api/v1/proforma-invoices/4/pdf",
      "updated_at": "2026-11-13T09:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## GET `/api/v1/proforma-invoices/{id}`

Satu proforma.

Cakupan: `proformas.read` (Lihat proforma invoice).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/proforma-invoices/1
```

Contoh jawaban:

```json
{
  "data": {
    "id": 4,
    "code": "PI-2611-0002",
    "date": "2026-11-13",
    "valid_until": "2026-11-20",
    "status": "issued",
    "source": {
      "sales_order_id": 81,
      "sales_quotation_id": null,
      "code": "SO-2611-0012"
    },
    "customer": {
      "id": 5,
      "code": "PLG-00005",
      "external_ref": "USR-1209",
      "name": "PT Maju"
    },
    "tax_mode": "exclusive",
    "total": "16650000.00",
    "charge_mode": "dp_percent",
    "charge_amount": "4995000.00",
    "bank_details": "BCA 123-456 a.n. PT Contoh",
    "lines": [],
    "pdf_url": "/api/v1/proforma-invoices/4/pdf",
    "updated_at": "2026-11-13T09:00:00+07:00"
  }
}
```

## GET `/api/v1/proforma-invoices/{id}/pdf`

PDF proforma (kop, rekening tujuan). ?download=1 = sebagai lampiran.

Cakupan: `proformas.read` (Lihat proforma invoice).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/proforma-invoices/1/pdf
```

## GET `/api/v1/sales-returns`

Daftar retur penjualan beserta status dan penyelesaian uangnya.

Cakupan: `sales_returns.read` (Lihat retur penjualan).

| Parameter | Arti |
|---|---|
| `external_ref` | Nomor pengajuan retur di sistem Anda |
| `status` | draft, pending, posted, cancelled |
| `sales_order_id` | Retur untuk SO ini |
| `code` | Nomor retur |
| `page` | Halaman (mulai 1) |
| `per_page` | Maks. 100 |
| `updated_since` | Hanya yang berubah sejak waktu ini (ISO 8601) |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-returns?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 7,
      "code": "RJ-2611-0002",
      "external_ref": "RET-3301",
      "status": "draft",
      "date": "2026-11-20",
      "reason": "Barang rusak saat diterima",
      "source": {
        "type": "invoice",
        "id": 30,
        "code": "FJ-2611-0004"
      },
      "customer": {
        "id": 5,
        "code": "PLG-00005",
        "external_ref": "USR-1209",
        "name": "Budi Santoso"
      },
      "total": "16500.00",
      "settlement": {
        "applied": "0.00",
        "credit": "0.00",
        "refund": "0.00"
      },
      "lines": [
        {
          "sku": "BT-M8",
          "unit": "PCS",
          "qty": "10.0000",
          "condition": "damaged",
          "amount": "15000.00"
        }
      ],
      "updated_at": "2026-11-20T09:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## POST `/api/v1/sales-returns`

Ajukan retur pembeli sebagai draf retur penjualan atas SO-nya. Sumber dipilih otomatis: invoice SO yang bisa menampung semua barang, atau surat jalan yang belum ditagih (pesanan dikurangi). Gudang memeriksa barang lalu memposting di ERP; ikuti statusnya lewat webhook sales_return.updated. external_ref sama dengan retur yang belum dibatalkan = 409.

Cakupan: `sales_returns.write` (Ajukan retur penjualan).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-returns
```

Contoh jawaban:

```json
{
  "data": {
    "id": 7,
    "code": "RJ-2611-0002",
    "external_ref": "RET-3301",
    "status": "draft",
    "date": "2026-11-20",
    "reason": "Barang rusak saat diterima",
    "source": {
      "type": "invoice",
      "id": 30,
      "code": "FJ-2611-0004"
    },
    "customer": {
      "id": 5,
      "code": "PLG-00005",
      "external_ref": "USR-1209",
      "name": "Budi Santoso"
    },
    "total": "16500.00",
    "settlement": {
      "applied": "0.00",
      "credit": "0.00",
      "refund": "0.00"
    },
    "lines": [
      {
        "sku": "BT-M8",
        "unit": "PCS",
        "qty": "10.0000",
        "condition": "damaged",
        "amount": "15000.00"
      }
    ],
    "updated_at": "2026-11-20T09:00:00+07:00"
  }
}
```

## GET `/api/v1/sales-returns/{id}`

Satu retur.

Cakupan: `sales_returns.read` (Lihat retur penjualan).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/sales-returns/1
```

Contoh jawaban:

```json
{
  "data": {
    "id": 7,
    "code": "RJ-2611-0002",
    "external_ref": "RET-3301",
    "status": "draft",
    "date": "2026-11-20",
    "reason": "Barang rusak saat diterima",
    "source": {
      "type": "invoice",
      "id": 30,
      "code": "FJ-2611-0004"
    },
    "customer": {
      "id": 5,
      "code": "PLG-00005",
      "external_ref": "USR-1209",
      "name": "Budi Santoso"
    },
    "total": "16500.00",
    "settlement": {
      "applied": "0.00",
      "credit": "0.00",
      "refund": "0.00"
    },
    "lines": [
      {
        "sku": "BT-M8",
        "unit": "PCS",
        "qty": "10.0000",
        "condition": "damaged",
        "amount": "15000.00"
      }
    ],
    "updated_at": "2026-11-20T09:00:00+07:00"
  }
}
```

## GET `/api/v1/configurators`

Konfigurator yang diterbitkan: kelompok, pilihan (excludes = tidak bisa bersama), qty minimal, tingkat qty. Tanpa HPP/margin.

Cakupan: `configurator.read` (Lihat konfigurator produk dan hitung harga).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/configurators
```

## GET `/api/v1/configurators/{id}`

Satu konfigurator (bentuk sama dengan daftar).

Cakupan: `configurator.read` (Lihat konfigurator produk dan hitung harga).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/configurators/1
```

## POST `/api/v1/configurators/{id}/quote`

Harga pasti untuk pilihan + qty: harga satuan, total, dan harga di tingkat qty berikutnya. Pilihan tidak sah = 422 dengan alasan per kelompok; bahan tanpa harga = 422 price.

Cakupan: `configurator.read` (Lihat konfigurator produk dan hitung harga).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/configurators/1/quote
```

Contoh jawaban:

```json
{
  "data": {
    "qty": "1000.0000",
    "unit_price": "12500.00",
    "total": "12500000.00",
    "tier_qty": "1000.0000",
    "next_tier": {
      "qty": "5000.0000",
      "unit_price": "11800.00"
    },
    "choices": [
      {
        "group": "kemasan",
        "group_name": "Kemasan",
        "options": [
          {
            "key": "botol1l",
            "name": "Botol 1 L"
          }
        ]
      }
    ],
    "summary": "Formula: NPK 7-7-7; Kemasan: Botol 1 L"
  }
}
```

## POST `/api/v1/configurators/{id}/submissions`

Kirim pengajuan: harga dihitung ulang di server, dibuat lead (sumber Website; kontak yang sudah ada dipakai) + peluang di pipeline CRM, PIC dikabari. Kirim header Idempotency-Key.

Cakupan: `configurator.submit` (Kirim pengajuan konfigurator (lead + peluang)).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/configurators/1/submissions
```

Contoh jawaban:

```json
{
  "data": {
    "id": 12,
    "qty": "1000.0000",
    "unit_price": "12500.00",
    "total": "12500000.00",
    "lead_code": "LD-00042",
    "opportunity_code": "OPP-00031"
  }
}
```

## GET `/api/v1/transport-orders`

Daftar order angkut beserta titik (status per titik), muatan, dan tautan lacak publik.

Cakupan: `transport_orders.read` (Lihat order angkut).

| Parameter | Arti |
|---|---|
| `customer_ref` | Nomor permintaan di sistem Anda |
| `partner_ref` | Kode mitra pembuat |
| `status` | draft, confirmed, in_transit, delivered, cancelled (pisahkan koma) |
| `customer_id` | Id pelanggan |
| `code` | Nomor resi |
| `page` | Halaman (mulai 1) |
| `per_page` | Maks. 100 |
| `updated_since` | Hanya yang berubah sejak waktu ini (ISO 8601) |

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/transport-orders?per_page=10
```

Contoh jawaban:

```json
{
  "data": [
    {
      "id": 21,
      "code": "RS-2612-0007",
      "status": "draft",
      "date": "2026-12-08",
      "pickup_date": "2026-12-09",
      "customer": {
        "id": 5,
        "code": "PLG-00005",
        "external_ref": null,
        "name": "CV Tani Makmur"
      },
      "customer_ref": "REQ-1201",
      "partner_ref": "AGN-012",
      "transport_type": {
        "code": "CDD",
        "name": "Colt diesel double"
      },
      "amount": "0.00",
      "notes": null,
      "tracking_url": "https://erp.example.com/lacak/abc…",
      "stops": [
        {
          "seq": 0,
          "kind": "pickup",
          "name": "Gudang Pupuk",
          "address": "Jl. Raya 1",
          "city_code": "35.15",
          "city": "Kab. Sidoarjo",
          "status": "pending",
          "status_label": "Menunggu",
          "arrived_at": null,
          "status_at": null,
          "receiver_name": null,
          "reason": null
        },
        {
          "seq": 1,
          "kind": "drop",
          "name": "Toko Tani",
          "address": "Desa Sumber",
          "city_code": "35.07",
          "city": "Kab. Malang",
          "status": "pending",
          "status_label": "Menunggu",
          "arrived_at": null,
          "status_at": null,
          "receiver_name": null,
          "reason": null
        }
      ],
      "cargo": [
        {
          "description": "Pupuk NPK 50 kg",
          "qty": "100",
          "packaging": "Sak",
          "weight_per_unit": "50",
          "volume_per_unit": null
        }
      ],
      "updated_at": "2026-12-08T10:00:00+07:00"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 50,
    "total": 1,
    "last_page": 1
  }
}
```

## POST `/api/v1/transport-orders`

Minta pengiriman: order angkut masuk sebagai draf, PIC armada mengonfirmasi di ERP. customer_ref sama dengan order yang belum dibatalkan = 409. Kirim header Idempotency-Key.

Cakupan: `transport_orders.write` (Minta/batalkan order angkut).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/transport-orders
```

Contoh jawaban:

```json
{
  "data": {
    "id": 21,
    "code": "RS-2612-0007",
    "status": "draft",
    "date": "2026-12-08",
    "pickup_date": "2026-12-09",
    "customer": {
      "id": 5,
      "code": "PLG-00005",
      "external_ref": null,
      "name": "CV Tani Makmur"
    },
    "customer_ref": "REQ-1201",
    "partner_ref": "AGN-012",
    "transport_type": {
      "code": "CDD",
      "name": "Colt diesel double"
    },
    "amount": "0.00",
    "notes": null,
    "tracking_url": "https://erp.example.com/lacak/abc…",
    "stops": [
      {
        "seq": 0,
        "kind": "pickup",
        "name": "Gudang Pupuk",
        "address": "Jl. Raya 1",
        "city_code": "35.15",
        "city": "Kab. Sidoarjo",
        "status": "pending",
        "status_label": "Menunggu",
        "arrived_at": null,
        "status_at": null,
        "receiver_name": null,
        "reason": null
      },
      {
        "seq": 1,
        "kind": "drop",
        "name": "Toko Tani",
        "address": "Desa Sumber",
        "city_code": "35.07",
        "city": "Kab. Malang",
        "status": "pending",
        "status_label": "Menunggu",
        "arrived_at": null,
        "status_at": null,
        "receiver_name": null,
        "reason": null
      }
    ],
    "cargo": [
      {
        "description": "Pupuk NPK 50 kg",
        "qty": "100",
        "packaging": "Sak",
        "weight_per_unit": "50",
        "volume_per_unit": null
      }
    ],
    "updated_at": "2026-12-08T10:00:00+07:00"
  }
}
```

## GET `/api/v1/transport-orders/{id}`

Satu order angkut (bentuk sama dengan daftar).

Cakupan: `transport_orders.read` (Lihat order angkut).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/transport-orders/1
```

Contoh jawaban:

```json
{
  "data": {
    "id": 21,
    "code": "RS-2612-0007",
    "status": "draft",
    "date": "2026-12-08",
    "pickup_date": "2026-12-09",
    "customer": {
      "id": 5,
      "code": "PLG-00005",
      "external_ref": null,
      "name": "CV Tani Makmur"
    },
    "customer_ref": "REQ-1201",
    "partner_ref": "AGN-012",
    "transport_type": {
      "code": "CDD",
      "name": "Colt diesel double"
    },
    "amount": "0.00",
    "notes": null,
    "tracking_url": "https://erp.example.com/lacak/abc…",
    "stops": [
      {
        "seq": 0,
        "kind": "pickup",
        "name": "Gudang Pupuk",
        "address": "Jl. Raya 1",
        "city_code": "35.15",
        "city": "Kab. Sidoarjo",
        "status": "pending",
        "status_label": "Menunggu",
        "arrived_at": null,
        "status_at": null,
        "receiver_name": null,
        "reason": null
      },
      {
        "seq": 1,
        "kind": "drop",
        "name": "Toko Tani",
        "address": "Desa Sumber",
        "city_code": "35.07",
        "city": "Kab. Malang",
        "status": "pending",
        "status_label": "Menunggu",
        "arrived_at": null,
        "status_at": null,
        "receiver_name": null,
        "reason": null
      }
    ],
    "cargo": [
      {
        "description": "Pupuk NPK 50 kg",
        "qty": "100",
        "packaging": "Sak",
        "weight_per_unit": "50",
        "volume_per_unit": null
      }
    ],
    "updated_at": "2026-12-08T10:00:00+07:00"
  }
}
```

## POST `/api/v1/transport-orders/{id}/cancel`

Batalkan permintaan yang masih draf (belum dikonfirmasi). Body opsional: reason. Butuh izin batal order angkut pengguna kunci.

Cakupan: `transport_orders.write` (Minta/batalkan order angkut).

```bash
curl -H "Authorization: Bearer <kunci>" https://erp.boq.co.id/api/v1/transport-orders/1/cancel
```

Contoh jawaban:

```json
{
  "data": {
    "id": 21,
    "status": "cancelled"
  }
}
```

## Kode galat

| Status | Arti |
|---|---|
| 401 | Kunci API tidak ada, salah, dicabut, atau kedaluwarsa (`token_required` bila memakai sesi browser). |
| 403 | Ditolak: `api_disabled`, `api_suspended`, `ip_not_allowed`, `scope_missing`, `scope_not_enabled`, `module_disabled`, `permission_missing`. |
| 404 | Data tidak ada atau di luar akses pengguna kunci (tenant/cabang). |
| 422 | Parameter tidak sah: `errors` berisi pesan per isian. |
| 429 | `rate_limited`: batas panggilan per menit terlewati; tunggu `Retry-After` detik. |

## Webhook

ERP mengirim POST JSON ke alamat webhook setiap ada perubahan yang dipilih. Header: `X-Erp-Event`, `X-Erp-Delivery` (id unik, untuk mencegah diproses dua kali), `X-Erp-Timestamp`, `X-Erp-Signature`.

Periksa tanda tangan: `sha256=` + HMAC-SHA256 dari `<X-Erp-Timestamp>.<isi mentah>` dengan rahasia webhook. Tolak bila beda atau timestamp lebih dari 5 menit.

```php
$expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
if (! hash_equals($expected, $signature)) abort(401);
```

Jawab 2xx dalam 10 detik lalu proses di belakang. Selain 2xx dicoba ulang 1 menit, 5 menit, 30 menit, 2 jam, dan 6 jam kemudian. Urutan kabar tidak dijamin: ambil data terbaru lewat API.

### `product.changed` · Barang berubah

Barang, varian, harga level, harga bertingkat, foto, atau atributnya berubah. Ambil ulang lewat GET /api/v1/products/{id}.

```json
{
  "id": "7f3c…",
  "event": "product.changed",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "product_ids": [
      12,
      13
    ],
    "urls": [
      "/api/v1/products/12",
      "/api/v1/products/13"
    ]
  }
}
```

### `product.deleted` · Barang dihapus

Barang dihapus dari ERP (beserta variannya). Hapus atau sembunyikan barang ini di sistem Anda.

```json
{
  "id": "7f3c…",
  "event": "product.deleted",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "product_ids": [
      12
    ],
    "codes": [
      "BRG-00012"
    ],
    "skus": [
      "BT-M10"
    ]
  }
}
```

### `stock.changed` · Stok berubah

Saldo (ada/dipesan/tersedia) varian berubah di gudang mana pun. Ambil ulang lewat GET /api/v1/stock?sku=.

```json
{
  "id": "7f3c…",
  "event": "stock.changed",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "variant_ids": [
      31
    ],
    "skus": [
      "BT-M8"
    ]
  }
}
```

### `sales_order.updated` · Sales order berubah

SO dibuat atau statusnya berubah (dikonfirmasi, dikirim sebagian/selesai, ditutup, dibatalkan). Ambil ulang GET /api/v1/sales-orders/{id}.

```json
{
  "id": "7f3c…",
  "event": "sales_order.updated",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "id": 81,
    "code": "SO-2611-0012",
    "external_ref": "ORD-778812",
    "status": "confirmed",
    "url": "/api/v1/sales-orders/81"
  }
}
```

### `sales_delivery.updated` · Pengiriman berubah

Surat jalan diposting (barang dikirim), no. resinya berubah, atau dibatalkan.

```json
{
  "id": "7f3c…",
  "event": "sales_delivery.updated",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "id": 44,
    "code": "SJ-2611-0009",
    "status": "posted",
    "courier": "JNE",
    "tracking_no": "JNE0012345",
    "sales_order_ids": [
      81
    ]
  }
}
```

### `sales_delivery.received` · Barang diterima

Bukti terima surat jalan dicatat (penerima mengisi lewat QR atau staf menandai diterima).

```json
{
  "id": "7f3c…",
  "event": "sales_delivery.received",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "id": 44,
    "code": "SJ-2611-0009",
    "received_at": "2026-11-19T14:02:00+07:00",
    "sales_order_ids": [
      81
    ]
  }
}
```

### `sales_invoice.updated` · Invoice berubah

Invoice diposting (tagihan terbit) atau dibatalkan. Ambil ulang GET /api/v1/sales-invoices/{id}.

```json
{
  "id": "7f3c…",
  "event": "sales_invoice.updated",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "id": 30,
    "code": "FJ-2611-0004",
    "status": "posted",
    "sales_order_ids": [
      81
    ],
    "url": "/api/v1/sales-invoices/30"
  }
}
```

### `sales_invoice.tax_invoice` · Faktur pajak terbit

Nomor atau file faktur pajak keluaran invoice diisi/diubah keuangan.

```json
{
  "id": "7f3c…",
  "event": "sales_invoice.tax_invoice",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "id": 30,
    "code": "FJ-2611-0004",
    "tax_invoice_no": "04002600123456789",
    "url": "/api/v1/sales-invoices/30"
  }
}
```

### `sales_invoice.paid` · Invoice lunas

Piutang invoice lunas (pelunasan, DP, atau retur menutup sisanya).

```json
{
  "id": "7f3c…",
  "event": "sales_invoice.paid",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "id": 30,
    "code": "FJ-2611-0004",
    "sales_order_ids": [
      81
    ],
    "url": "/api/v1/sales-invoices/30"
  }
}
```

### `payment.updated` · Pembayaran DP berubah

DP pelanggan diposting (uang tercatat), menunggu verifikasi keuangan, ditolak kembali draf, atau dibatalkan.

```json
{
  "id": "7f3c…",
  "event": "payment.updated",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "id": 12,
    "code": "UMJ-2611-0003",
    "sales_order_id": 81,
    "status": "posted",
    "reference": "MID-998877"
  }
}
```

### `sales_return.updated` · Retur berubah

Retur penjualan dibuat, diajukan persetujuan, diposting (barang diterima kembali, piutang/uang diselesaikan), atau dibatalkan.

```json
{
  "id": "7f3c…",
  "event": "sales_return.updated",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "id": 7,
    "code": "RJ-2611-0002",
    "external_ref": "RET-3301",
    "status": "posted",
    "url": "/api/v1/sales-returns/7"
  }
}
```

### `refund.created` · Refund dicatat

Pengembalian DP dicatat (lewat API atau layar ERP).

```json
{
  "id": "7f3c…",
  "event": "refund.created",
  "occurred_at": "2026-11-17T10:00:00+07:00",
  "data": {
    "payment_id": 12,
    "payment_code": "UMJ-2611-0003",
    "sales_order_id": 81,
    "amount": "165000.00",
    "reference": "RF-5521",
    "url": "/api/v1/sales-orders/81"
  }
}
```