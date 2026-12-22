<?php

namespace Semonto\ServerHealth;

require_once __DIR__ . '/../src/ServerHealth/tests/MySQLMaxDBConnections.php';

class FakeDatabaseResult
{
    private $value;

    public function __construct($value)
    {
        $this->value = $value;
    }

    public function fetch_assoc()
    {
        return $this->value === null ? [] : ['Value' => $this->value];
    }

    public function close(): void
    {
    }
}

class FakeDatabase
{
    private $values;
    private $querySucceeds;

    public function __construct($maximum, $current, bool $querySucceeds = true)
    {
        $this->values = [$maximum, $current];
        $this->querySucceeds = $querySucceeds;
    }

    public function real_query($query): bool
    {
        return $this->querySucceeds;
    }

    public function use_result()
    {
        return new FakeDatabaseResult(array_shift($this->values));
    }
}

function checkConnections($maximum, $current, array $config, string $expectedStatus, $expectedValue,
    bool $querySucceeds = true): void
{
    $database = new FakeDatabase($maximum, $current, $querySucceeds);
    $result = (new MySQLMaxDBConnections($config, $database))->run()->getResult();
    if ($result['status'] !== $expectedStatus || $result['value'] !== $expectedValue) {
        throw new \RuntimeException('Unexpected result: ' . json_encode($result));
    }
}

foreach ([0 => ServerStates::ok, 74 => ServerStates::ok, 75 => ServerStates::warning,
    89 => ServerStates::warning, 90 => ServerStates::error, 100 => ServerStates::error] as $current => $status) {
    checkConnections(100, $current, [], $status, $current);
}

$custom = ['warning_percentage_threshold' => '77.5', 'error_percentage_threshold' => 85];
checkConnections(200, 154, $custom, ServerStates::ok, 154);
checkConnections(200, 155, $custom, ServerStates::warning, 155);
checkConnections(200, 170, $custom, ServerStates::error, 170);

foreach ([
    ['warning_percentage_threshold' => 99],
    ['warning_percentage_threshold' => -3],
    ['warning_percentage_threshold' => NAN],
    ['warning_percentage_threshold' => 'bad'],
    ['warning_percentage_threshold' => null],
    ['warning_percentage_threshold' => 90],
    ['error_percentage_threshold' => 101],
    ['error_percentage_threshold' => NAN],
    ['error_percentage_threshold' => 'bad'],
    ['error_percentage_threshold' => null],
] as $invalidConfig) {
    checkConnections(100, 20, $invalidConfig, ServerStates::error, null);
}

$missingDatabase = (new MySQLMaxDBConnections([], false))->run()->getResult();
if ($missingDatabase['status'] !== ServerStates::error || $missingDatabase['value'] !== null) {
    throw new \RuntimeException('Unavailable database did not return an error');
}

checkConnections(0, 0, [], ServerStates::error, null);
checkConnections(null, 20, [], ServerStates::error, null);
checkConnections(100, null, [], ServerStates::error, null);
checkConnections(100, 20, [], ServerStates::error, null, false);

echo "MySQL max connection tests passed.\n";
