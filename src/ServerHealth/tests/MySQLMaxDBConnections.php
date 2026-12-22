<?php

namespace Semonto\ServerHealth;

use Semonto\ServerHealth\{
    ServerStates,
    ServerHealthResult,
    ServerHealthTest
};

require_once __DIR__ . "/../ServerHealthTest.php";

class MySQLMaxDBConnections extends ServerHealthTest
{
    protected $name = 'MySQL Max DB Connections';

    protected function performTests()
    {
        $status = ServerStates::ok;
        $description = "";
        $value = null;

        $thresholds = $this->config + [
            'warning_percentage_threshold' => 75,
            'error_percentage_threshold' => 90,
        ];
        $warning_percentage_threshold = $thresholds['warning_percentage_threshold'];
        $error_percentage_threshold = $thresholds['error_percentage_threshold'];

        if (!is_numeric($warning_percentage_threshold) || !is_numeric($error_percentage_threshold)
            || !is_finite((float) $warning_percentage_threshold) || !is_finite((float) $error_percentage_threshold)
            || $warning_percentage_threshold < 0 || $error_percentage_threshold > 100
            || $warning_percentage_threshold >= $error_percentage_threshold) {
            $status = ServerStates::error;
            $description = "Invalid connection usage thresholds";
        } else if ($this->db === false) {
            $status = ServerStates::error;
            $description = "Failed to connect or login on the db server.";
        } else {
            try {
                $max_connections = false;
                if ($this->db->real_query("SHOW VARIABLES LIKE 'max_connections'")) {
                    if ($result = $this->db->use_result()) {
                        if ($row = $result->fetch_assoc()) {
                            if (isset($row['Value'])) {
                                $max_connections = (int) $row['Value'];
                            }
                        }
                        $result->close();
                    }
                }

                $current_connections = false;
                if ($this->db->real_query("SHOW STATUS LIKE 'Threads_connected'")) {
                    if ($result = $this->db->use_result()) {
                        if ($row = $result->fetch_assoc()) {
                            if (isset($row['Value'])) {
                                $current_connections = (int) $row['Value'];
                            }
                        }
                        $result->close();
                    }
                }

                if ($max_connections !== false && (int) $max_connections > 0 && $current_connections !== false && (int) $current_connections >= 0) {
                    $percentage_connections = ($current_connections / $max_connections) * 100;
                    $formatted_percentage = number_format($percentage_connections, 2, ".", "");
                    $value = $current_connections;
                    $description = "Number of connections: $current_connections ($formatted_percentage%)";

                    if ($percentage_connections >= $error_percentage_threshold) {
                        $status = ServerStates::error;
                    } else if ($percentage_connections >= $warning_percentage_threshold) {
                        $status = ServerStates::warning;
                    }
                } else {
                    $status = ServerStates::error;
                    $description = "Failed to get the number of active connections.";
                }
            } catch (\Throwable $th) {
                $status = ServerStates::error;
                $description = "Error: " . $th->getMessage();
            }
        }

        return new ServerHealthResult($this->name, $status, $description, $value);
    }
}
