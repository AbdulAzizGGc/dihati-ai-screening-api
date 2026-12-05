# AD-13 — Konfigurasi AI: API Skrining Awal ASD (DIHATI)

Layanan AI yang **dipanggil oleh sistem DIHATI** untuk skrining awal autisme (ASD) anak 4–15 tahun.
AI berdiri sendiri sebagai API; sistem cukup mengambil pertanyaan, mengirim jawaban, dan menampilkan
hasil. Semua pengaturan AI ada di folder `model/` sesuai spesifikasi yang disepakati.
**Hasil skrining bukan diagnosis.**

```
Sistem DIHATI (PHP)                      API AD-13 (Python)
  ├─ GET  /kuesioner?umur=7   ───────►   pertanyaan + pilihan jawaban (versi sesuai umur)
  └─ POST /screening          ───────►   skor AQ-10 + aturan resmi + XGBoost → hasil & tingkat risiko
```

## Struktur repo
| Bagian | Isi | Peran |
|---|---|---|
| **Inti AI (produk AD-13)** | `api.py`, `screening_core.py`, `model/`, `requirements.txt`, `jalankan_api.bat` | Layanan yang dipanggil sistem |
| **Konfigurasi AI** | `model/ai_config.json`, `model/kuesioner.json`, `model/asd_xgb_model_v11.json` | Semua nilai keputusan, teks pertanyaan, dan model |
| **Integrasi** | `integrasi/screening_client.php` | Fungsi PHP yang disalin ke sistem DIHATI |
| **Pelatihan** | `scripts/latih_model.py` | Validasi data + melatih ulang model |
| **Penguji** | `tests/`, `penguji/` | Hanya untuk membuktikan model bekerja sebagai skrining AI; tidak dipasang ke sistem |

## Spesifikasi AI (yang disepakati)
- **Kuesioner**: AQ-10 (Autism Research Centre, Cambridge; NICE CG142), versi dipilih otomatis dari umur.

| Versi | Umur | Diisi oleh | Butir bernilai 1 bila "setuju" | Butir bernilai 1 bila "tidak setuju" |
|---|---|---|---|---|
| anak | 4–11 | orang tua | 1, 5, 7, 10 | 2, 3, 4, 6, 8, 9 |
| remaja | 12–15 | orang tua | 1, 5, 8, 10 | 2, 3, 4, 6, 7, 9 |
| dewasa | 16–80 | sendiri | 1, 7, 8, 10 | 2, 3, 4, 5, 6, 9 |

  Sumber kunci skoring: formulir resmi [anak](https://bhh.psychiatry.ufl.edu/wordpress/files/2024/03/AQ10-Child.pdf),
  [remaja](https://bhh.psychiatry.ufl.edu/wordpress/files/2024/03/AQ10-Adolescent.pdf),
  [dewasa](https://bhh.psychiatry.ufl.edu/wordpress/files/2024/03/AQ10-Adult.pdf).
- **Keputusan rujuk** = aturan resmi: skor **≥ 6** → "Indikasi ASD - rujuk ke profesional".
- **Probabilitas** = XGBoost v1.1 (monotone: jawaban yang lebih berisiko tidak pernah menurunkan probabilitas).
- **Tingkat risiko** (metode hibrida, tidak pernah bertentangan dengan keputusan rujuk):

| Keputusan | Probabilitas | Tingkat risiko | Saran tampilan di sistem |
|---|---|---|---|
| Tidak terindikasi | < 0,3 | rendah | Tidak Terindikasi |
| Tidak terindikasi | ≥ 0,3 | sedang | Perlu Dipantau |
| Indikasi ASD | < 0,7 | sedang | Perlu Evaluasi Lanjutan (Indikasi Sedang) |
| Indikasi ASD | ≥ 0,7 | tinggi | Perlu Evaluasi Lanjutan (Indikasi Tinggi) |

- **Persetujuan** wajib (`persetujuan: true`), **kunci API** wajib, **log** tanpa nama di `data/screening_log.db`.
- Pertanyaan di `model/kuesioner.json`: bahasa sederhana + contoh, arah tiap butir sama dengan AQ-10 resmi
  (dicek tes). Status: draf, **belum divalidasi psikolog** — lihat "Hak cipta dan validasi".

## Kontrak API
Alamat bawaan `http://127.0.0.1:8013`, dokumentasi interaktif di `/docs`. Semua endpoint kecuali
`/health` butuh header `X-API-Key` (isi `api_key.txt`, dibuat otomatis, atau variabel `ASD_API_KEY`).

| Metode | Alamat | Fungsi |
|---|---|---|
| GET | `/health` | Cek layanan hidup + versi model |
| GET | `/config` | Konfigurasi AI aktif |
| GET | `/kuesioner?umur=7` | Pertanyaan + pilihan jawaban untuk umur itu (anak/remaja) |
| POST | `/screening` | Skrining 1 responden |
| POST | `/screening/batch` | Banyak responden (maks 500) |

**`GET /kuesioner?umur=7`**
```json
{"versi_kuesioner":"anak","label":"Anak (4–11 tahun)","diisi_oleh":"orang tua",
 "pilihan":[{"nilai":"sangat_setuju","label":"Sangat setuju"}, "...4 pilihan..."],
 "pertanyaan":[{"no":1,"tanya":"Anak saya sering mendengar suara-suara kecil ...","contoh":"Misalnya ..."}, "...10 butir..."],
 "catatan":"Hasil screening bukan diagnosis. Wajib dikonfirmasi tenaga profesional."}
```

**`POST /screening`** — kirim `jawaban` (10 nilai dari `pilihan`) **atau** A1–A10 (0/1):
```json
{"jawaban":["agak_tidak_setuju","agak_setuju","...10 butir..."],
 "Age":7,"Sex":"m","Jaundice":"no","Family_ASD":"no","persetujuan":true,"id_responden":"R-002"}
```
```json
{"id_responden":"R-002","versi_kuesioner":"anak","skor_AQ10":8,"aturan_AQ10":"YES",
 "probabilitas":0.9997,"tingkat_risiko":"tinggi","hasil":"Indikasi ASD - rujuk ke profesional",
 "item":{"A1":0,"A2":0,"A3":1,"...":1},"versi_model":"v1.1","waktu":"2026-12-06T01:46:24+00:00",
 "catatan":"Hasil screening bukan diagnosis. Wajib dikonfirmasi tenaga profesional."}
```
Kesalahan: 401 (kunci salah/tidak ada), 404 (kuesioner versi itu belum ada), 413 (batch > 500),
422 (input tidak valid, umur di luar cakupan, tanpa persetujuan).

## Memasang di sistem DIHATI (PHP)
1. Jalankan API: klik 2x `jalankan_api.bat` (pertama kali memasang paket Python, butuh internet).
2. Salin `integrasi/screening_client.php` ke sistem; atur kunci lewat variabel lingkungan `ASD_API_KEY`
   (atau ubah `asd_api_key()`). Kunci **tidak boleh** dikirim ke browser. Bila API berjalan di
   komputer lain, atur `ASD_API_URL` (lihat "Berbagi ke tim").
3. Panggil dari sisi server:
```php
$k = asd_kuesioner(7);            // tampilkan $k['data']['pertanyaan'] dan $k['data']['pilihan']
$h = asd_screening([              // setelah orang tua menjawab
    'persetujuan' => true, 'Age' => 7, 'Sex' => 'm', 'Jaundice' => 'no', 'Family_ASD' => 'no',
    'jawaban' => $jawaban10, 'id_responden' => $kodeTanpaNama,
]);
if ($h['ok']) { $hasil = $h['data']; } else { $pesan = $h['error']; }
```

## Berbagi ke tim
Semua pengaturan lewat variabel lingkungan; tanpa pengaturan, API dan klien memakai `127.0.0.1:8013`.

| Variabel | Dipakai oleh | Bawaan | Contoh |
|---|---|---|---|
| `ASD_API_HOST` | `jalankan_api.bat` | `127.0.0.1` (hanya komputer ini) | `0.0.0.0` (bisa diakses satu WiFi) |
| `ASD_API_PORT` | `jalankan_api.bat` | `8013` | `8020` |
| `ASD_API_URL` | `integrasi/screening_client.php` | `http://127.0.0.1:8013` | `http://192.168.1.10:8013` |
| `ASD_API_KEY` | API dan klien PHP | isi `api_key.txt` | kunci dari pemilik API |

**Setiap anggota menjalankan API sendiri (disarankan):** clone repo, klik 2x `jalankan_api.bat`.
Kunci dibuat otomatis per laptop, tidak ada yang perlu dibagikan.

**Satu API dipakai bersama di satu WiFi:**
1. Pemilik API: cari IP laptop dengan `ipconfig`, lalu di PowerShell dari folder repo:
   ```powershell
   $env:ASD_API_HOST = '0.0.0.0'; .\jalankan_api.bat
   ```
   Izinkan Windows Firewall hanya untuk **Private network**.
2. Laptop teman (yang menjalankan sistem DIHATI), sebelum menyalakan server PHP:
   ```powershell
   $env:ASD_API_URL = 'http://192.168.1.10:8013'; $env:ASD_API_KEY = '<kunci dari pemilik API>'
   ```
3. Kunci API dikirim lewat chat pribadi, **bukan** grup, repo, atau slide.

Selesai dipakai: tutup jendela API. Untuk mengganti kunci, hapus `api_key.txt` lalu jalankan ulang API.

## Penguji (bukti model bekerja)
| Penguji | Cara menjalankan | Yang dibuktikan |
|---|---|---|
| Tes otomatis (23) | `jalankan_tes.bat` | Ambang resmi, semua kombinasi skor 5/6, kunci skoring 3 versi, arah pertanyaan, keamanan API, log |
| Halaman uji asisten | `jalankan_api.bat` + `jalankan_penguji_web.bat` → http://127.0.0.1:8014 | Alur orang tua gaya Figma DIHATI memakai `/kuesioner` dan `/screening` |
| Persona demo | `jalankan_penguji_demo.bat` → http://127.0.0.1:8014/?demo=1 | 4 persona fiktif, satu per kategori hasil, + 4 kasus yang harus ditolak |
| Naskah demo | [penguji/DEMO.md](penguji/DEMO.md) | Alur presentasi 5 menit dan jawaban untuk juri |

## Data dan validasi model
- Dataset Kaggle *fabdelja/asd-screening-data-toddler-child-adoles-adult* (6.075 baris): semua item 0/1, tanpa nilai kosong.
- Label asli memakai skor ≥ 7; dilabel ulang dengan aturan resmi ≥ 6 (578 baris berubah NO → YES).
- Dikeluarkan: 1.054 baris balita (label rusak) dan 568 duplikat → 4.453 baris (NO 2.360, YES 2.093).
- Model v1.1 di data uji: akurasi, sensitivitas, spesifisitas 100%; F1 validasi silang 5-lipat 0,9988.
  Label diturunkan dari skor, jadi akurasi tinggi memang wajar; nilai tambah model ada pada tingkat risiko.
- Latih ulang: unduh CSV dataset ke `data_raw/`, jalankan `python scripts/latih_model.py`, lalu salin
  `output/asd_xgb_model_v11.json` ke `model/` bila hasilnya disetujui. Dataset tidak disertakan di repo.

## Hak cipta dan validasi
AQ-10 milik Autism Research Centre, Cambridge. Teks asli tidak disalin; pertanyaan di `model/kuesioner.json`
adalah parafrase bahasa sederhana buatan tim dengan arah butir yang sama dan **belum divalidasi**.
Sebelum dipakai ke pengguna nyata, minta psikolog/dokter tumbuh kembang meninjaunya atau ganti dengan
terjemahan resmi.

## Belum termasuk
- Balita (1–3 tahun, Q-CHAT-10): butuh dataset dan kunci skoring resmi.
- Teks pertanyaan versi dewasa (16+, diisi sendiri): `/kuesioner` untuk umur 16+ mengembalikan 404,
  tetapi `/screening` tetap menerima A1–A10 atau jawaban versi dewasa.
- API hanya mendengar di komputer yang sama (127.0.0.1). Untuk server, jalankan di balik HTTPS.

## Catatan Windows
Bila layanan WMI Windows macet, `import numpy` bisa diam tanpa batas waktu. `screening_core.py` dan
`conftest.py` melewati kueri WMI itu (Python lalu membaca versi Windows dari registry).
