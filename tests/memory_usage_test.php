<?php

namespace Semonto\ServerHealth;

require_once __DIR__ . '/../src/ServerHealth/tests/MemoryUsage.php';

function exec($command, &$output, &$exitCode)
{
    $output = $GLOBALS['vmstatOutput'];
    $exitCode = $GLOBALS['vmstatExitCode'];
    return end($output);
}

function checkMemoryUsage(array $output, array $config, string $expectedStatus, $expectedValue, int $exitCode = 0): void
{
    $GLOBALS['vmstatOutput'] = $output;
    $GLOBALS['vmstatExitCode'] = $exitCode;
    $result = (new MemoryUsage($config))->run()->getResult();
    if ($result['status'] !== $expectedStatus || $result['value'] !== $expectedValue) {
        throw new \RuntimeException('Unexpected result: ' . json_encode($result));
    }
}

foreach ([0 => ServerStates::ok, 89 => ServerStates::ok, 90 => ServerStates::warning,
    94 => ServerStates::warning, 95 => ServerStates::error, 100 => ServerStates::error] as $used => $status) {
    checkMemoryUsage(['100 M total memory', '50 M active memory', "$used M used memory"], [], $status, (float) $used);
}

$custom = ['warning_percentage_threshold' => '77.5', 'error_percentage_threshold' => 85];
checkMemoryUsage(['200 M total memory', '154 M used memory'], $custom, ServerStates::ok, 154.0);
checkMemoryUsage(['200 M total memory', '155 M used memory'], $custom, ServerStates::warning, 155.0);
checkMemoryUsage(['200 M total memory', '170 M used memory'], $custom, ServerStates::error, 170.0);

foreach ([[], ['0 M total memory', '0 M used memory'], ['100 M total memory'],
    ['100 M total memory', '101 M used memory'], ['100 M total memory', 'invalid M used memory']] as $output) {
    checkMemoryUsage($output, [], ServerStates::error, null);
}
foreach ([99, -3, NAN, 'bad', null, 95] as $invalidThreshold) {
    checkMemoryUsage(['100 M total memory', '20 M used memory'],
        ['warning_percentage_threshold' => $invalidThreshold], ServerStates::error, null);
}
checkMemoryUsage([], [], ServerStates::error, null, 1);

echo "Memory usage tests passed.\n";
