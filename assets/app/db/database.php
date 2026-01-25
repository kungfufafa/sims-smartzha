<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$active_group = 'default';
$query_builder = TRUE;

$dotenv = array();
$dotenv_path = defined('FCPATH')
    ? FCPATH . '.env'
    : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';

if (is_readable($dotenv_path)) {
    $lines = file($dotenv_path, FILE_IGNORE_NEW_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || $line[0] === ';') {
                continue;
            }
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($line, 0, $pos));
            if ($key === '') {
                continue;
            }
            $value = trim(substr($line, $pos + 1));
            if ($value !== '' && $value[0] !== '"' && $value[0] !== "'") {
                $comment_pos = strpos($value, ' #');
                if ($comment_pos === false) {
                    $comment_pos = strpos($value, ' ;');
                }
                if ($comment_pos !== false) {
                    $value = rtrim(substr($value, 0, $comment_pos));
                }
            }
            if ($value !== '' && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) {
                $value = substr($value, 1, -1);
            }
            $dotenv[$key] = $value;
        }
    }
}

if (!function_exists('ci_env_value')) {
    function ci_env_value($key, $default = null) {
        global $dotenv;

        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }

        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        if (array_key_exists($key, $_SERVER)) {
            return $_SERVER[$key];
        }

        if (is_array($dotenv) && array_key_exists($key, $dotenv)) {
            return $dotenv[$key];
        }

        return $default;
    }
}

$db['default'] = array(
    'dsn'	=> '',
    'hostname' => ci_env_value('DB_HOST', 'localhost'),
    'username' => ci_env_value('DB_USERNAME', ''),
    'password' => ci_env_value('DB_PASSWORD', ''),
    'database' => ci_env_value('DB_DATABASE', ''),
    'dbdriver' => 'mysqli',
    'dbprefix' => '',
    'pconnect' => FALSE,
    'db_debug' => (ENVIRONMENT !== 'production'),
    'cache_on' => FALSE,
    'cachedir' => '',
    'char_set' => 'utf8',
    'dbcollat' => 'utf8_general_ci',
    'swap_pre' => '',
    'encrypt' => FALSE,
    'compress' => FALSE,
    'stricton' => FALSE,
    'failover' => array(),
    'save_queries' => TRUE
);

if (empty($db['default']['hostname']) || empty($db['default']['username']) || empty($db['default']['database'])) {
    $message = 'Database configuration missing. Please set DB_HOST, DB_USERNAME, and DB_DATABASE in .env.';
    if (function_exists('log_message')) {
        log_message('error', $message);
    } else {
        error_log($message);
        exit;
    }
    if (function_exists('show_error')) {
        show_error($message, 500);
    }
}
