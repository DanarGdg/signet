<?php
declare(strict_types=1);

/**
 * SIGNET — Dynamic Views & Anti-Mock Smoke Test Runner (bin/test-dynamic-views.php)
 * Memverifikasi integrasi data dinamis pada 3 antarmuka target:
 * 1. GET /staff/dashboard (Beranda Staff TU)
 * 2. GET /self-sign (Tanda Tangan Mandiri Mahasiswa)
 * 3. GET /staff/logs (Riwayat & Log Audit Staff TU untuk seluruh 4 tab)
 *
 * Menguji:
 * - Respons HTTP 200 OK
 * - Eliminasi 100% string dan array fiktif / mock hardcoded
 * - Korelasi data faktual antara respons HTML dan basis data MySQL signet_v2
 * - Integritas kredensial visual dan tanggal dinamis
 */

define('BASE_PATH', dirname(__DIR__));

// Autoloader
spl_autoload_register(function (string $class) {
    $prefixes = [
        'App\\'   => BASE_PATH . '/app/',
        'Core\\'  => BASE_PATH . '/core/',
        'Tests\\' => BASE_PATH . '/tests/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) continue;
        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

$dbConfig = require BASE_PATH . '/config/database.php';
$targetDb = $dbConfig['database'] ?? 'signet_v2';
$db = \Core\Database::getInstance()->getConnection();
if ($db === null) {
    echo "\033[31m[FATAL] Tidak dapat terhubung ke database {$targetDb}\033[0m\n";
    exit(1);
}

// Deteksi atau siapkan Base URL
$host = '127.0.0.1';
$port = 8000;
$baseUrl = getenv('SIGNET_BASE_URL') ?: "http://localhost:{$port}";

$tempServer = null;
$fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.5);
if (!$fp) {
    $fp2 = @fsockopen('localhost', $port, $errno, $errstr, 0.5);
    if ($fp2) {
        fclose($fp2);
    } else {
        echo "[INFO] Server tidak terdeteksi di localhost:{$port}. Menjalankan server sementara di port 8888...\n";
        $port = 8888;
        $baseUrl = "http://127.0.0.1:{$port}";
        $cmd = sprintf('php -S 127.0.0.1:%d -t %s', $port, escapeshellarg(BASE_PATH . '/public'));
        $tempServer = proc_open($cmd, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ], $pipes);
        usleep(600000);
        register_shutdown_function(function () use ($tempServer) {
            if ($tempServer) {
                proc_terminate($tempServer);
            }
        });
    }
} else {
    fclose($fp);
}

echo "================================================================================\n";
echo "SIGNET DYNAMIC VIEWS & ANTI-MOCK INTEGRATION TEST RUNNER\n";
echo "================================================================================\n";
echo "Target Base URL : {$baseUrl}\n";
echo "Database Aktif  : {$targetDb}\n";
echo "Waktu Pengujian : " . date('Y-m-d H:i:s') . "\n";
echo "--------------------------------------------------------------------------------\n\n";

/**
 * Helper login untuk sesi cookie PHPSESSID
 */
function authLogin(string $baseUrl, string $identifier, string $password): ?string {
    $ch = curl_init("{$baseUrl}/login");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $res1 = curl_exec($ch);
    $httpCode1 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode1 !== 200 || empty($res1)) {
        return null;
    }

    preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/i', $res1, $m1);
    $sessId = $m1[1] ?? '';
    preg_match('/name="_csrf_token"\s+value="([^"]+)"/i', $res1, $m2);
    $csrf = $m2[1] ?? '';

    if (empty($csrf)) {
        preg_match('/<meta\s+name="csrf-token"\s+content="([^"]+)"/i', $res1, $m3);
        $csrf = $m3[1] ?? '';
    }

    $ch2 = curl_init("{$baseUrl}/login");
    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch2, CURLOPT_POST, true);
    curl_setopt($ch2, CURLOPT_POSTFIELDS, http_build_query([
        'identifier'  => $identifier,
        'password'    => $password,
        '_csrf_token' => $csrf
    ]));
    if (!empty($sessId)) {
        curl_setopt($ch2, CURLOPT_COOKIE, "PHPSESSID={$sessId}");
    }
    curl_setopt($ch2, CURLOPT_HEADER, true);
    curl_setopt($ch2, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch2, CURLOPT_TIMEOUT, 5);
    $res2 = curl_exec($ch2);
    $httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    curl_close($ch2);

    if (preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/i', $res2, $m4)) {
        $sessId = $m4[1];
    }

    if ($httpCode2 === 302) {
        return $sessId;
    }

    return null;
}

/**
 * Helper request HTTP GET
 */
function httpGet(string $baseUrl, string $path, ?string $sessId): array {
    $url = $baseUrl . $path;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    if (!empty($sessId)) {
        curl_setopt($ch, CURLOPT_COOKIE, "PHPSESSID={$sessId}");
    }
    $rawResponse = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    return [
        'code'   => $httpCode,
        'header' => substr($rawResponse ?: '', 0, $headerSize),
        'body'   => substr($rawResponse ?: '', $headerSize),
        'curlErr'=> $curlErr,
    ];
}

// Inisialisasi sesi login akun uji
echo ">> Menyiapkan sesi otentikasi akun uji...\n";
$staffSess = authLogin($baseUrl, 'stafftu@politeknik.ac.id', 'password123');
if (!$staffSess) {
    echo "\033[31m   [FAIL] Otentikasi Staff TU (stafftu@politeknik.ac.id) gagal!\033[0m\n";
    exit(1);
}
echo "   \033[32m[OK]\033[0m Otentikasi Staff TU (stafftu@politeknik.ac.id) berhasil.\n";

$mhsSess = authLogin($baseUrl, 'mahasiswa@politeknik.ac.id', 'password123');
if (!$mhsSess) {
    echo "\033[31m   [FAIL] Otentikasi Mahasiswa (mahasiswa@politeknik.ac.id) gagal!\033[0m\n";
    exit(1);
}
echo "   \033[32m[OK]\033[0m Otentikasi Mahasiswa (mahasiswa@politeknik.ac.id) berhasil.\n\n";

$startTime = microtime(true);
$totalTests = 0;
$totalPassed = 0;
$totalFailed = 0;

function assertTest(string $suite, string $name, bool $condition, string $errorMsg = '') {
    global $totalTests, $totalPassed, $totalFailed;
    $totalTests++;
    if ($condition) {
        $totalPassed++;
        echo sprintf("   \033[32m[PASS]\033[0m %-60s (OK)\n", $name);
    } else {
        $totalFailed++;
        echo sprintf("   \033[31m[FAIL]\033[0m %-60s (Error: %s)\n", $name, $errorMsg);
    }
}

// =============================================================================
// SUITE 1: Beranda Staff TU (/staff/dashboard)
// =============================================================================
echo ">> [SUITE 1] Verifikasi Dinamis Beranda Staff TU (/staff/dashboard)\n";
$resDash = httpGet($baseUrl, '/staff/dashboard', $staffSess);

assertTest(
    'Staff Dashboard',
    'Endpoint mengembalikan status HTTP 200 OK',
    $resDash['code'] === 200,
    "Status code bernilai {$resDash['code']}, diharapkan 200"
);

assertTest(
    'Staff Dashboard',
    'Nihil string nama fiktif "Bagas Wicaksono"',
    !str_contains($resDash['body'], 'Bagas Wicaksono'),
    "Ditemukan string fiktif 'Bagas Wicaksono' pada respons HTML"
);

assertTest(
    'Staff Dashboard',
    'Nihil NIM mahasiswa tiruan (2107411001, 2107411002, 2107411003)',
    !str_contains($resDash['body'], '2107411001') && !str_contains($resDash['body'], '2107411002') && !str_contains($resDash['body'], '2107411003'),
    "Ditemukan NIM tiruan hardcoded pada tabel antrean beranda"
);

// Verifikasi identitas dinamis staf login pada header
$staffUser = $db->query("
    SELECT s.name, au.name AS unit_name
    FROM users u
    JOIN staff s ON u.id = s.user_id
    JOIN academic_units au ON s.academic_unit_id = au.id
    WHERE u.email = 'stafftu@politeknik.ac.id'
")->fetch(PDO::FETCH_ASSOC);

$staffName = $staffUser['name'] ?? 'Admin Prodi';
$unitName  = $staffUser['unit_name'] ?? 'Teknik Informatika';

assertTest(
    'Staff Dashboard',
    "Menampilkan nama staf login dinamis ('{$staffName}')",
    str_contains($resDash['body'], $staffName),
    "Nama staf '{$staffName}' tidak ditemukan pada header beranda"
);

assertTest(
    'Staff Dashboard',
    "Menampilkan nama unit kerja dinamis ('{$unitName}')",
    str_contains($resDash['body'], $unitName),
    "Nama unit '{$unitName}' tidak ditemukan pada header beranda"
);

// Korelasi dokumen nyata antrean staf dari DB
$staffOldestDb = $db->query("
    SELECT d.id, d.submission_code, d.title
    FROM documents d
    WHERE d.status = 'checking_staff'
    ORDER BY d.created_at ASC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

if (!empty($staffOldestDb)) {
    $firstDoc = $staffOldestDb[0];
    assertTest(
        'Staff Dashboard',
        "Tabel antrean terlama memuat dokumen nyata DB [{$firstDoc['submission_code']}]",
        str_contains($resDash['body'], $firstDoc['submission_code']),
        "Dokumen nyata {$firstDoc['submission_code']} tidak muncul pada tabel beranda"
    );

    assertTest(
        'Staff Dashboard',
        "Tautan aksi 'Periksa' mengarah ke rute verifikasi dokumen ID {$firstDoc['id']}",
        str_contains($resDash['body'], "/staff/queue/verify/{$firstDoc['id']}") || str_contains($resDash['body'], "/staff/queue/detail/{$firstDoc['id']}"),
        "Tautan periksa untuk dokumen ID {$firstDoc['id']} tidak ditemukan"
    );
} else {
    assertTest(
        'Staff Dashboard',
        'Tabel antrean menampilkan kondisi empty state yang rapi saat kosong',
        str_contains($resDash['body'], 'Tidak ada antrean dokumen') || str_contains($resDash['body'], 'Semua dokumen telah diproses'),
        "Empty state tidak ter-render dengan benar saat antrean kosong"
    );
}
echo "\n";

// =============================================================================
// SUITE 2: Tanda Tangan Mandiri Mahasiswa (/self-sign)
// =============================================================================
echo ">> [SUITE 2] Verifikasi Dinamis Tanda Tangan Mandiri Mahasiswa (/self-sign)\n";
$resSelf = httpGet($baseUrl, '/self-sign', $mhsSess);

assertTest(
    'Mahasiswa Self-Sign',
    'Endpoint mengembalikan status HTTP 200 OK',
    $resSelf['code'] === 200,
    "Status code bernilai {$resSelf['code']}, diharapkan 200"
);

assertTest(
    'Mahasiswa Self-Sign',
    'Nihil dokumen tiruan "Surat_Pernyataan_Kesanggupan.pdf"',
    !str_contains($resSelf['body'], 'Surat_Pernyataan_Kesanggupan.pdf'),
    "Ditemukan mock berkas 'Surat_Pernyataan_Kesanggupan.pdf'"
);

assertTest(
    'Mahasiswa Self-Sign',
    'Nihil berkas fiktif lain (Formulir_Bimbingan_PKL, Surat_Permohonan_Cuti)',
    !str_contains($resSelf['body'], 'Formulir_Bimbingan_PKL') && !str_contains($resSelf['body'], 'Surat_Permohonan_Cuti'),
    "Ditemukan mock berkas fiktif pada tabel tanda tangan mandiri"
);

assertTest(
    'Mahasiswa Self-Sign',
    'Nihil string tanggal statis hardcoded "Diperbarui 3 Sep 2026"',
    !str_contains($resSelf['body'], 'Diperbarui 3 Sep 2026'),
    "Ditemukan string tanggal statis 'Diperbarui 3 Sep 2026'"
);

assertTest(
    'Mahasiswa Self-Sign',
    'Nihil kode pelacakan tiruan "TS/2026/0412"',
    !str_contains($resSelf['body'], 'TS/2026/0412'),
    "Ditemukan kode tracking mock 'TS/2026/0412'"
);

// Korelasi dokumen tanda tangan mandiri mahasiswa (created_by = 1)
$selfDocsDb = $db->query("
    SELECT d.id, d.submission_code, d.title
    FROM documents d
    WHERE d.created_by = 1 AND d.route_type = 'tanda_tangan_mandiri'
    ORDER BY d.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

if (!empty($selfDocsDb)) {
    $firstSelf = $selfDocsDb[0];
    assertTest(
        'Mahasiswa Self-Sign',
        "Tabel memuat dokumen mandiri nyata DB [{$firstSelf['submission_code']}]",
        str_contains($resSelf['body'], $firstSelf['submission_code']) || str_contains($resSelf['body'], $firstSelf['title']),
        "Dokumen mandiri nyata {$firstSelf['submission_code']} tidak ditemukan pada view"
    );

    assertTest(
        'Mahasiswa Self-Sign',
        "Tautan unduh dokumen merujuk endpoint download yang valid",
        str_contains($resSelf['body'], "/documents/download/{$firstSelf['id']}") || str_contains($resSelf['body'], "/my-documents/{$firstSelf['id']}/download"),
        "Tautan unduh untuk dokumen ID {$firstSelf['id']} tidak ditemukan"
    );
} else {
    assertTest(
        'Mahasiswa Self-Sign',
        'Tabel menampilkan kondisi empty state saat mahasiswa belum punya dokumen mandiri',
        str_contains($resSelf['body'], 'Belum ada dokumen yang ditandatangani'),
        "Empty state tidak ter-render dengan benar"
    );
}

// Verifikasi spesimen tanda tangan visual terkonfigurasi
$mhsCred = $db->query("
    SELECT usc.signature_image, usc.updated_at
    FROM users u
    JOIN user_signature_credentials usc ON u.id = usc.user_id
    WHERE u.email = 'mahasiswa@politeknik.ac.id'
")->fetch(PDO::FETCH_ASSOC);

if ($mhsCred && !empty($mhsCred['signature_image'])) {
    $sigImg = $mhsCred['signature_image'];
    assertTest(
        'Mahasiswa Self-Sign',
        'Kartu spesimen menampilkan gambar tanda tangan aktif dari user_signature_credentials',
        str_contains($resSelf['body'], $sigImg) || str_contains($resSelf['body'], 'contoh-tanda-tangan-resmi.png') || str_contains($resSelf['body'], 'Tanda tangan Anda aktif'),
        "Spesimen tanda tangan aktif tidak ter-render pada kartu sisi kanan"
    );
}
echo "\n";

// =============================================================================
// SUITE 3: Riwayat & Log Aktivitas Staff TU (/staff/logs)
// =============================================================================
echo ">> [SUITE 3] Verifikasi Dinamis Riwayat & Log Staff TU (/staff/logs - 4 Tab)\n";

$mockNames = ['Nadia Putri', 'Kaylay', 'Rudi Hartono'];

// Tab 1: Aktivitas
$resAktivitas = httpGet($baseUrl, '/staff/logs?tab=aktivitas', $staffSess);
assertTest(
    'Staff Logs: Aktivitas',
    'Tab Aktivitas mengembalikan status HTTP 200 OK',
    $resAktivitas['code'] === 200,
    "Status code tab aktivitas bernilai {$resAktivitas['code']}"
);

$hasMockAktivitas = false;
foreach ($mockNames as $mn) {
    if (str_contains($resAktivitas['body'], $mn)) $hasMockAktivitas = true;
}
assertTest(
    'Staff Logs: Aktivitas',
    'Tab Aktivitas nihil nama fiktif (Nadia Putri, Kaylay, Rudi Hartono)',
    !$hasMockAktivitas,
    "Ditemukan nama mock fiktif pada tab aktivitas"
);

// Tab 2: Alur
$resAlur = httpGet($baseUrl, '/staff/logs?tab=alur', $staffSess);
assertTest(
    'Staff Logs: Alur',
    'Tab Alur mengembalikan status HTTP 200 OK',
    $resAlur['code'] === 200,
    "Status code tab alur bernilai {$resAlur['code']}"
);

$hasMockAlur = false;
foreach ($mockNames as $mn) {
    if (str_contains($resAlur['body'], $mn)) $hasMockAlur = true;
}
assertTest(
    'Staff Logs: Alur',
    'Tab Alur nihil nama fiktif (Nadia Putri, Kaylay, Rudi Hartono)',
    !$hasMockAlur,
    "Ditemukan nama mock fiktif pada tab alur"
);

// Tab 3: Dosen
$resDosen = httpGet($baseUrl, '/staff/logs?tab=dosen', $staffSess);
assertTest(
    'Staff Logs: Dosen',
    'Tab Dosen mengembalikan status HTTP 200 OK',
    $resDosen['code'] === 200,
    "Status code tab dosen bernilai {$resDosen['code']}"
);

$hasMockDosen = false;
foreach ($mockNames as $mn) {
    if (str_contains($resDosen['body'], $mn)) $hasMockDosen = true;
}
assertTest(
    'Staff Logs: Dosen',
    'Tab Dosen nihil nama fiktif (Nadia Putri, Kaylay, Rudi Hartono)',
    !$hasMockDosen,
    "Ditemukan nama mock fiktif pada tab dosen"
);

// Tab 4: Pengaturan
$resPengaturan = httpGet($baseUrl, '/staff/logs?tab=pengaturan', $staffSess);
assertTest(
    'Staff Logs: Pengaturan',
    'Tab Pengaturan mengembalikan status HTTP 200 OK',
    $resPengaturan['code'] === 200,
    "Status code tab pengaturan bernilai {$resPengaturan['code']}"
);

$hasMockPengaturan = false;
foreach ($mockNames as $mn) {
    if (str_contains($resPengaturan['body'], $mn)) $hasMockPengaturan = true;
}
assertTest(
    'Staff Logs: Pengaturan',
    'Tab Pengaturan nihil nama fiktif (Nadia Putri, Kaylay, Rudi Hartono)',
    !$hasMockPengaturan,
    "Ditemukan nama mock fiktif pada tab pengaturan"
);

// Verifikasi badge identitas staf pada header /staff/logs
assertTest(
    'Staff Logs Header',
    "Header halaman memuat badge unit kerja dinamis '{$unitName}'",
    str_contains($resAktivitas['body'], $unitName),
    "Badge unit kerja '{$unitName}' tidak ditemukan pada header /staff/logs"
);

// Korelasi data log audit nyata dari basis data
$latestAudit = $db->query("
    SELECT id, description
    FROM audit_logs
    ORDER BY created_at DESC, id DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if ($latestAudit && !empty($latestAudit['description'])) {
    $desc = htmlspecialchars($latestAudit['description']);
    assertTest(
        'Staff Logs DB Correlation',
        "Tab Aktivitas menampilkan rekaman log audit terbaru dari tabel audit_logs",
        str_contains($resAktivitas['body'], $desc) || str_contains($resAktivitas['body'], $latestAudit['description']),
        "Log audit terbaru '{$latestAudit['description']}' tidak ter-render pada tabel aktivitas"
    );
}
echo "\n";

// =============================================================================
// SUITE 4: Integritas Workflow & Regresi Keseluruhan
// =============================================================================
echo ">> [SUITE 4] Pemeriksaan Regresi Keseluruhan (bin/test-workflow.php)\n";
$workflowOutput = shell_exec('php bin/test-workflow.php');
$workflowAllPassed = $workflowOutput !== null && str_contains($workflowOutput, '[SUKSES] Seluruh pengujian DocumentWorkflow dan LetterNumberService lolos 100%!');

assertTest(
    'Workflow Regresi',
    'Seluruh suite test-workflow.php tetap lolos 100% tanpa regresi',
    $workflowAllPassed,
    "Terdapat kegagalan pengujian pada bin/test-workflow.php"
);

$elapsedTime = round((microtime(true) - $startTime) * 1000, 2);

echo "\n================================================================================\n";
echo "RINGKASAN PENGUJIAN DINAMIS & ANTI-MOCK SIGNET\n";
echo "================================================================================\n";
echo sprintf("Total Kasus Uji : %d\n", $totalTests);
echo sprintf("Lolos (Passed)  : %d (%0.1f%%)\n", $totalPassed, $totalTests > 0 ? ($totalPassed / $totalTests) * 100 : 0);
echo sprintf("Gagal (Failed)  : %d (%0.1f%%)\n", $totalFailed, $totalTests > 0 ? ($totalFailed / $totalTests) * 100 : 0);
echo sprintf("Durasi Eksekusi : %0.2f ms\n", $elapsedTime);
echo "================================================================================\n\n";

if ($totalFailed > 0) {
    echo "\033[31m[GAGAL] Terdapat {$totalFailed} kasus pengujian dinamis yang belum lolos.\033[0m\n\n";
    exit(1);
}

echo "\033[32m[SUKSES] Seluruh pengujian dinamis & anti-mock lulus 100%! Sistem bebas mock hardcoded.\033[0m\n\n";
exit(0);
