<?php
declare(strict_types=1);

$files = glob(__DIR__ . '/../tests/Unit/*.php');
$total = 0;
$passed = 0;
$failed = 0;
$failedFiles = [];

foreach ($files as $file) {
    $relFile = 'tests/Unit/' . basename($file);
    echo "Running {$relFile}...\n";
    $cmd = 'php ' . escapeshellarg(__DIR__ . '/run-single-test.php') . ' ' . escapeshellarg($relFile);
    exec($cmd, $output, $returnCode);
    $total++;
    if ($returnCode === 0) {
        $passed++;
        echo "  -> [OK]\n";
    } else {
        $failed++;
        $failedFiles[] = $relFile;
        echo "  -> [FAIL]\n";
        echo implode("\n", array_slice($output, -10)) . "\n";
    }
    unset($output);
}

echo "\n========================================\n";
echo "SUMMARY: Total: {$total}, Passed: {$passed}, Failed: {$failed}\n";
if (!empty($failedFiles)) {
    echo "Failed tests:\n" . implode("\n", $failedFiles) . "\n";
    exit(1);
}
echo "ALL TESTS PASSED SUCCESSFULLY!\n";
exit(0);
