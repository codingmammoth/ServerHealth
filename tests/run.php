<?php

$tests = glob(__DIR__ . '/*_test.php') ?: [];
sort($tests);

foreach ($tests as $test) {
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($test);
    passthru($command, $exitCode);
    if ($exitCode !== 0) {
        fwrite(STDERR, basename($test) . " failed.\n");
        exit($exitCode);
    }
}

echo "All ServerHealth tests passed.\n";
