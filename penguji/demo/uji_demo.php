<?php
/**
 * Uji persona demo hackathon lewat API sungguhan (API harus jalan: jalankan_api.bat).
 * Jalankan: C:\xampp\php\php.exe penguji\demo\uji_demo.php
 * Juga menguji kasus batas: tanpa persetujuan, umur 2 tahun, dan kunci API salah.
 */
declare(strict_types=1);
require __DIR__ . '/../../integrasi/screening_client.php';

$data = json_decode(file_get_contents(__DIR__ . '/persona_demo.json'), true);
$gagal = 0;
printf("%-7s %-5s %-6s %-5s %-6s %-8s %s\n", 'Persona', 'Umur', 'Versi', 'Skor', 'Prob', 'Risiko', 'Hasil');
foreach ($data['persona'] as $p) {
    $r = asd_screening([
        'persetujuan' => true, 'Age' => $p['umur'], 'Sex' => $p['sex'], 'Jaundice' => $p['jaundice'],
        'Family_ASD' => $p['family'], 'jawaban' => $p['jawaban'], 'id_responden' => 'DEMO-' . $p['id'],
    ]);
    if (!$r['ok']) { echo "{$p['nama']}: ERROR {$r['error']}\n"; $gagal++; continue; }
    $d = $r['data'];
    $cocok = $d['aturan_AQ10'] === $p['harapan']['aturan'] && $d['tingkat_risiko'] === $p['harapan']['risiko'];
    if (!$cocok) $gagal++;
    printf("%-7s %-5d %-6s %-5s %-6s %-8s %s %s\n", $p['nama'], $p['umur'], $d['versi_kuesioner'],
        $d['skor_AQ10'] . '/10', number_format($d['probabilitas'] * 100, 1) . '%', $d['tingkat_risiko'],
        $p['harapan']['judul'], $cocok ? 'OK' : '<-- TIDAK SESUAI');
}

echo "\nKasus batas:\n";
$dasar = ['Age' => 7, 'Sex' => 'm', 'Jaundice' => 'no', 'Family_ASD' => 'no', 'jawaban' => $data['persona'][0]['jawaban']];
$kasus = [
    'Tanpa persetujuan'  => $dasar + ['persetujuan' => false],
    'Umur 2 tahun'       => array_merge($dasar, ['Age' => 2, 'persetujuan' => true]),
    'Jawaban 9 butir'    => array_merge($dasar, ['jawaban' => array_slice($dasar['jawaban'], 0, 9), 'persetujuan' => true]),
];
foreach ($kasus as $nama => $isi) {
    $r = asd_screening($isi);
    printf("%-18s %s\n", $nama, $r['ok'] ? '<-- DITERIMA (seharusnya ditolak)' : 'ditolak: ' . mb_strimwidth((string)$r['error'], 0, 70, '…'));
    if ($r['ok']) $gagal++;
}
putenv('ASD_API_KEY=kunci-salah');
$r = asd_screening($dasar + ['persetujuan' => true]);
printf("%-18s %s\n", 'Kunci API salah', $r['ok'] ? '<-- DITERIMA (seharusnya ditolak)' : 'ditolak: ' . $r['error']);
if ($r['ok']) $gagal++;

echo $gagal ? "\n$gagal pemeriksaan GAGAL\n" : "\nSemua pemeriksaan demo lulus.\n";
exit($gagal ? 1 : 0);
