<?php
/**
 * PENGUJI AD-13 - Halaman uji Asisten Skrining Awal AI (bagian orang tua), gaya Figma DIHATI.
 * Bukan bagian produk API: hanya membuktikan model bisa dipakai sebagai skrining AI.
 * Alur: petunjuk -> persetujuan -> data anak -> 10 item AQ-10 (versi anak/remaja) -> hasil.
 * Jalankan: jalankan_penguji_web.bat lalu buka http://127.0.0.1:8014
 *
 * Pertanyaan diambil dari API (GET /kuesioner), sama seperti yang nanti dilakukan sistem DIHATI.
 * Bila API tidak bisa dihubungi, asisten menampilkan nomor butir + tautan ke formulir resmi.
 */
declare(strict_types=1);
session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
require __DIR__ . '/../../integrasi/screening_client.php';
// Ambil pertanyaan dari API untuk tiap versi (umur contoh: 7 = anak, 13 = remaja).
$ambil = static function (int $umur): array {
    $r = asd_kuesioner($umur);
    return $r['ok'] ? array_map(fn($q) => ['tanya' => $q['tanya'], 'contoh' => $q['contoh']], $r['data']['pertanyaan']) : [];
};
$data = [
    'csrf' => $_SESSION['csrf'],
    'pertanyaan' => [
        'anak'   => $ambil(7),
        'remaja' => $ambil(13),
    ],
    'demo' => [],
];
// Mode demo (index.php?demo=1): persona fiktif dari ../demo/persona_demo.json, dijawab otomatis.
$fileDemo = __DIR__ . '/../demo/persona_demo.json';
if (isset($_GET['demo']) && is_readable($fileDemo)) {
    $data['demo'] = json_decode((string)file_get_contents($fileDemo), true)['persona'] ?? [];
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Skrining Awal AI · DIHATI</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  :root {
    --primary: #4f46e5; --primary-soft: #818cf8; --primary-tint: #e0e7ff;
    --purple-low: #f7ecfe; --purple-medium: #d9bafd;
    --bg: #f8fafc; --surface: #ffffff; --border: #e2e8f0;
    --text: #0f172a; --text-2: #64748b;
    --warn-bg: #fef9e7; --warn-text: #92400e;
    --good: #15803d; --good-bg: #ecfdf3; --good-line: #bbf7d0;
    --mid: #b45309; --mid-bg: #fffbeb; --mid-line: #fde68a;
    --radius: 16px;
  }
  * { box-sizing: border-box; }
  html, body { margin: 0; }
  body { font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--bg); color: var(--text); font-size: 15px; line-height: 1.5; }
  button { font: inherit; }
  a { color: var(--primary); }

  /* ---------- Layout ---------- */
  .app { display: grid; grid-template-columns: 266px 1fr; min-height: 100vh; }
  .sidebar { background: var(--surface); border-right: 1px solid var(--border); padding: 30px 19px; }
  .brand { display: flex; align-items: center; gap: 8px; font-weight: 700; font-size: 22px; letter-spacing: .3px; margin-bottom: 36px; }
  .brand-mark { width: 34px; height: 34px; border-radius: 10px; background: conic-gradient(from 200deg, #4f46e5, #ec4899, #f59e0b, #22c55e, #4f46e5); }
  .profile { display: flex; align-items: center; gap: 10px; background: var(--primary-tint); padding: 12px 14px; margin-bottom: 8px; }
  .avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--primary); color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 13px; flex: none; }
  .profile b { display: block; font-weight: 500; font-size: 13px; }
  .profile small { display: block; color: var(--primary); font-size: 10.5px; }
  .nav a { display: flex; align-items: center; gap: 12px; padding: 12px 14px; color: #334155; text-decoration: none; font-size: 14px; }
  .nav a svg { width: 18px; height: 18px; flex: none; }
  .nav a.active { background: var(--primary-soft); color: #fff; }
  .main { padding: 36px 24px 48px; display: flex; justify-content: center; align-items: flex-start; }
  .card { background: var(--surface); border: 1px solid var(--border); border-radius: 24px; width: 100%; max-width: 818px; padding: 36px; }

  /* ---------- Petunjuk ---------- */
  .intro h1 { font-size: 20px; margin: 0 0 4px; }
  .intro p.lead { color: var(--text-2); margin: 0 0 20px; font-size: 13.5px; }
  .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
  .step { border: 1px solid var(--border); border-radius: 12px; padding: 16px; }
  .step .no { color: var(--primary); font-weight: 700; font-size: 20px; }
  .step b { display: block; font-size: 13.5px; margin: 8px 0 4px; }
  .step span { color: var(--text-2); font-size: 12.5px; }
  .note { background: var(--warn-bg); color: var(--warn-text); font-weight: 600; font-size: 13px; padding: 14px 16px; border-radius: 10px; margin: 16px 0; }
  .btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; border: 0; border-radius: 10px; padding: 13px 24px; font-weight: 600; cursor: pointer; text-decoration: none; }
  .btn-primary { background: var(--primary); color: #fff; }
  .btn-primary:hover { background: #4338ca; }
  .btn-primary[disabled] { opacity: .45; cursor: not-allowed; }
  .btn-ghost { background: transparent; color: var(--text); padding: 8px 4px; }
  .btn-wide { width: 100%; max-width: 400px; }

  /* ---------- Asisten ---------- */
  .head { display: flex; align-items: center; gap: 12px; }
  .bot { width: 44px; height: 44px; border-radius: 10px; background: var(--purple-low); border: 1px solid var(--purple-medium); display: grid; place-items: center; color: #6d28d9; flex: none; }
  .head h2 { margin: 0; font-size: 18px; font-weight: 700; }
  .head .sub { color: var(--text-2); font-size: 13px; }
  .pill { margin-left: auto; background: var(--purple-low); color: var(--primary); font-weight: 600; padding: 2px 12px; border-radius: 999px; font-size: 15px; }
  .bar { height: 8px; background: #f1f5f9; border-radius: 999px; margin: 24px 0; overflow: hidden; }
  .bar i { display: block; height: 100%; background: var(--primary); border-radius: 999px; transition: width .3s ease; }
  .qbox { background: var(--purple-low); border: 1px solid var(--purple-medium); border-radius: var(--radius); padding: 22px 22px 20px; margin-bottom: 26px; }
  .qbox .tag { display: inline-block; font-size: 11.5px; font-weight: 600; color: var(--primary); background: #fff; border-radius: 999px; padding: 2px 10px; margin-bottom: 10px; }
  .qbox h3 { margin: 0 0 12px; font-size: 21px; line-height: 1.45; font-weight: 700; }
  .hint { display: flex; gap: 8px; color: var(--text-2); font-size: 13px; }
  .hint svg { flex: none; margin-top: 2px; color: var(--primary); }
  .opts { display: grid; gap: 13px; }
  .opt { display: flex; align-items: center; justify-content: space-between; gap: 12px; width: 100%; text-align: left; background: #fff; border: 1px solid var(--border); border-radius: var(--radius); padding: 18px 18px; font-size: 16px; color: var(--text); cursor: pointer; transition: border-color .15s, background .15s; }
  .opt:hover, .opt:focus-visible { border-color: var(--primary-soft); background: #fbfaff; outline: none; }
  .opt.selected { border-color: var(--primary); background: #f5f3ff; }
  .chev { width: 28px; height: 28px; border-radius: 50%; border: 1px solid var(--border); display: grid; place-items: center; flex: none; color: var(--text); }
  .opt.selected .chev { background: var(--primary); border-color: var(--primary); color: #fff; }
  .row-input { display: flex; gap: 12px; flex-wrap: wrap; }
  .row-input input { flex: 1; min-width: 160px; border: 1px solid var(--border); border-radius: var(--radius); padding: 16px 18px; font: inherit; font-size: 16px; }
  .row-input input:focus { outline: 2px solid var(--primary-soft); border-color: var(--primary); }
  .nav-row { display: flex; justify-content: space-between; align-items: center; margin-top: 22px; color: var(--text-2); font-size: 12.5px; }
  .err { color: #b91c1c; font-size: 13.5px; margin-top: 10px; }
  .info-box { border: 1px solid var(--border); border-radius: var(--radius); padding: 22px; }
  .info-box h3 { margin: 0 0 8px; }
  .info-box p { margin: 0 0 16px; color: var(--text-2); }

  /* ---------- Loading ---------- */
  .loading { text-align: center; padding: 40px 0; }
  .spinner { width: 44px; height: 44px; border-radius: 50%; border: 4px solid var(--purple-low); border-top-color: var(--primary); animation: spin 1s linear infinite; margin: 0 auto 16px; }
  @keyframes spin { to { transform: rotate(360deg); } }

  /* ---------- Hasil ---------- */
  .res-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 22px; flex-wrap: wrap; }
  .badge { background: var(--purple-low); color: var(--primary); font-size: 11.5px; padding: 5px 12px; border-radius: 999px; }
  .res-box { border-radius: var(--radius); padding: 28px 22px; border: 1px solid var(--purple-medium); background: var(--purple-low); }
  .res-box.mid { background: var(--mid-bg); border-color: var(--mid-line); }
  .res-box.good { background: var(--good-bg); border-color: var(--good-line); }
  .res-box .for { color: var(--primary); font-weight: 600; font-size: 13.5px; text-transform: uppercase; letter-spacing: .2px; }
  .res-box h2 { font-size: 28px; margin: 6px 0 12px; line-height: 1.3; }
  .res-box p { margin: 0; font-size: 13.5px; color: #334155; }
  .facts { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin: 20px 0; }
  .fact { border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; }
  .fact span { display: block; color: var(--text-2); font-size: 12px; }
  .fact b { font-size: 17px; }
  .actions { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
  .demo { border: 1px dashed var(--primary-soft); background: #fbfaff; border-radius: var(--radius); padding: 16px; margin-top: 20px; }
  .demo h4 { margin: 0 0 4px; font-size: 14px; color: var(--primary); }
  .demo p { margin: 0 0 12px; font-size: 12.5px; color: var(--text-2); }
  .personas { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
  .persona { text-align: left; border: 1px solid var(--border); background: #fff; border-radius: 10px; padding: 12px; cursor: pointer; font: inherit; }
  .persona:hover, .persona:focus-visible { border-color: var(--primary); outline: none; }
  .persona b { display: block; font-size: 14px; }
  .persona small { display: block; color: var(--text-2); font-size: 11.5px; margin: 2px 0 6px; }
  .persona span { font-size: 11.5px; color: var(--primary); font-weight: 600; }
  .demo-badge { position: fixed; right: 16px; bottom: 16px; background: var(--primary); color: #fff; font-size: 12px; font-weight: 600; padding: 6px 12px; border-radius: 999px; z-index: 9; }
  .rincian { margin-top: 18px; border: 1px solid var(--border); border-radius: var(--radius); padding: 4px 16px; background: #fff; }
  .rincian summary { cursor: pointer; font-weight: 600; padding: 10px 0; }
  .rincian ol { margin: 0 0 12px; padding-left: 20px; font-size: 13px; }
  .rincian li { padding: 6px 0; border-top: 1px solid var(--border); }
  .rincian li small { display: block; color: var(--text-2); }
  .rincian .poin { float: right; font-weight: 700; margin-left: 10px; }
  .rincian .poin.y { color: #b45309; } .rincian .poin.n { color: var(--text-2); }
  .disclaimer { color: var(--text-2); font-size: 12.5px; margin-top: 18px; }

  @media (max-width: 900px) {
    .app { grid-template-columns: 1fr; }
    .sidebar { display: none; }
    .main { padding: 16px; }
    .card { padding: 22px 18px; border-radius: 18px; }
    .steps, .facts { grid-template-columns: 1fr 1fr; }
    .qbox h3 { font-size: 18px; }
    .res-box h2 { font-size: 22px; }
  }
  @media (max-width: 900px) { .personas { grid-template-columns: 1fr 1fr; } }
  @media (max-width: 520px) { .personas { grid-template-columns: 1fr; } .steps, .facts { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<div class="app">
  <aside class="sidebar" aria-label="Navigasi">
    <div class="brand"><span class="brand-mark" aria-hidden="true"></span>DIHATI</div>
    <div class="profile"><span class="avatar">OT</span><span><b>Orang Tua</b><small>Akun keluarga</small></span></div>
    <nav class="nav">
      <a href="#"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>Dashboard</a>
      <a href="#"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l6-3.5z"/></svg>Video Edukasi</a>
      <a href="index.php" class="active" aria-current="page"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/></svg>Skrining Awal (AI)</a>
      <a href="#"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6"/><circle cx="17" cy="17" r="3.5"/><path d="m20 20 2 2"/></svg>Konsultasi Lanjutan</a>
      <a href="#"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 12a9 9 0 1 1-4-7.5L21 3l-1 4.5A9 9 0 0 1 21 12z"/><circle cx="8" cy="12" r=".8" fill="currentColor"/><circle cx="12" cy="12" r=".8" fill="currentColor"/><circle cx="16" cy="12" r=".8" fill="currentColor"/></svg>Chat</a>
      <a href="#"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 5h11v14H4z"/><path d="M15 9h5v8a2 2 0 0 1-2 2h-3"/><path d="M7 9h5M7 12h5M7 15h3"/></svg>Artikel</a>
      <a href="#"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>Pengaturan</a>
    </nav>
  </aside>

  <main class="main">
    <section class="card" id="layar" aria-live="polite"></section>
  </main>
</div>

<script>
const DATA = <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

const FORMULIR = {
  anak:   { label: 'Anak (4–11 tahun)',  url: 'https://bhh.psychiatry.ufl.edu/wordpress/files/2024/03/AQ10-Child.pdf' },
  remaja: { label: 'Remaja (12–15 tahun)', url: 'https://bhh.psychiatry.ufl.edu/wordpress/files/2024/03/AQ10-Adolescent.pdf' },
};
const PILIHAN_AQ = [
  ['sangat_setuju', 'Sangat setuju'],
  ['agak_setuju', 'Agak setuju'],
  ['agak_tidak_setuju', 'Agak tidak setuju'],
  ['sangat_tidak_setuju', 'Sangat tidak setuju'],
];
const HINT_AQ = 'Pikirkan perilaku anak dalam keseharian, bukan satu kejadian. Tidak ada jawaban benar atau salah.';

// Urutan langkah. Item AQ-10 ditambahkan setelah usia diketahui.
const LANGKAH_DATA = [
  { id: 'persetujuan', tag: 'Persetujuan',
    tanya: 'Sebelum mulai, apakah Anda setuju mengisi skrining ini dan hasilnya disimpan tanpa nama?',
    hint: 'Skrining membantu memahami perkembangan anak. Hasilnya bukan diagnosis medis.',
    opsi: [['ya', 'Ya, saya setuju'], ['tidak', 'Tidak sekarang']] },
  { id: 'umur', tag: 'Data anak', jenis: 'angka',
    tanya: 'Berapa usia anak Anda saat ini?',
    hint: 'Tulis dalam tahun penuh. Asisten ini untuk anak usia 4–15 tahun.' },
  { id: 'sex', tag: 'Data anak',
    tanya: 'Apa jenis kelamin anak?',
    hint: 'Dipakai sebagai data pendukung analisis.',
    opsi: [['m', 'Laki-laki'], ['f', 'Perempuan']] },
  { id: 'jaundice', tag: 'Riwayat kelahiran',
    tanya: 'Apakah anak pernah mengalami kuning (jaundice) saat baru lahir?',
    hint: 'Bayi kuning pada hari-hari pertama setelah lahir.',
    opsi: [['yes', 'Ya, pernah'], ['no', 'Tidak']] },
  { id: 'family', tag: 'Riwayat keluarga',
    tanya: 'Apakah ada anggota keluarga yang terdiagnosis autisme (ASD)?',
    hint: 'Misalnya saudara kandung atau orang tua.',
    opsi: [['yes', 'Ya, ada'], ['no', 'Tidak ada']] },
];

const state = { idx: -1, jawab: {}, versi: null };
const layar = document.getElementById('layar');

const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const ICON_BOT = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="8" width="16" height="11" rx="3"/><path d="M12 4v4M9 13h.01M15 13h.01M9.5 16h5M2 12v3M22 12v3"/><circle cx="12" cy="3.5" r="1"/></svg>';
const ICON_INFO = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>';
const ICON_CHEV = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m9 6 6 6-6 6"/></svg>';

function versiUmur(u) { return u >= 4 && u <= 11 ? 'anak' : (u >= 12 && u <= 15 ? 'remaja' : null); }

function semuaLangkah() {
  const items = [];
  if (state.versi) {
    const teks = DATA.pertanyaan[state.versi] || [];
    for (let i = 1; i <= 10; i++) {
      const b = teks[i - 1] || {};
      const t = (b.tanya || '').trim();
      const c = (b.contoh || '').trim();
      const f = FORMULIR[state.versi];
      items.push({
        id: 'q' + i, tag: `Perilaku anak · Versi ${f.label}`, item: i, opsi: PILIHAN_AQ,
        tanya: t || `Pertanyaan nomor ${i} pada formulir AQ-10`,
        hint: t ? (c ? `${esc(c)}<br>` : '') + HINT_AQ
               : `Baca pertanyaan nomor ${i} di <a href="${f.url}" target="_blank" rel="noopener">formulir AQ-10 resmi versi ${esc(f.label)}</a>, lalu pilih jawaban yang paling sesuai. ${HINT_AQ}`,
        hintHtml: true,
      });
    }
  }
  return LANGKAH_DATA.concat(items);
}
const TOTAL = LANGKAH_DATA.length + 10;

function render() {
  if (state.idx < 0) return renderPetunjuk();
  const L = semuaLangkah()[state.idx];
  const no = state.idx + 1, persen = Math.round((state.idx / TOTAL) * 100);
  const nilai = state.jawab[L.id];
  let isi;
  if (L.jenis === 'angka') {
    isi = `<div class="row-input">
        <input id="inp" type="number" inputmode="numeric" min="1" max="99" placeholder="Contoh: 6" value="${nilai ?? ''}" aria-label="Usia anak dalam tahun">
        <button class="btn btn-primary" id="lanjut">Lanjut ${ICON_CHEV}</button>
      </div><div class="err" id="err" role="alert"></div>`;
  } else {
    isi = '<div class="opts" role="group" aria-label="Pilihan jawaban">' + L.opsi.map(([v, t]) =>
      `<button class="opt${nilai === v ? ' selected' : ''}" data-v="${v}"><span>${esc(t)}</span><span class="chev">${ICON_CHEV}</span></button>`).join('') + '</div>';
  }
  layar.innerHTML = `
    <div class="head">
      <div class="bot">${ICON_BOT}</div>
      <div><h2>Asisten Skrining Awal AI</h2><div class="sub">Pertanyaan ${no} dari ${TOTAL}</div></div>
      <span class="pill">${persen}%</span>
    </div>
    <div class="bar" role="progressbar" aria-valuenow="${persen}" aria-valuemin="0" aria-valuemax="100"><i style="width:${Math.max(persen, 3)}%"></i></div>
    <div class="qbox">
      <span class="tag">${esc(L.tag)}</span>
      <h3 tabindex="-1" style="outline:none">${esc(L.tanya)}</h3>
      <div class="hint">${ICON_INFO}<span>${L.hintHtml ? L.hint : esc(L.hint)}</span></div>
    </div>
    ${isi}
    <div class="nav-row">
      <button class="btn btn-ghost" id="kembali">‹ Sebelumnya</button>
      <span>Jawaban tersimpan di halaman ini • Skrining bukan diagnosis medis.</span>
    </div>`;

  document.getElementById('kembali').onclick = () => { state.idx--; render(); };
  if (L.jenis === 'angka') {
    const inp = document.getElementById('inp');
    inp.focus();
    const kirim = () => {
      const u = parseInt(inp.value, 10);
      if (!Number.isInteger(u) || u < 1 || u > 99) { document.getElementById('err').textContent = 'Masukkan usia dalam tahun.'; return; }
      state.jawab.umur = u;
      if (u < 4) return renderInfo('Belum tersedia untuk usia di bawah 4 tahun',
        'Skrining untuk balita memakai kuesioner yang berbeda (Q-CHAT-10) dan belum tersedia di DIHATI. Bila Anda khawatir dengan perkembangan anak, silakan konsultasikan dengan tenaga ahli.');
      if (u > 15) return renderInfo('Untuk usia 16 tahun ke atas',
        'Kuesioner AQ-10 untuk usia 16 tahun ke atas diisi sendiri oleh yang bersangkutan, bukan oleh orang tua. Versi ini belum tersedia di asisten orang tua.');
      const v = versiUmur(u);
      if (v !== state.versi) { state.versi = v; for (let i = 1; i <= 10; i++) delete state.jawab['q' + i]; }
      maju();
    };
    document.getElementById('lanjut').onclick = kirim;
    inp.onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); kirim(); } };
  } else {
    layar.querySelectorAll('.opt').forEach(b => b.onclick = () => {
      state.jawab[L.id] = b.dataset.v;
      if (L.id === 'persetujuan' && b.dataset.v === 'tidak') return renderInfo('Tidak apa-apa',
        'Anda bisa memulai skrining kapan saja. Tanpa persetujuan, jawaban tidak dikirim atau disimpan.');
      b.classList.add('selected');
      setTimeout(maju, 160);
    });
    // Fokus ke judul pertanyaan (bukan ke tombol jawaban) agar Enter tidak memilih jawaban tanpa sengaja.
    layar.querySelector('.qbox h3').focus({ preventScroll: true });
  }
}

function maju() {
  state.idx++;
  if (state.idx >= TOTAL) return kirimJawaban();
  render();
}

function renderPetunjuk() {
  layar.innerHTML = `
    <div class="intro">
      <h1>Sebelum memulai skrining</h1>
      <p class="lead">Skrining membantu orang tua memahami perkembangan anak. Hasil bukan diagnosis medis.</p>
      <div class="steps">
        <div class="step"><div class="no">01</div><b>Siapkan waktu tenang</b><span>Pilih waktu ketika anak nyaman dan orang tua dapat fokus. Butuh sekitar 5 menit.</span></div>
        <div class="step"><div class="no">02</div><b>Jawab berdasarkan pengamatan</b><span>Pikirkan perilaku anak dalam keseharian, bukan satu kejadian.</span></div>
        <div class="step"><div class="no">03</div><b>Lihat ringkasan dan saran</b><span>Diskusikan hal yang mengkhawatirkan bersama tenaga ahli.</span></div>
      </div>
      <div class="note">Skrining tidak menggantikan pemeriksaan atau diagnosis dari tenaga kesehatan.</div>
      <p class="lead">Untuk anak usia 4–15 tahun, memakai kuesioner AQ-10 (Autism Research Centre, Cambridge) versi anak atau remaja yang diisi orang tua: 4 pertanyaan data anak dan 10 pertanyaan perilaku.</p>
      <button class="btn btn-primary btn-wide" id="mulai">Mulai skrining</button>
      ${panelDemo()}
    </div>`;
  document.getElementById('mulai').onclick = () => { state.idx = 0; render(); };
  layar.querySelectorAll('.persona').forEach(b => b.onclick = () => putarDemo(DATA.demo[+b.dataset.i]));
}

// ---------- Mode demo (index.php?demo=1) ----------
const LABEL_SEX = { m: 'Laki-laki', f: 'Perempuan' };
function panelDemo() {
  if (!DATA.demo.length) return '';
  return `<div class="demo"><h4>Mode demo · persona fiktif</h4>
    <p>Pilih persona, asisten akan menjawab setiap pertanyaan secara otomatis lalu mengirimnya ke AI.</p>
    <div class="personas">${DATA.demo.map((p, i) => `<button class="persona" data-i="${i}">
      <b>${esc(p.nama)}, ${p.umur} th</b><small>${esc(LABEL_SEX[p.sex] || '')} · ${esc(p.cerita)}</small>
      <span>Harapan: ${esc(p.harapan.judul)}</span></button>`).join('')}</div></div>`;
}
const jeda = ms => new Promise(r => setTimeout(r, ms));
let demoJalan = false;
async function putarDemo(p) {
  if (demoJalan) return;
  demoJalan = true;
  state.jawab = {}; state.versi = versiUmur(p.umur); state.kode = 'DEMO-' + p.id;
  const isi = { persetujuan: 'ya', umur: p.umur, sex: p.sex, jaundice: p.jaundice, family: p.family };
  p.jawaban.forEach((j, i) => { isi['q' + (i + 1)] = j; });
  const langkah = semuaLangkah();
  for (state.idx = 0; state.idx < TOTAL; state.idx++) {
    render();                                   // tampilkan pertanyaan kosong
    await jeda(state.idx < LANGKAH_DATA.length ? 450 : 650);
    state.jawab[langkah[state.idx].id] = isi[langkah[state.idx].id];
    render();                                   // tampilkan jawaban terpilih
    await jeda(350);
  }
  demoJalan = false;
  kirimJawaban();
}

function renderInfo(judul, teks) {
  layar.innerHTML = `
    <div class="head"><div class="bot">${ICON_BOT}</div><div><h2>Asisten Skrining Awal AI</h2><div class="sub">Informasi</div></div></div>
    <div class="info-box" style="margin-top:24px"><h3>${esc(judul)}</h3><p>${esc(teks)}</p>
      <div class="actions"><button class="btn btn-primary" id="ulang">Kembali</button></div></div>`;
  document.getElementById('ulang').onclick = () => { render(); };
}

async function kirimJawaban() {
  layar.innerHTML = `<div class="loading"><div class="spinner"></div><b>Menganalisis jawaban…</b><p class="lead" style="color:var(--text-2)">Asisten sedang menghitung skor dan tingkat risiko.</p></div>`;
  const j = state.jawab;
  try {
    const r = await fetch('skrining_kirim.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        csrf: DATA.csrf, persetujuan: j.persetujuan === 'ya', umur: j.umur, sex: j.sex,
        jaundice: j.jaundice, family: j.family,
        jawaban: Array.from({ length: 10 }, (_, i) => j['q' + (i + 1)]),
        kode: state.kode || '',
      }),
    });
    const d = await r.json();
    if (!d.ok) throw new Error(d.error || 'Terjadi kesalahan.');
    renderHasil(d.hasil);
  } catch (e) {
    layar.innerHTML = `<div class="info-box"><h3>Hasil belum bisa dihitung</h3><p>${esc(e.message)}</p>
      <div class="actions"><button class="btn btn-primary" id="coba">Coba lagi</button><button class="btn btn-ghost" id="kmb">‹ Kembali ke pertanyaan</button></div></div>`;
    document.getElementById('coba').onclick = kirimJawaban;
    document.getElementById('kmb').onclick = () => { state.idx = TOTAL - 1; render(); };
  }
}

function renderHasil(h) {
  const ya = h.aturan_AQ10 === 'YES';
  let judul, teks, kelas = '';
  if (ya && h.tingkat_risiko === 'tinggi') {
    judul = 'Perlu Evaluasi Lanjutan (Indikasi Tinggi)';
    teks = `Skor AQ-10 anak ${h.skor_AQ10}/10, di atas ambang rujukan (6). Beberapa jawaban menunjukkan ciri yang perlu dievaluasi lebih lanjut. Sangat disarankan menjadwalkan konsultasi dengan dokter tumbuh kembang atau psikolog anak.`;
  } else if (ya) {
    judul = 'Perlu Evaluasi Lanjutan (Indikasi Sedang)';
    teks = `Skor AQ-10 anak ${h.skor_AQ10}/10, mencapai ambang rujukan (6). Disarankan berkonsultasi dengan dokter tumbuh kembang atau psikolog anak untuk pemeriksaan lebih lanjut.`;
  } else if (h.tingkat_risiko === 'sedang') {
    kelas = 'mid'; judul = 'Perlu Dipantau';
    teks = `Skor AQ-10 anak ${h.skor_AQ10}/10, di bawah ambang rujukan (6), tetapi mendekati batas. Pantau perkembangan anak dan ulangi skrining di lain waktu; konsultasikan bila Anda khawatir.`;
  } else {
    kelas = 'good'; judul = 'Tidak Terindikasi';
    teks = `Skor AQ-10 anak ${h.skor_AQ10}/10, di bawah ambang rujukan (6). Tetap pantau perkembangan anak; bila ada kekhawatiran, konsultasikan dengan tenaga ahli.`;
  }
  const versi = { anak: 'Anak (4–11)', remaja: 'Remaja (12–15)', dewasa: 'Dewasa' }[h.versi_kuesioner] || h.versi_kuesioner;
  // Hindari kesan "pasti": nilai ekstrem ditampilkan sebagai batas.
  const prob = h.probabilitas > 0.99 ? '> 99' : h.probabilitas < 0.01 ? '< 1'
             : (h.probabilitas * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 });
  const teksButir = DATA.pertanyaan[h.versi_kuesioner] || [];
  const labelJawab = Object.fromEntries(PILIHAN_AQ);
  const rincian = Array.from({ length: 10 }, (_, i) => {
    const poin = h.item ? h.item['A' + (i + 1)] : null;
    const t = (teksButir[i] && teksButir[i].tanya) || `Pertanyaan nomor ${i + 1}`;
    const j = state.jawab['q' + (i + 1)];
    return `<li><span class="poin ${poin ? 'y' : 'n'}">${poin ? '+1' : '0'}</span>${esc(t)}<small>Jawaban: ${esc(labelJawab[j] || '-')}</small></li>`;
  }).join('');
  const risiko = h.tingkat_risiko.charAt(0).toUpperCase() + h.tingkat_risiko.slice(1);
  layar.innerHTML = `
    <div class="res-top">
      <span class="badge">● Analisis Selesai • DIHATI AI ${esc(h.versi_model)}</span>
      <button class="btn btn-ghost" id="ulangi">↻ Ulangi Skrining</button>
    </div>
    <div class="res-box ${kelas}">
      <div class="for">Hasil skrining awal untuk anak Anda</div>
      <h2>${esc(judul)}</h2>
      <p>${esc(teks)}</p>
    </div>
    <div class="facts">
      <div class="fact"><span>Skor AQ-10</span><b>${h.skor_AQ10} / 10</b></div>
      <div class="fact"><span>Tingkat risiko</span><b>${esc(risiko)}</b></div>
      <div class="fact"><span>Probabilitas model</span><b>${prob}%</b></div>
      <div class="fact"><span>Versi kuesioner</span><b>${esc(versi)}</b></div>
    </div>
    <div class="actions">
      <a class="btn btn-primary" href="#konsultasi"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 12a9 9 0 1 1-4-7.5L21 3l-1 4.5A9 9 0 0 1 21 12z"/></svg>Lanjut Konsultasi Dokter Ahli</a>
    </div>
    <details class="rincian"><summary>Lihat rincian jawaban (${h.skor_AQ10} dari 10 butir menunjukkan ciri)</summary>
      <ol>${rincian}</ol></details>
    <p class="disclaimer">${esc(h.catatan)}</p>`;
  document.getElementById('ulangi').onclick = () => { state.idx = -1; state.jawab = {}; state.versi = null; state.kode = ''; render(); };
  layar.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

if (DATA.demo.length) document.body.insertAdjacentHTML('beforeend', '<div class="demo-badge">MODE DEMO</div>');
render();
</script>
</body>
</html>
