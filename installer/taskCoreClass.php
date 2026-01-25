<?php
error_reporting(E_ALL);
$envs = ['development', 'testing', 'production'];
define('ENVIRONMENT', $_SERVER['CI_ENV'] ?? $envs[0]);
$application_folder = 'application';
define('BASEPATH', str_replace("\\", "/", $application_folder) . '/');

class Core {

    function checkFile() {
        $path = '../.env';
        if (file_exists($path)) {
            return is_writable($path);
        }

        return is_writable(dirname($path));
    }

    function checkEmpty($data) {
        return !empty($data['hostname']) && !empty($data['username']) && !empty($data['database']);
    }

    function show_message($condition, $type, $message, $data = null) {
        return json_encode([
            'cond' => $condition,
            'type' => $type,
            'message' => $message,
            'data' => $data
        ]);
    }

    function dbExist()
    {
        $ret = ['status' => false];

        if (!file_exists('../application/config/database.php')) {
            return $ret;
        }

        include '../application/config/database.php';
        $data = $db['default'];

        if (empty($data['hostname']) || empty($data['username']) || empty($data['database'])) {
            return $ret;
        }

        try {
            $mysqli = new mysqli($data['hostname'], $data['username'], $data['password'], '');
            if ($mysqli->connect_error) {
                return $ret;
            }

            $dbname = $mysqli->real_escape_string($data['database']);
            $db_exists = mysqli_fetch_array(mysqli_query($mysqli, "SHOW DATABASES LIKE '$dbname'"));
            $ret['status'] = !empty($db_exists);
            $ret['data'] = [
                'hostname' => $data['hostname'],
                'username' => $data['username'],
                'password' => $data['password'],
                'database' => $dbname
            ];
        } catch (mysqli_sql_exception $e) {
            $ret['status'] = false;
            $ret['data'] = 'Gagal koneksi DB: ' . $e->getMessage();
        }

        return $ret;
    }

    function tableExist()
    {
        $ret = ['status' => false];

        if (!file_exists('../application/config/database.php')) {
            return $ret;
        }

        include '../application/config/database.php';
        $data = $db['default'];

        if (empty($data['hostname']) || empty($data['username']) || empty($data['database'])) {
            return $ret;
        }

        try {
            $mysqli = new mysqli($data['hostname'], $data['username'], $data['password'], '');
            $dbname = $mysqli->real_escape_string($data['database']);
            $mysqli->select_db($dbname);
            $check_tables = mysqli_query($mysqli, "SHOW TABLES");
            $count = mysqli_num_rows($check_tables);

            $ret['status'] = $count > 0;
            $ret['data'] = [
                'hostname' => $data['hostname'],
                'username' => $data['username'],
                'password' => $data['password'],
                'database' => $dbname
            ];
        } catch (mysqli_sql_exception $e) {
            $ret['status'] = false;
            $ret['data'] = 'Gagal koneksi DB: ' . $e->getMessage();
        }

        return $ret;
    }

    function getAllData($data) {
        return $data;
    }

    function write_db_config($data) {
        $output_path = '../.env';
        $env_lines = array();

        if (file_exists($output_path)) {
            $env_lines = file($output_path, FILE_IGNORE_NEW_LINES);
            if ($env_lines === false) {
                error_log("Gagal membaca file .env.");
                return false;
            }
        }

        $escape_env_value = function ($value) {
            $value = trim(str_replace(array("\r", "\n"), '', (string) $value));
            $value = str_replace("\\", "\\\\", $value);
            $value = str_replace('"', '\\"', $value);
            return '"' . $value . '"';
        };

        $values = array(
            'DB_HOST' => isset($data['hostname']) ? $escape_env_value($data['hostname']) : '""',
            'DB_USERNAME' => isset($data['username']) ? $escape_env_value($data['username']) : '""',
            'DB_PASSWORD' => isset($data['password']) ? $escape_env_value($data['password']) : '""',
            'DB_DATABASE' => isset($data['database']) ? $escape_env_value($data['database']) : '""'
        );

        $updated = array();
        $new_lines = array();

        foreach ($env_lines as $line) {
            $trim = trim($line);
            if ($trim === '' || $trim[0] === '#' || $trim[0] === ';') {
                $new_lines[] = $line;
                continue;
            }

            $pos = strpos($line, '=');
            if ($pos === false) {
                $new_lines[] = $line;
                continue;
            }

            $key = trim(substr($line, 0, $pos));
            if ($key !== '' && array_key_exists($key, $values)) {
                $new_lines[] = $key . '=' . $values[$key];
                $updated[$key] = true;
            } else {
                $new_lines[] = $line;
            }
        }

        foreach ($values as $key => $value) {
            if (!isset($updated[$key])) {
                $new_lines[] = $key . '=' . $value;
            }
        }

        $new = implode(PHP_EOL, $new_lines);
        if ($new === '' || substr($new, -strlen(PHP_EOL)) !== PHP_EOL) {
            $new .= PHP_EOL;
        }

        $can_write = file_exists($output_path) ? is_writable($output_path) : is_writable(dirname($output_path));
        if ($can_write) {
            $handle = fopen($output_path, 'w+');
            if ($handle === false) {
                error_log("Gagal membuka file .env untuk ditulis.");
                return false;
            }

            if (fwrite($handle, $new) === false) {
                fclose($handle);
                error_log("Gagal menulis konfigurasi ke .env.");
                return false;
            }

            fclose($handle);
            if (!@chmod($output_path, 0600)) {
                error_log("Gagal mengatur permission file .env.");
            }
            return true;
        } else {
            error_log("Direktori tidak dapat ditulisi: " . dirname($output_path));
            return false;
        }
    }
}
