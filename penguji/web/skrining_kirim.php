<?php
/**
 * PENGUJI AD-13 - Endpoint server untuk halaman uji Asisten Skrining Awal AI.
 * Menerima jawaban dari index.php (JSON), meneruskannya ke API screening,
 * dan mengembalikan hasil. Kunci API tetap di server, tidak pernah dikirim ke browser.
 */
declare(strict_types=1);
session_start();
require __DIR__ . '/../../integrasi/screening_client.php';
header('Content-Type: application/json; charset=utf-8');

function balas(int $kode, array $isi): void
{
    http_response_code($kode);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balas(405, ['ok' => false, 'error' => 'Metode tidak diizinkan.']);
}
$in = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($in)) {
    balas(400, ['ok' => false, 'error' => 'Data tidak terbaca.']);
}
if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)($in['csrf'] ?? ''))) {
    balas(403, ['ok' => false, 'error' => 'Sesi kedaluwarsa. Muat ulang halaman lalu mulai lagi.']);
}

$umur = filter_var($in['umur'] ?? null, FILTER_VALIDATE_INT);
if ($umur === false || $umur < 4 || $umur > 15) {
    balas(422, ['ok' => false, 'error' => 'Asisten untuk orang tua melayani anak usia 4–15 tahun.']);
}
$jawaban = $in['jawaban'] ?? null;
if (!is_array($jawaban) || count($jawaban) !== 10) {
    balas(422, ['ok' => false, 'error' => 'Semua 10 pertanyaan wajib dijawab.']);
}

$res = asd_screening([
    'persetujuan'  => ($in['persetujuan'] ?? false) === true,
    'Age'          => $umur,
    'Sex'          => (string)($in['sex'] ?? ''),
    'Jaundice'     => (string)($in['jaundice'] ?? ''),
    'Family_ASD'   => (string)($in['family'] ?? ''),
    'jawaban'      => array_map('strval', array_values($jawaban)),
    'id_responden' => isset($in['kode']) && $in['kode'] !== '' ? substr((string)$in['kode'], 0, 64) : null,
]);

if (!$res['ok']) {
    balas(502, ['ok' => false, 'error' => $res['error']]);
}
balas(200, ['ok' => true, 'hasil' => $res['data']]);
