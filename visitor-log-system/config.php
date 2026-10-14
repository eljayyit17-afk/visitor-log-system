<?php
declare(strict_types=1);
const DB_HOST = 'localhost';
const DB_NAME = 'visitor_log';
const DB_USER = 'Nikki';
const DB_PASS = 'Awit9123_';
const APP_NAME = 'VisitFlow';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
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
