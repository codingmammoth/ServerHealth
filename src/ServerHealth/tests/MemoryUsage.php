<?php

namespace Semonto\ServerHealth;

use Semonto\ServerHealth\{
    ServerStates,
    ServerHealthResult,
    ServerHealthTest
};

require_once __DIR__ . "/../ServerHealthTest.php";

class MemoryUsage extends ServerHealthTest
{
    protected $name = 'Memory usage';

    protected function performTests()
    {
        try {
            $res = [];

            $resultcode = -1;
            $result = exec("LC_ALL=C vmstat -S M -s", $res, $resultcode);
           
            if ($result === false || $resultcode != 0) {
                $errorMessage = "Cannot execute test, error code: $resultcode";
                return new ServerHealthResult(
                    $this->name,
                    ServerStates::error,
                    $errorMessage
                );
            }

            $memory = [];
            foreach ($res as $line) {
                if (preg_match('/^\s*([0-9]+)\s+M (total|used) memory\s*$/', $line, $match)) {
                    $memory[$match[2]] = (float) $match[1];
                }
            }

            $total = $memory['total'] ?? 0;
            $usage = $memory['used'] ?? null;
            if ($total <= 0 || $usage === null || $usage > $total) {
                return new ServerHealthResult($this->name, ServerStates::error, 'Invalid vmstat memory values');
            }

            $thresholds = $this->config + [
                'warning_percentage_threshold' => 90,
                'error_percentage_threshold' => 95,
            ];
            $warning_percentage_threshold = $thresholds['warning_percentage_threshold'];
            $error_percentage_threshold = $thresholds['error_percentage_threshold'];
            if (!is_numeric($warning_percentage_threshold) || !is_numeric($error_percentage_threshold)
                || !is_finite((float) $warning_percentage_threshold) || !is_finite((float) $error_percentage_threshold)
                || $warning_percentage_threshold < 0 || $error_percentage_threshold > 100
                || $warning_percentage_threshold >= $error_percentage_threshold) {
                return new ServerHealthResult($this->name, ServerStates::error, 'Invalid memory usage thresholds');
            }

            $percent = 100 * $usage / $total;
            $description = "$usage M " . number_format($percent, 3) . " %";

            if ($percent >= $error_percentage_threshold) {
                $status = ServerStates::error;
            } else if ($percent >= $warning_percentage_threshold) {
                $status = ServerStates::warning;
            } else {
                $status = ServerStates::ok;
            }

            return new ServerHealthResult(
                $this->name,
                $status,
                $description,
                $usage
            );

        } catch (\Throwable $th) {
            $error = $th->getMessage();
            return new ServerHealthResult(
                $this->name,
                ServerStates::error,
                "Error: $error"
            );
        }
    }
}
