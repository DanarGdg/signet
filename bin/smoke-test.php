<?php
declare(strict_types=1);

/**
 * SIGNET — Smoke Test HTTP Route Runner (bin/smoke-test.php)
 * Menguji seluruh rute GET pada config/routes.php untuk 3 role seed:
 * - mahasiswa (mahasiswa@politeknik.ac.id)
 * - dosen (verifikator@politeknik.ac.id / dosen@politeknik.ac.id)
 * - staff_tu (stafftu@politeknik.ac.id)
 * serta rute publik (guest).
 *
 * Menghasilkan tabel ringkasan status HTTP (Lolos 200/302 vs Gagal 500/Exception).
 */

define('BASE_PATH', dirname(__DIR__));

// Muat konfigurasi database saat ini untuk pelaporan
$dbConfig = require BASE_PATH . '/config/database.php';
$targetDb = $dbConfig['database'] ?? 'unknown';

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
        usleep(600000); // Tunggu 600ms
        register_shutdown_function(function () use ($tempServer) {
            if ($tempServer) {
                proc_terminate($tempServer);
            }
        });
    }
} else {
    fclose($fp);
}

// Muat route dari config/routes.php
require_once BASE_PATH . '/core/Router.php';
$router = new \Core\Router();
require_once BASE_PATH . '/config/routes.php';
$allRoutes = $router->getRoutes()['GET'] ?? [];

echo "================================================================================\n";
echo "SIGNET SMOKE-TEST HTTP ROUTE RUNNER\n";
echo "================================================================================\n";
echo "Base URL      : {$baseUrl}\n";
echo "Database Aktif: {$targetDb}\n";
echo "Waktu Uji     : " . date('Y-m-d H:i:s') . "\n";
echo "Total Rute GET: " . count($allRoutes) . "\n";
echo "--------------------------------------------------------------------------------\n\n";

/**
 * Helper login untuk mendapatkan session ID
 */
function smokeLogin(string $baseUrl, string $identifier, string $password): ?string {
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

// Inisialisasi sesi login untuk ke-4 role
echo ">> Menyiapkan sesi otentikasi akun seed...\n";

$seedCredentials = [
    'mahasiswa'        => ['identifier' => 'mahasiswa@politeknik.ac.id',     'password' => 'password123'],
    'staff_tu'         => ['identifier' => 'stafftu@politeknik.ac.id',       'password' => 'password123'],
    'staff_tu_jurusan' => ['identifier' => 'agus.setiawan@politeknik.ac.id', 'password' => 'password123'],
    'dosen'            => ['identifier' => 'dosen@politeknik.ac.id',         'password' => 'password123'],
    'master_admin'     => ['identifier' => 'admin@politeknik.ac.id',         'password' => 'password123'],
];

$sessions = [
    'guest' => null,
];

foreach ($seedCredentials as $role => $cred) {
    $sess = smokeLogin($baseUrl, $cred['identifier'], $cred['password']);
    if ($sess) {
        $sessions[$role] = $sess;
        echo "   [OK] Role '{$role}' berhasil login ({$cred['identifier']})\n";
    } else {
        $sessions[$role] = null;
        echo "   [FAIL] Role '{$role}' GAGAL login ({$cred['identifier']})\n";
    }
}
echo "\n";

/**
 * Helper request HTTP GET
 */
function smokeGet(string $baseUrl, string $path, ?string $sessId): array {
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

    $header = substr($rawResponse ?: '', 0, $headerSize);
    $body = substr($rawResponse ?: '', $headerSize);

    return [
        'code'   => $httpCode,
        'header' => $header,
        'body'   => $body,
        'curlErr'=> $curlErr,
    ];
}

/**
 * Resolve valid hierarchy IDs from rendered links so nested user pages are
 * smoke-tested against the active seed data rather than assumed IDs.
 */
$masterAdminSession = $sessions['master_admin'] ?? null;
$mahasiswaOverview = smokeGet($baseUrl, '/admin/pengguna/mahasiswa', $masterAdminSession);
$firstJurusanPath = null;
if ($mahasiswaOverview['code'] === 200
    && preg_match('~href="[^"]*(/admin/pengguna/mahasiswa/[0-9]+)"~', $mahasiswaOverview['body'], $match)) {
    $firstJurusanPath = $match[1];
}
$firstProdiPath = null;
if ($firstJurusanPath !== null) {
    $jurusanPage = smokeGet($baseUrl, $firstJurusanPath, $masterAdminSession);
    if ($jurusanPage['code'] === 200
        && preg_match('~href="[^"]*(/admin/pengguna/mahasiswa/[0-9]+/[0-9]+)"~', $jurusanPage['body'], $match)) {
        $firstProdiPath = $match[1];
    }
}
if (!class_exists(\Core\Database::class)) {
    require_once BASE_PATH . '/core/Database.php';
}
if (!function_exists('resolve_stored_file_path')) {
    require_once BASE_PATH . '/app/Helpers/functions.php';
}

$finishedMintaSuratId = null;
$archivedDocId = null;
$sentFileRequestId = null;
$dosenLampiranTicketId = null;
$dosenLampiranId = null;
try {
    $smokeDb = \Core\Database::getInstance()->getConnection();
    if ($smokeDb !== null) {
        $dosenId = (int) ($smokeDb->query("SELECT id FROM users WHERE email = 'dosen@politeknik.ac.id' LIMIT 1")->fetchColumn() ?: 0);
        $stmt = $smokeDb->prepare("
            SELECT pd.id, pd.sent_file_path, d.file_path AS related_file_path
            FROM permintaan_dosen pd
            LEFT JOIN documents d ON d.id = pd.related_document_id
            WHERE pd.status = 'selesai'
              AND (:uid = 0 OR pd.requester_id = :uid_match)
              AND (pd.sent_file_path IS NOT NULL OR d.file_path IS NOT NULL)
            ORDER BY pd.id ASC
        ");
        $stmt->execute(['uid' => $dosenId, 'uid_match' => $dosenId]);
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $ticketRow) {
            $hasSentFile = resolve_stored_file_path($ticketRow['sent_file_path'] ?? null) !== null;
            $hasDocFile  = resolve_stored_file_path($ticketRow['related_file_path'] ?? null) !== null;
            if ($hasSentFile || $hasDocFile) {
                $finishedMintaSuratId = (int) $ticketRow['id'];
                break;
            }
        }

        // Resolve archived document in Staff TU Prodi TI (unit 2) scope
        $archivedDocId = (int) ($smokeDb->query("
            SELECT document_id FROM v_buku_besar_arsip
            WHERE academic_unit_code = 'TI'
            ORDER BY document_id ASC LIMIT 1
        ")->fetchColumn() ?: 0) ?: null;

        // Resolve permintaan_dosen with existing sent_file_path in JTIK/TI scope
        foreach ($smokeDb->query("
            SELECT id, sent_file_path FROM permintaan_dosen
            WHERE sent_file_path IS NOT NULL AND sent_file_path <> ''
            ORDER BY id ASC
        ")->fetchAll(\PDO::FETCH_ASSOC) as $sentRow) {
            if (resolve_stored_file_path($sentRow['sent_file_path']) !== null) {
                $sentFileRequestId = (int) $sentRow['id'];
                break;
            }
        }

        // Resolve lampiran_permintaan_dosen owned by dosen@politeknik.ac.id
        $stmtLamp = $smokeDb->prepare("
            SELECT l.id, l.request_id, l.file_path
            FROM lampiran_permintaan_dosen l
            JOIN permintaan_dosen pd ON pd.id = l.request_id
            WHERE pd.requester_id = :uid
            ORDER BY l.id ASC
        ");
        $stmtLamp->execute(['uid' => $dosenId]);
        foreach ($stmtLamp->fetchAll(\PDO::FETCH_ASSOC) as $lampRow) {
            if (resolve_stored_file_path($lampRow['file_path'] ?? null) !== null) {
                $dosenLampiranTicketId = (int) $lampRow['request_id'];
                $dosenLampiranId = (int) $lampRow['id'];
                break;
            }
        }
    }
} catch (\Throwable $e) {
    $finishedMintaSuratId = null;
}

$userRoutePaths = [
    '/admin/pengguna/mahasiswa/{jurusanId}' => $firstJurusanPath ?? '/admin/pengguna/mahasiswa/1',
    '/admin/pengguna/mahasiswa/{jurusanId}/{prodiId}' => $firstProdiPath ?? '/admin/pengguna/mahasiswa/1/1',
    '/dosen/minta-surat/{id}/download' => '/dosen/minta-surat/' . ($finishedMintaSuratId ?? 1) . '/download',
    '/staff/archive/{id}/drawer' => '/staff/archive/' . ($archivedDocId ?? 1) . '/drawer',
    '/staff/arsip-surat/{id}/drawer' => '/staff/arsip-surat/' . ($archivedDocId ?? 1) . '/drawer',
    '/staff/permintaan-dosen/{id}/sent-file/download' => '/staff/permintaan-dosen/' . ($sentFileRequestId ?? 1) . '/sent-file/download',
    '/staff/lecturer-requests/{id}/sent-file/download' => '/staff/lecturer-requests/' . ($sentFileRequestId ?? 1) . '/sent-file/download',
    '/dosen/minta-surat/{id}/lampiran/{attachmentId}/download' => '/dosen/minta-surat/' . ($dosenLampiranTicketId ?? 1) . '/lampiran/' . ($dosenLampiranId ?? 1) . '/download',
];

// Eksekusi pengujian seluruh rute GET
$results = [];
$totalPassed = 0;
$totalFailed = 0;

echo sprintf("%-4s | %-12s | %-6s | %-8s | %-45s | %s\n", 'No', 'Role', 'HTTP', 'Status', 'Rute', 'Keterangan');
echo str_repeat('-', 95) . "\n";

$i = 1;
foreach ($allRoutes as $routePattern => $routeInfo) {
    $mw = $routeInfo['middleware'] ?? [];

    // Tentukan role uji
    $role = 'guest';
    if (in_array('guest', $mw, true) || $routePattern === '/') {
        $role = 'guest';
    } else {
        $matchedRole = null;
        foreach ($mw as $m) {
            if (str_starts_with($m, 'role:')) {
                $roleList = substr($m, 5);
                if (str_contains($roleList, 'master_admin')) {
                    $matchedRole = 'master_admin';
                } elseif (str_contains($roleList, 'staff_tu')) {
                    $matchedRole = 'staff_tu';
                } elseif (str_contains($roleList, 'mahasiswa')) {
                    $matchedRole = 'mahasiswa';
                } elseif (str_contains($roleList, 'dosen') || str_contains($roleList, 'verifikator') || str_contains($roleList, 'penandatangan')) {
                    $matchedRole = 'dosen';
                }
                break;
            }
        }

        if ($matchedRole) {
            $role = $matchedRole;
        } elseif (in_array('auth', $mw, true)) {
            if (str_starts_with($routePattern, '/admin/')) {
                $role = 'master_admin';
            } elseif (str_starts_with($routePattern, '/staff/')) {
                $role = 'staff_tu';
            } elseif (str_starts_with($routePattern, '/dosen/')) {
                $role = 'dosen';
            } else {
                $role = 'mahasiswa';
            }
        }
    }

    // ADR-0018: Master Jenis Dokumen hanya dikelola oleh Staff TU Jurusan
    if ($role === 'staff_tu' && str_starts_with($routePattern, '/staff/document-types')) {
        $role = 'staff_tu_jurusan';
    }

    // Resolusi placeholder parameter
    $testPath = $userRoutePaths[$routePattern] ?? $routePattern;
    if (isset($userRoutePaths[$routePattern])) {
        // The hierarchical IDs were resolved from the actual overview cards above.
    } elseif (str_contains($testPath, '/admin/jabatan/')) {
        static $firstPosId = null;
        if ($firstPosId === null) {
            try {
                $pDb = \Core\Database::getInstance()->getConnection();
                $firstPosId = (int) ($pDb->query("SELECT id FROM positions LIMIT 1")->fetchColumn() ?: 1001);
            } catch (\Throwable $e) {
                $firstPosId = 1001;
            }
        }
        $testPath = preg_replace('/\{[a-zA-Z0-9_]*id\}/i', (string) $firstPosId, $testPath);
    } else {
        $testPath = preg_replace('/\{[a-zA-Z0-9_]*id\}/i', '1', $testPath);
    }
    $testPath = str_replace('{versionId}', '1', $testPath);
    $testPath = str_replace('{mode}', 'acc', $testPath);

    // Kirim request
    $sessId = $sessions[$role] ?? null;
    $res = smokeGet($baseUrl, $testPath, $sessId);
    $code = $res['code'];

    // Evaluasi status Lolos vs Gagal
    $passed = false;
    $reason = '';

    if ($code === 200) {
        // Periksa apakah ada error PHP di body
        if (stripos($res['body'], 'File view') !== false && stripos($res['body'], 'tidak ditemukan') !== false) {
            $reason = 'Missing view';
        } elseif (stripos($res['body'], 'Fatal error:') !== false) {
            preg_match('/Fatal error:(.*?)(?:<br|in\s)/si', $res['body'], $em);
            $reason = 'Fatal error: ' . trim(strip_tags($em[1] ?? 'Fatal'));
        } elseif (stripos($res['body'], 'Uncaught PDOException') !== false || stripos($res['body'], 'SQLSTATE[') !== false) {
            preg_match('/(?:SQLSTATE\[[^\]]+\]|PDOException:[^<]+)/i', $res['body'], $em);
            $reason = 'SQL Error: ' . trim(strip_tags($em[0] ?? 'PDOException'));
        } elseif (stripos($res['body'], 'Uncaught Error') !== false) {
            preg_match('/Uncaught Error:(.*?)(?:<br|in\s)/si', $res['body'], $em);
            $reason = 'PHP Error: ' . trim(strip_tags($em[1] ?? 'Error'));
        } else {
            $passed = true;
            $reason = 'OK (200)';
        }
    } elseif ($code === 302) {
        // Cek redirect target
        if ($routePattern === '/admin/pengguna') {
            preg_match('/Location:\s*([^\r\n]+)/i', $res['header'], $lm);
            $loc = parse_url(trim($lm[1] ?? ''), PHP_URL_PATH) ?: trim($lm[1] ?? '');
            if (rtrim($loc, '/') === '/admin/pengguna/mahasiswa') {
                $passed = true;
                $reason = 'Compatibility redirect -> Mahasiswa';
            } else {
                $reason = 'Redirect compatibility tidak menuju Mahasiswa';
            }
        } elseif ($role !== 'guest' && preg_match('/Location:.*\/login/i', $res['header'])) {
            $reason = 'Redirect tidak sah ke /login (auth/role gagal)';
        } else {
            $passed = true;
            preg_match('/Location:\s*([^\r\n]+)/i', $res['header'], $lm);
            $loc = parse_url(trim($lm[1] ?? ''), PHP_URL_PATH) ?: trim($lm[1] ?? '');
            $reason = 'Redirect sah -> ' . $loc;
        }
    } elseif ($code === 403) {
        $reason = 'HTTP 403 Forbidden';
    } elseif ($code === 404) {
        if (str_ends_with($routePattern, '/draft-preview')) {
            $passed = true;
            $reason = 'Guard 404 sah (tanpa draf sesi)';
        } else {
            $reason = 'HTTP 404 Not Found';
        }
    } elseif ($code >= 500) {
        preg_match('/(?:SQLSTATE\[[^\]]+\]|PDOException:[^<]+|Fatal error:[^<]+)/i', $res['body'], $em);
        $reason = 'Server Error 500' . (!empty($em[0]) ? ': ' . trim(strip_tags($em[0])) : '');
    } else {
        $reason = 'HTTP ' . $code . ($res['curlErr'] ? ' (' . $res['curlErr'] . ')' : '');
    }

    if ($passed) {
        $totalPassed++;
        $statusStr = "\033[32mPASS\033[0m";
    } else {
        $totalFailed++;
        $statusStr = "\033[31mFAIL\033[0m";
    }

    // Pembersihan tampilan teks pendek
    $shortReason = mb_strimwidth($reason, 0, 35, '...');
    echo sprintf("%-4d | %-11s | %-6d | %-8s | %-45s | %s\n", $i, $role, $code, $passed ? 'PASS' : 'FAIL', $testPath, $shortReason);

    $results[] = [
        'index'   => $i,
        'role'    => $role,
        'route'   => $routePattern,
        'path'    => $testPath,
        'code'    => $code,
        'passed'  => $passed,
        'reason'  => $reason
    ];

    $i++;
}

echo str_repeat('-', 95) . "\n";
$passRate = count($allRoutes) > 0 ? round(($totalPassed / count($allRoutes)) * 100, 1) : 0;
$failRate = count($allRoutes) > 0 ? round(($totalFailed / count($allRoutes)) * 100, 1) : 0;

echo "\n================================================================================\n";
echo "RINGKASAN SMOKE TEST SIGNET\n";
echo "================================================================================\n";
echo sprintf("Total Rute Diuji : %d\n", count($allRoutes));
echo sprintf("Lolos (200/302)  : %d (%0.1f%%)\n", $totalPassed, $passRate);
echo sprintf("Gagal (500/Err)  : %d (%0.1f%%)\n", $totalFailed, $failRate);
echo "================================================================================\n\n";

if ($totalFailed > 0) {
    echo "Daftar Rute Gagal (Perlu Perhatian):\n";
    foreach ($results as $r) {
        if (!$r['passed']) {
            echo sprintf(" - [%s] %-40s => HTTP %d (%s)\n", $r['role'], $r['path'], $r['code'], $r['reason']);
        }
    }
    echo "\n";
}

exit($totalFailed > 0 ? 1 : 0);
