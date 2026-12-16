# REST API — SIM Kepegawaian & Aset

Autentikasi token Bearer (Laravel Sanctum). Semua endpoint menghormati
pembatasan peran/unit yang sama dengan antarmuka web.

## Login

```http
POST /api/login
Content-Type: application/json

{"email": "superadmin@sim.test", "password": "password"}
```

Respons `200`: `{"token": "...", "user": {"id": 1, "name": "...", "peran_aplikasi": "Superadmin"}}`
Akun nonaktif dan kredensial salah ditolak `422`.

## Daftar pegawai

```http
GET /api/pegawai
Authorization: Bearer <token>
```

Respons `200`: `{"data": [{"id": 1, "nip": "...", "nama_lengkap": "...", "unit_kerja": {...}, "jabatan": {...}}]}`
Pegawai biasa hanya menerima data dirinya; Pimpinan/Operator hanya unit dan
sub-unitnya. Tanpa token: `401`.

## Daftar aset

```http
GET /api/aset
Authorization: Bearer <token>
```

Respons `200`: `{"data": [{"id": 1, "kode_aset": "BMN-0001", "nama_aset": "...", "nilai_buku": "7400000.00", "penyusutan_per_tahun": "3700000.00", "kategori": {...}, "unit_kerja": {...}}]}`

## Catatan pengembangan

API saat ini baca-saja untuk integrasi antar-aplikasi. Pengembangan lanjutan
yang direncanakan: endpoint tulis (pengajuan cuti/peminjaman), paginasi dan
filter, versioning `/api/v1`, serta dokumentasi OpenAPI.
