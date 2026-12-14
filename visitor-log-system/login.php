<?php
require __DIR__.'/config.php';
if (logged_in()) redirect('index.php');
try { if ((int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0 && ALLOW_ADMIN_SETUP) redirect('setup.php'); }
catch (PDOException $ex) { exit('Database not ready. Import database.sql and check config.php.'); }
$error = '';
if (!ALLOW_ADMIN_SETUP && (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0) {
    $error = 'The demo administrator has not been provisioned yet.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $q = db()->prepare('SELECT id,name,password_hash FROM admins WHERE email = ?');
    $q->execute([$email]); $admin = $q->fetch();
    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$admin['id']; $_SESSION['admin_name'] = $admin['name'];
        redirect('index.php');
    }
    $error = 'Incorrect email or password.';
    usleep(250000);
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in · VisitFlow</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/style.css"></head><body class="auth-page"><main class="auth-card"><div class="brand brand-dark">◈ VisitFlow</div><h1 class="h3 fw-bold mt-4">Welcome back</h1><p class="muted">Sign in to manage your visitor log.</p><?php if (isset($_SESSION['flash'])): ?><div class="alert alert-success"><?=e($_SESSION['flash'][0])?></div><?php unset($_SESSION['flash']); endif; ?><?php if ($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label class="form-label mt-2">Email address</label><input class="form-control" type="email" name="email" autocomplete="username" required><label class="form-label mt-3">Password</label><input class="form-control" type="password" name="password" autocomplete="current-password" required><button class="btn btn-primary w-100 mt-4">Sign in →</button></form><p class="small muted text-center mt-4 mb-0">Visitor records, organized beautifully.</p></main></body></html>
