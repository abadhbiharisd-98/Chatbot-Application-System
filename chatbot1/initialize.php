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
        // Strip internal Render/reverse-proxy port (e.g. :10000) when behind proxy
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

if (!defined('DB_SERVER')) define('DB_SERVER', env_val('DB_SERVER', 'localhost'));
if (!defined('DB_PORT')) define('DB_PORT', (int) env_val('DB_PORT', '3306'));
if (!defined('DB_USERNAME')) define('DB_USERNAME', env_val('DB_USERNAME', 'root'));
if (!defined('DB_PASSWORD')) define('DB_PASSWORD', env_val('DB_PASSWORD', ''));
if (!defined('DB_NAME')) define('DB_NAME', env_val('DB_NAME', 'chatbot_db'));

if (!defined('DB_SSL')) {
    $default_ssl = (DB_SERVER !== 'localhost' && DB_SERVER !== '127.0.0.1') ? 'true' : 'false';
    define('DB_SSL', env_val('DB_SSL', $default_ssl));
}
if (!defined('DB_SSL_CA')) define('DB_SSL_CA', env_val('DB_SSL_CA', ''));
?>
