# Naskah Demo Final Hackathon — DIHATI Asisten Skrining Awal AI

Durasi target: **5 menit** demo + tanya jawab. Semua persona fiktif.

## Persiapan (H-1 dan 15 menit sebelum tampil)
1. Klik 2x `jalankan_api.bat` → tunggu `Uvicorn running on http://127.0.0.1:8013`.
2. Klik 2x `jalankan_penguji_web.bat`.
3. Klik 2x `jalankan_penguji_demo.bat` → harus muncul **"Semua pemeriksaan demo lulus."**, lalu browser
   membuka http://127.0.0.1:8014/?demo=1 (ada label **MODE DEMO** di pojok kanan bawah).
4. Buka juga tab kedua: http://127.0.0.1:8013/docs (dokumentasi API, untuk pertanyaan teknis juri).
5. Zoom browser 110–125% agar terbaca di proyektor. Matikan notifikasi laptop.

## Persona demo
| Persona | Umur | Cerita singkat | Hasil yang muncul | Skor | Probabilitas |
|---|---|---|---|---|---|
| Alya | 6 (P) | Ceria, mudah berteman | Tidak Terindikasi (hijau) | 2/10 | < 1% |
| Bima | 7 (L) | Pemalu, kadang bingung mengobrol | Perlu Dipantau (kuning) | 5/10 | 32,5% |
| Dimas | 13 (L) | Sulit ikut obrolan kelompok | Indikasi Sedang | 6/10 | 64,9% |
| Arka | 7 (L) | Sulit berpindah kegiatan, jarang bermain bersama | Indikasi Tinggi | 8/10 | > 99% |

Bima vs Dimas menunjukkan nilai AI di batas ambang: skor 5 dan 6 hanya beda satu butir, dan
probabilitas model memberi tingkat kepastian yang berbeda.

## Alur 5 menit
**0:00 – 0:40 · Masalah.** Orang tua sering ragu kapan perlu memeriksakan anak; antrean dokter tumbuh
kembang panjang. DIHATI memberi skrining awal 5 menit di rumah, lalu mengarahkan ke tenaga ahli.

**0:40 – 1:40 · Isi manual 2–3 pertanyaan.** Klik *Mulai skrining* → setuju → umur 7 → tunjukkan:
- satu pertanyaan per layar, bahasa sederhana + contoh sehari-hari;
- progress bar dan tombol *Sebelumnya*;
- persetujuan wajib dan peringatan "bukan diagnosis".
Lalu klik *‹ Sebelumnya* sampai kembali, atau muat ulang halaman.

**1:40 – 3:00 · Mode demo.** Pilih **Arka** → asisten menjawab otomatis ±15 detik → hasil
*Indikasi Tinggi*. Buka **Lihat rincian jawaban**: tiap butir +1/0, jadi hasil bisa dijelaskan
(bukan kotak hitam). Tekan *Lanjut Konsultasi Dokter Ahli* sebagai jembatan ke fitur konsultasi.

**3:00 – 4:00 · Kontras.** *Ulangi Skrining* → **Alya** (hijau) → lalu **Bima** (Perlu Dipantau).
Sampaikan: hasil tidak hanya YA/TIDAK; ada zona pantau untuk kasus di dekat ambang.

**4:00 – 5:00 · Di balik layar.**
- Kuesioner AQ-10 (Autism Research Centre, Cambridge; dipakai NICE) versi anak & remaja.
- Data Kaggle 6.075 baris → divalidasi, balita berlabel rusak & 568 duplikat dibuang, dilabel ulang
  dengan ambang resmi ≥ 6 → 4.453 baris.
- XGBoost *monotone* (jawaban lebih berisiko tidak pernah menurunkan probabilitas); akurasi uji 100%,
  F1 validasi silang 0,9988.
- **Metode hibrida**: keputusan rujuk tetap aturan klinis resmi; AI menambah tingkat risiko.
- Keamanan: kunci API di server, CSRF, persetujuan wajib, log tanpa nama, 22 tes otomatis.

## Jawaban untuk pertanyaan juri
- **"Akurasi 100%, overfitting?"** Label dataset memang diturunkan dari skor AQ-10, jadi pola
  ini memang bisa dipelajari sempurna. Karena itu kami tidak menjual akurasi; nilai tambah AI ada
  pada tingkat risiko di sekitar ambang, dan keputusan rujuk tetap memakai aturan resmi.
- **"Kenapa tidak langsung pakai skor saja?"** Skor memberi YA/TIDAK. Model memberi gradasi
  (Perlu Dipantau, Indikasi Sedang/Tinggi) yang membantu orang tua memprioritaskan tindak lanjut.
- **"Bisa salah diagnosis?"** Ini skrining, bukan diagnosis. Setiap hasil berujung saran ke tenaga ahli.
- **"Balita?"** Butuh kuesioner Q-CHAT-10 dan data berlabel valid; data balita di Kaggle berlabel
  rusak, jadi sengaja tidak dipakai. Ini rencana pengembangan berikutnya.
- **"Privasi?"** Tidak ada nama yang dikirim ke AI; log hanya kode, umur, skor, dan hasil.
- **"Pertanyaannya dari mana?"** Parafrase bahasa sederhana dari AQ-10 dengan arah butir yang sama
  (dicek otomatis oleh tes). Sebelum rilis akan ditinjau psikolog / diganti terjemahan resmi.

## Rencana cadangan
- **API mati** → asisten menampilkan "Hasil belum bisa dihitung" + *Coba lagi*. Jalankan ulang
  `jalankan_api.bat`, lalu klik *Coba lagi* (jawaban tidak hilang).
- **Port 8014 dipakai program lain** → tutup program itu, atau ubah port di `jalankan_penguji_web.bat`.
- **Tanpa internet** → semua berjalan lokal; hanya font Plus Jakarta Sans yang jatuh ke font sistem.
- Simpan rekaman layar mode demo (±1 menit) sebagai cadangan terakhir.

## Setelah demo
Hasil demo tercatat di `data/screening_log.db` dengan kode `DEMO-<persona>`. Untuk membersihkan:
tutup jendela API, hapus folder `data/`, jalankan ulang API.
