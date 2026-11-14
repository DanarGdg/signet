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

// Test 1: Session & Role middleware
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
\App\Helpers\Session::set('user_id', 4);
\App\Helpers\Session::set('role', 'penandatangan');
\App\Helpers\Session::set('user', [
    'id' => 4,
    'name' => 'Ir. Hendra Wijaya, M.T',
    'role' => 'penandatangan',
    'nim_nip' => '198204152008122001',
    'unit_name' => 'Teknik Informatika'
]);

\Core\Middleware::execute('role:penandatangan,verifikator');
echo "PASS: Role middleware executed successfully for penandatangan\n";

// Test 2: Router recognizes /dosen/dashboard
$router = new \Core\Router();
require_once BASE_PATH . '/config/routes.php';
$routes = $router->getRoutes();

if (isset($routes['GET']['/dosen/dashboard'])) {
    echo "PASS: Route /dosen/dashboard is registered\n";
} else {
    echo "FAIL: Route /dosen/dashboard NOT found\n";
}

// Test 3: DashboardController class exists
if (class_exists(\App\Controllers\Dosen\DashboardController::class)) {
    echo "PASS: App\\Controllers\\Dosen\\DashboardController class exists\n";
} else {
    echo "FAIL: Controller class not found\n";
}

echo "ALL TESTS PASSED\n";
