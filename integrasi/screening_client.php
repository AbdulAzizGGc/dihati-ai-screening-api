<?php
/**
 * AD-13 - Klien PHP untuk layanan API screening ASD.
 * Salin file ini ke sistem DIHATI bila sudah disetujui, lalu panggil:
 *   asd_kuesioner($umur)       -> pertanyaan + pilihan jawaban untuk ditampilkan
 *   asd_screening($responden)  -> skor, tingkat risiko, hasil
 *
 * Alamat API dibaca dari variabel lingkungan ASD_API_URL (bawaan http://127.0.0.1:8013).
 * Kunci akses dibaca dari variabel lingkungan ASD_API_KEY, atau dari ../api_key.txt
 * (dibuat otomatis oleh API saat pertama dijalankan).
 *
 * Coba dari terminal (API harus sudah jalan):
 *   C:\xampp\php\php.exe integrasi\screening_client.php
 */

// Alamat API. Atur lewat variabel lingkungan ASD_API_URL bila API berjalan di laptop/server lain,
// misalnya http://192.168.1.10:8013. Bawaan: API di komputer yang sama.
define('ASD_API_URL', rtrim(getenv('ASD_API_URL') ?: 'http://127.0.0.1:8013', '/'));

function asd_api_key(): string
{
    $env = getenv('ASD_API_KEY');
    if ($env) {
        return trim($env);
    }
    $file = __DIR__ . '/../api_key.txt';
    return is_readable($file) ? trim(file_get_contents($file)) : '';
}

/**
 * Kirim 1 responden ke API.
 * @return array ['ok' => bool, 'data' => array|null, 'error' => string|null]
 */
function asd_screening(array $responden, int $timeout = 10): array
{
    return asd_request('POST', '/screening', $responden, $timeout);
}

/**
 * Ambil pertanyaan + pilihan jawaban sesuai umur (versi anak 4-11 / remaja 12-15).
 * @return array ['ok' => bool, 'data' => array|null, 'error' => string|null]
 */
function asd_kuesioner(int $umur, int $timeout = 5): array
{
    return asd_request('GET', '/kuesioner?umur=' . $umur, null, $timeout);
}

function asd_request(string $metode, string $alamat, ?array $isi, int $timeout): array
{
    $ch = curl_init(ASD_API_URL . $alamat);
    $opsi = [
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'X-API-Key: ' . asd_api_key()],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
    ];
    if ($metode === 'POST') {
        $opsi[CURLOPT_POST] = true;
        $opsi[CURLOPT_POSTFIELDS] = json_encode($isi);
    }
    curl_setopt_array($ch, $opsi);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'data' => null, 'error' => "Layanan AI tidak bisa dihubungi: $err"];
    }
    $json = json_decode($body, true);
    if ($code !== 200) {
        $detail = $json['detail'] ?? 'Input tidak valid';
        if (is_array($detail)) {               // error validasi bawaan FastAPI
            $detail = implode('; ', array_map(fn($d) => implode('.', $d['loc']) . ': ' . $d['msg'], $detail));
        }
        return ['ok' => false, 'data' => null, 'error' => $detail];
    }
    return ['ok' => true, 'data' => $json, 'error' => null];
}

// ---------------- contoh pemakaian dari terminal ----------------
if (PHP_SAPI === 'cli' && realpath($argv[0]) === __FILE__) {
    $contoh = [
        [   // Nilai A1..A10 sudah 0/1
            'id_responden' => 'R-001', 'persetujuan' => true,
            'A1' => 1, 'A2' => 1, 'A3' => 0, 'A4' => 1, 'A5' => 1,
            'A6' => 1, 'A7' => 0, 'A8' => 1, 'A9' => 1, 'A10' => 1,
            'Age' => 25, 'Sex' => 'm', 'Jaundice' => 'no', 'Family_ASD' => 'yes',
        ],
        [   // Jawaban kuesioner mentah, versi anak (umur 9)
            'id_responden' => 'R-002', 'persetujuan' => true,
            'jawaban' => ['agak_setuju', 'sangat_tidak_setuju', 'agak_setuju', 'agak_setuju',
                          'sangat_setuju', 'agak_tidak_setuju', 'sangat_setuju', 'agak_setuju',
                          'agak_setuju', 'sangat_setuju'],
            'Age' => 9, 'Sex' => 'f', 'Jaundice' => 'no', 'Family_ASD' => 'no',
        ],
        [   // Ditolak: umur di luar cakupan
            'id_responden' => 'R-003', 'persetujuan' => true,
            'A1' => 1, 'A2' => 1, 'A3' => 1, 'A4' => 1, 'A5' => 1,
            'A6' => 1, 'A7' => 1, 'A8' => 1, 'A9' => 1, 'A10' => 1,
            'Age' => 2, 'Sex' => 'm', 'Jaundice' => 'no', 'Family_ASD' => 'no',
        ],
    ];

    foreach ($contoh as $r) {
        $res = asd_screening($r);
        echo "== {$r['id_responden']} ==\n";
        if ($res['ok']) {
            $d = $res['data'];
            printf("Versi kuesioner: %s\n", $d['versi_kuesioner']);
            printf("Skor AQ-10     : %d/10\n", $d['skor_AQ10']);
            printf("Probabilitas   : %.2f%%\n", $d['probabilitas'] * 100);
            printf("Tingkat risiko : %s\n", $d['tingkat_risiko']);
            printf("Hasil          : %s\n", $d['hasil']);
            printf("Versi model    : %s\n\n", $d['versi_model']);
        } else {
            echo "Error: {$res['error']}\n\n";
        }
    }
}
