<?php
declare(strict_types=1);

function env_value(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

function env_bool(string $key, bool $default): bool
{
    $value = filter_var(env_value($key, $default ? 'true' : 'false'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    return $value ?? $default;
}

function required_env_value(string $key): string
{
    $value = getenv($key);
    if ($value === false || trim($value) === '') {
        throw new RuntimeException('Missing required environment variable: '.$key);
    }
    return $value;
}

$hosted = env_value('VERCEL') === '1' || env_value('VERCEL_ENV') !== '';

if ($hosted) {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', 'php://stderr');
}

define('DB_HOST', $hosted ? required_env_value('DB_HOST') : env_value('DB_HOST', '127.0.0.1'));
define('DB_PORT', $hosted ? required_env_value('DB_PORT') : env_value('DB_PORT', '3306'));
define('DB_NAME', $hosted ? required_env_value('DB_NAME') : env_value('DB_NAME', 'visitor_log'));
define('DB_USER', $hosted ? required_env_value('DB_USER') : env_value('DB_USER', 'root'));
define('DB_PASS', $hosted ? required_env_value('DB_PASS') : env_value('DB_PASS'));
define('APP_NAME', env_value('APP_NAME', 'VisitFlow'));
define('ALLOW_ADMIN_SETUP', env_bool('ALLOW_ADMIN_SETUP', !$hosted));
define('DB_SSL_CA', __DIR__.DIRECTORY_SEPARATOR.'certs'.DIRECTORY_SEPARATOR.'tidb-ca.pem');

final class DatabaseSessionHandler implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string
    {
        $query = db()->prepare('SELECT data FROM app_sessions WHERE id = ? AND last_accessed >= ?');
        $query->execute([$id, time() - (int)ini_get('session.gc_maxlifetime')]);
        return (string)($query->fetchColumn() ?: '');
    }

    public function write(string $id, string $data): bool
    {
        $query = db()->prepare('INSERT INTO app_sessions (id, data, last_accessed) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data), last_accessed = VALUES(last_accessed)');
        return $query->execute([$id, $data, time()]);
    }

    public function destroy(string $id): bool
    {
        $query = db()->prepare('DELETE FROM app_sessions WHERE id = ?');
        return $query->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $query = db()->prepare('DELETE FROM app_sessions WHERE last_accessed < ?');
        $query->execute([time() - $max_lifetime]);
        return $query->rowCount();
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $hosted || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    if ($hosted) session_set_save_handler(new DatabaseSessionHandler(), true);
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (env_value('VERCEL') === '1' || env_value('VERCEL_ENV') !== '') {
            if (!is_file(DB_SSL_CA)) throw new RuntimeException('TiDB CA certificate is missing from the deployment bundle.');
            if (class_exists('Pdo\\Mysql')) {
                $options[constant('Pdo\\Mysql::ATTR_SSL_CA')] = DB_SSL_CA;
                $options[constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')] = true;
            } else {
                if (!defined('PDO::MYSQL_ATTR_SSL_CA') || !defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                    throw new RuntimeException('This PHP runtime does not support MySQL TLS options.');
                }
                $options[constant('PDO::MYSQL_ATTR_SSL_CA')] = DB_SSL_CA;
                $options[constant('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')] = true;
            }
        }
        $pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, $options);
    }
    return $pdo;
}
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void {
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419); exit('Invalid session token. Refresh the page and try again.');
    }
}
function redirect(string $url): never { header('Location: '.$url); exit; }
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = [$message, $type]; }
function logged_in(): bool { return isset($_SESSION['admin_id']); }
function require_login(): void { if (!logged_in()) redirect('login.php'); }
function dt(?string $date): string { return $date ? date('M j, Y · g:i A', strtotime($date)) : '—'; }
