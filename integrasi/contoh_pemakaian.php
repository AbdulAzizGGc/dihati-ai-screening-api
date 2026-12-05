<?php
/**
 * Contoh pemakaian API AD-13 dari PHP (langkah 6 di README).
 * Jalankan (API harus sudah jalan): C:\xampp\php\php.exe integrasi\contoh_pemakaian.php
 */
require __DIR__ . '/screening_client.php';

// 1. Ambil pertanyaan sesuai umur anak
$k = asd_kuesioner(7);
if (!$k['ok']) { exit('Gagal: ' . $k['error'] . "\n"); }
foreach ($k['data']['pertanyaan'] as $q) {
    echo $q['no'] . '. ' . $q['tanya'] . "\n";
}

// 2. Kirim 10 jawaban orang tua (nilai dari $k['data']['pilihan'])
$jawaban = ['agak_tidak_setuju', 'agak_setuju', 'sangat_tidak_setuju', 'sangat_tidak_setuju', 'sangat_setuju',
            'sangat_tidak_setuju', 'agak_setuju', 'agak_tidak_setuju', 'sangat_tidak_setuju', 'sangat_setuju'];
$h = asd_screening([
    'persetujuan' => true, 'Age' => 7, 'Sex' => 'm', 'Jaundice' => 'no', 'Family_ASD' => 'no',
    'jawaban' => $jawaban, 'id_responden' => 'ANAK-0001',
]);

// 3. Tampilkan hasil
if ($h['ok']) {
    $d = $h['data'];
    echo "Skor {$d['skor_AQ10']}/10, risiko {$d['tingkat_risiko']}: {$d['hasil']}\n";
} else {
    echo 'Gagal: ' . $h['error'] . "\n";
}
