<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

spl_autoload_register(function (string $class) {
    $prefixes = [
        'App\\'  => BASE_PATH . '/app/',
        'Core\\' => BASE_PATH . '/core/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }

        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

require_once BASE_PATH . '/core/App.php';
require_once BASE_PATH . '/core/Database.php';
require_once BASE_PATH . '/app/Helpers/functions.php';




$testClassFile = $argv[1] ?? null;
if (!$testClassFile) {
    echo "Usage: php bin/run-single-test.php <test-file-path>\n";
    exit(1);
}

require_once dirname(__DIR__) . '/' . ltrim($testClassFile, '/\\');
$className = 'Tests\\Unit\\' . pathinfo($testClassFile, PATHINFO_FILENAME);

$test = new $className();
$results = $test->runAll();

$allPassed = true;
echo "\n=== Running Test: {$className} ===\n";
foreach ($results as $method => $status) {
    if ($status['passed']) {
        echo " [PASS] {$method}\n";
    } else {
        $allPassed = false;
        echo " [FAIL] {$method}: {$status['error']}\n";
    }
}

if ($allPassed) {
    echo "\n>>> ALL TESTS PASSED!\n";
    exit(0);
} else {
    echo "\n>>> SOME TESTS FAILED!\n";
    exit(1);
}
