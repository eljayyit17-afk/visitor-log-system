<?php
require __DIR__.'/config.php';
if (!ALLOW_ADMIN_SETUP) {
    http_response_code(404);
    exit('Admin setup is disabled for this deployment. Provision the demo administrator directly in the database.');
}
try { $count = (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn(); }
catch (PDOException $ex) { http_response_code(500); exit('Database not ready. Import database.sql and check config.php first.'); }
if ($count > 0) redirect('login.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (strlen($name) < 2 || strlen($name) > 100) $error = 'Enter your name (2–100 characters).';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid email.';
    elseif (strlen($password) < 12) $error = 'Password must be at least 12 characters.';
    else {
        $q = db()->prepare('INSERT INTO admins (name,email,password_hash) VALUES (?,?,?)');
        try { $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]); flash('Admin account created. Please sign in.'); redirect('login.php'); }
        catch (PDOException $e) { $error = 'Could not create account. Try again.'; }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup · VisitFlow</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/style.css"></head><body class="auth-page"><main class="auth-card"><div class="brand brand-dark">◈ VisitFlow</div><h1 class="h3 fw-bold mt-4">Create your admin account</h1><p class="muted">One-time setup for your visitor management dashboard.</p><?php if ($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label class="form-label mt-2">Full name</label><input class="form-control" name="name" maxlength="100" required value="<?=e($_POST['name']??'')?>"><label class="form-label mt-3">Email</label><input class="form-control" type="email" name="email" required value="<?=e($_POST['email']??'')?>"><label class="form-label mt-3">Password (12+ characters)</label><input class="form-control" type="password" name="password" minlength="12" required><button class="btn btn-primary w-100 mt-4">Create admin account</button></form></main></body></html>
