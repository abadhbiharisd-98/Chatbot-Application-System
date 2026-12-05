<?php
if (!function_exists('env_val')) {
    function env_val($key, $default = '') {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
        return $default;
    }
}

$dev_data = array(
    'id' => '-1',
    'firstname' => 'Developer',
    'lastname' => '',
    'username' => 'dev_oretnom',
    'password' => '5da283a2d990e8d8512cf967df5bc0d0',
    'last_login' => '',
    'date_updated' => '',
    'date_added' => ''
);

if (!defined('base_url')) {
    $env_base_url = trim((string) env_val('BASE_URL', ''));
    if ($env_base_url !== '') {
        define('base_url', rtrim($env_base_url, '/') . '/');
    } else {
        $is_https = (
            (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
            (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ||
            (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        );
        $proto = $is_https ? 'https' : 'http';
        $host = !empty($_SERVER['HTTP_X_FORWARDED_HOST'])
            ? $_SERVER['HTTP_X_FORWARDED_HOST']
            : (!empty($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost');
        if (strpos($host, ',') !== false) {
            $parts = explode(',', $host);
            $host = trim($parts[0]);
        }
        $render_port = env_val('PORT', '');
        if ($render_port !== '' && preg_match('/:' . preg_quote($render_port, '/') . '$/', $host)) {
            $host = preg_replace('/:' . preg_quote($render_port, '/') . '$/', '', $host);
        }
        $host = preg_replace('/:10000$/', '', $host);

        $doc_root = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']), '/') : '';
        $app_dir  = rtrim(str_replace('\\', '/', __DIR__), '/');
        $sub_path = '';
        if ($doc_root !== '' && strpos($app_dir, $doc_root) === 0) {
            $sub_path = substr($app_dir, strlen($doc_root));
        }
        $sub_path = '/' . trim($sub_path, '/');
        if ($sub_path !== '/') {
            $sub_path .= '/';
        }
        define('base_url', $proto . '://' . $host . $sub_path);
    }
}

if (!defined('base_app')) define('base_app', str_replace('\\', '/', __DIR__) . '/');
if (!defined('dev_data')) define('dev_data', $dev_data);

// Support Aiven Service URI (mysql://user:pass@host:port/db?ssl-mode=REQUIRED) and common env var aliases
if (!function_exists('env_any')) {
    function env_any($keys, $default = '') {
        foreach ($keys as $k) {
            $v = trim((string) env_val($k, ''));
            if ($v !== '') {
                return $v;
            }
        }
        return $default;
    }
}

$raw_db_server = env_any(array('DB_SERVER', 'DB_HOST', 'MYSQL_HOST', 'AIVEN_HOST'), '');
$raw_db_uri = '';
if (stripos($raw_db_server, 'mysql://') === 0) {
    $raw_db_uri = $raw_db_server;
} else {
    $raw_db_uri = env_any(array('DATABASE_URL', 'MYSQL_URL', 'AIVEN_MYSQL_URI', 'DB_URI'), '');
    if ($raw_db_uri !== '' && stripos($raw_db_uri, 'mysql://') !== 0) {
        $raw_db_uri = '';
    }
}

$parsed_host = 'localhost';
$parsed_port = 3306;
$parsed_user = 'root';
$parsed_pass = '';
$parsed_name = 'chatbot_db';
$parsed_ssl = '';

if ($raw_db_uri !== '') {
    $u = @parse_url($raw_db_uri);
    if (is_array($u)) {
        if (!empty($u['host'])) $parsed_host = $u['host'];
        if (!empty($u['port'])) $parsed_port = (int) $u['port'];
        if (isset($u['user'])) $parsed_user = rawurldecode($u['user']);
        if (isset($u['pass'])) $parsed_pass = rawurldecode($u['pass']);
        if (!empty($u['path'])) $parsed_name = ltrim($u['path'], '/');
        if (!empty($u['query'])) {
            parse_str($u['query'], $qparams);
            if (!empty($qparams['ssl-mode']) && strtoupper($qparams['ssl-mode']) !== 'DISABLED') {
                $parsed_ssl = 'true';
            }
        }
    }
}

$final_host = ($raw_db_server !== '' && stripos($raw_db_server, 'mysql://') !== 0) ? $raw_db_server : $parsed_host;
$final_port = (int) env_any(array('DB_PORT', 'MYSQL_PORT', 'AIVEN_PORT'), (string) $parsed_port);
$final_user = env_any(array('DB_USERNAME', 'DB_USER', 'MYSQL_USER', 'AIVEN_USER'), $parsed_user);
$final_pass = env_any(array('DB_PASSWORD', 'DB_PASS', 'MYSQL_PASSWORD', 'AIVEN_PASSWORD'), $parsed_pass);
$final_name = env_any(array('DB_NAME', 'DB_DATABASE', 'MYSQL_DATABASE', 'AIVEN_DB'), $parsed_name);

if (!defined('DB_SERVER')) define('DB_SERVER', $final_host);
if (!defined('DB_PORT')) define('DB_PORT', $final_port > 0 ? $final_port : 3306);
if (!defined('DB_USERNAME')) define('DB_USERNAME', $final_user);
if (!defined('DB_PASSWORD')) define('DB_PASSWORD', $final_pass);
if (!defined('DB_NAME')) define('DB_NAME', $final_name);

if (!defined('DB_SSL')) {
    $default_ssl = ($parsed_ssl !== '')
        ? $parsed_ssl
        : ((DB_SERVER !== 'localhost' && DB_SERVER !== '127.0.0.1') ? 'true' : 'false');
    define('DB_SSL', env_val('DB_SSL', $default_ssl));
}
if (!defined('DB_SSL_CA')) define('DB_SSL_CA', env_val('DB_SSL_CA', ''));
?>
