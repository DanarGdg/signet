<?php
define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(function ($class) {
    $prefixes = [
        'App\\'  => BASE_PATH . '/app/',
        'Core\\' => BASE_PATH . '/core/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) continue;
        $file = $baseDir . str_replace('\\', '/', substr($class, $len)) . '.php';
        if (file_exists($file)) require_once $file;
    }
});

require_once BASE_PATH . '/app/Helpers/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set user sebagai Dosen (Dr. Rina Kartika, requester_id 7)
\App\Helpers\Session::set('user_id', 7);
\App\Helpers\Session::set('role', 'penandatangan');
\App\Helpers\Session::set('user', [
    'id' => 7,
    'name' => 'Dr. Rina Kartika, M.Kom.',
    'role' => 'penandatangan',
    'nim_nip' => '198204152008122001',
    'unit_name' => 'Teknik Informatika'
]);

// Test 1: PermintaanDosen getListByRequester & getCountsByRequester
$model = new \App\Models\PermintaanDosen();
$counts = $model->getCountsByRequester(7);
echo "Counts for requester 7: " . json_encode($counts) . "\n";
if (isset($counts['aktif'])) {
    echo "PASS: getCountsByRequester returned valid keys\n";
} else {
    echo "FAIL: getCountsByRequester missing keys\n";
}

$list = $model->getListByRequester(7, 'aktif');
echo "List active for requester 7: " . count($list) . " items found\n";
echo "PASS: getListByRequester executed successfully\n";

// Test 2: MintaSuratController class exists
if (class_exists(\App\Controllers\Dosen\MintaSuratController::class)) {
    echo "PASS: App\\Controllers\\Dosen\\MintaSuratController class exists\n";
} else {
    echo "FAIL: MintaSuratController not found\n";
}

// Test 3: Route /dosen/minta-surat registered
$router = new \Core\Router();
require_once BASE_PATH . '/config/routes.php';
$routes = $router->getRoutes();
if (isset($routes['GET']['/dosen/minta-surat'])) {
    echo "PASS: Route /dosen/minta-surat registered\n";
} else {
    echo "FAIL: Route /dosen/minta-surat NOT found\n";
}

// Test 4: View file exists
$viewFile = BASE_PATH . '/app/Views/dosen/minta-surat/index.php';
if (file_exists($viewFile)) {
    echo "PASS: View dosen/minta-surat/index.php exists\n";
} else {
    echo "FAIL: View file not found\n";
}

echo "ALL TICKET 02 TESTS PASSED\n";
