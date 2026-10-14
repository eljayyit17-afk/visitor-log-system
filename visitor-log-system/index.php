<?php
require __DIR__.'/config.php';
require_login();
$page = (string)($_GET['page'] ?? 'dashboard');
if (!in_array($page, ['dashboard','visitors','new','reports'],true)) $page = 'dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'checkin') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $company = trim((string)($_POST['company'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $purpose = trim((string)($_POST['purpose'] ?? ''));
        $person = trim((string)($_POST['person_to_visit'] ?? ''));
        if (strlen($fullName) < 2 || strlen($fullName) > 120 || strlen($purpose) < 2 || strlen($purpose) > 160 || strlen($person) < 2 || strlen($person) > 120 || strlen($company) > 120 || strlen($phone) > 30) {
            flash('Please complete all required fields with valid lengths.', 'danger'); redirect('index.php?page=new');
        }
        $q = db()->prepare('INSERT INTO visitors (full_name,company,phone,purpose,person_to_visit,created_by) VALUES (?,?,?,?,?,?)');
        $q->execute([$fullName,$company ?: null,$phone ?: null,$purpose,$person,(int)$_SESSION['admin_id']]);
        flash('Visitor checked in successfully.'); redirect('index.php?page=visitors');
    }
    if ($action === 'checkout') {
        $id = filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $q = db()->prepare('UPDATE visitors SET check_out = NOW() WHERE id = ? AND check_out IS NULL');
            $q->execute([$id]);
            flash($q->rowCount() ? 'Visitor checked out.' : 'Visitor was already checked out.');
        }
        redirect('index.php?page=visitors');
    }
    http_response_code(400); exit('Unknown action.');
}

$stats = db()->query("SELECT COUNT(*) AS total, COALESCE(SUM(DATE(check_in)=CURDATE()),0) AS today, COALESCE(SUM(check_out IS NULL),0) AS inside, COALESCE(SUM(check_out IS NOT NULL),0) AS completed FROM visitors")->fetch();
$recent = db()->query('SELECT * FROM visitors ORDER BY check_in DESC, id DESC LIMIT 7')->fetchAll();
$status = (string)($_GET['status'] ?? 'all');
$search = trim((string)($_GET['q'] ?? ''));
if (strlen($search) > 120) $search = substr($search,0,120);
$conditions = []; $params = [];
if ($status === 'inside') $conditions[] = 'check_out IS NULL';
if ($status === 'completed') $conditions[] = 'check_out IS NOT NULL';
if ($search !== '') {
    $conditions[] = "(full_name LIKE ? ESCAPE '!' OR company LIKE ? ESCAPE '!' OR person_to_visit LIKE ? ESCAPE '!' OR purpose LIKE ? ESCAPE '!')";
    $like = '%'.str_replace(['!','%','_'],['!!','!%','!_'],$search).'%';
    $params = [$like,$like,$like,$like];
}
$where = $conditions ? ' WHERE '.implode(' AND ',$conditions) : '';
// Use parameter binding and a cap on output rows for a responsive portfolio demo.
if ($page === 'visitors') {
    $q = db()->prepare('SELECT * FROM visitors'.$where.' ORDER BY check_in DESC, id DESC LIMIT 200');
    $q->execute($params); $visitors = $q->fetchAll();
}
if ($page === 'reports') {
    $chart = db()->query("SELECT DATE(check_in) AS day, COUNT(*) AS amount FROM visitors WHERE check_in >= CURDATE() - INTERVAL 6 DAY GROUP BY DATE(check_in) ORDER BY day")->fetchAll();
}
if ($page === 'reports' && ($_GET['export'] ?? '') === 'csv') {
    $q = db()->query('SELECT id,full_name,company,phone,purpose,person_to_visit,check_in,check_out FROM visitors ORDER BY check_in DESC');
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="visitor-report.csv"');
    $out = fopen('php://output','w'); fputcsv($out,['ID','Full name','Company','Phone','Purpose','Person to visit','Check in','Check out']);
    while ($row = $q->fetch()) {
        // Avoid spreadsheet formula injection when opened in Excel/Sheets.
        $safe = array_map(static function($v) { $v=(string)($v ?? ''); return preg_match('/^[\s]*[=+@\-]/u',$v) ? "'".$v : $v; }, array_values($row));
        fputcsv($out,$safe);
    }
    fclose($out); exit;
}
$labels = ['dashboard'=>'Dashboard','visitors'=>'Visitor Records','new'=>'New Check-in','reports'=>'Reports'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=e($labels[$page])?> · VisitFlow</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="layout"><aside class="sidebar"><a class="brand" href="index.php">◈ VisitFlow<span class="brand-caption">VISITOR MANAGEMENT</span></a><div class="sidebar-label">WORKSPACE</div><nav class="nav flex-column gap-1"><a class="nav-link <?= $page==='dashboard'?'active':'' ?>" href="index.php">▦ <span>Dashboard</span></a><a class="nav-link <?= $page==='visitors'?'active':'' ?>" href="index.php?page=visitors">☷ <span>Visitor Records</span></a><a class="nav-link <?= $page==='new'?'active':'' ?>" href="index.php?page=new">⊕ <span>New Check-in</span></a><a class="nav-link <?= $page==='reports'?'active':'' ?>" href="index.php?page=reports">▤ <span>Reports</span></a></nav><div class="sidebar-footer"><div class="avatar"><?=e(strtoupper(substr((string)$_SESSION['admin_name'],0,1)))?></div><div><strong><?=e((string)$_SESSION['admin_name'])?></strong><small>Administrator</small></div><form method="post" action="logout.php" class="ms-auto"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><button type="submit" class="logout" title="Log out" aria-label="Log out">↗</button></form></div></aside>
<main class="main"><header class="topbar"><div><span class="eyebrow">WORKSPACE / <?=strtoupper(e($labels[$page]))?></span><h1><?=e($labels[$page])?></h1><p class="muted mb-0"><?=e(date('l, F j, Y'))?> · Welcome back!</p></div><a href="index.php?page=new" class="btn btn-primary top-action">＋ New Visitor</a></header><div class="content">
<?php if (isset($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?><div class="alert alert-<?=e($f[1])?>" role="alert"><?=e($f[0])?></div><?php endif; ?>
<?php if ($page === 'dashboard'): ?>
<div class="welcome"><div><span class="welcome-label">OVERVIEW</span><h2>Make every visit count.</h2><p>Track arrivals, manage records, and keep your workplace running smoothly.</p></div><div class="welcome-symbol">✦</div></div>
<div class="stats-grid"><div class="stat"><span>Total Visits</span><strong><?=number_format((int)$stats['total'])?></strong><small>All-time entries</small></div><div class="stat"><span>Today's Visitors</span><strong><?=number_format((int)$stats['today'])?></strong><small>Checked in today</small></div><div class="stat"><span>Currently Inside</span><strong><?=number_format((int)$stats['inside'])?></strong><small>Awaiting checkout</small></div><div class="stat"><span>Completed Visits</span><strong><?=number_format((int)$stats['completed'])?></strong><small>Checked-out records</small></div></div>
<section class="panel"><div class="panel-heading"><div><h2>Recent Visitors</h2><p>Latest activity in your visitor log</p></div><a class="text-link" href="index.php?page=visitors">View all →</a></div><?php render_table($recent); ?></section>
<?php elseif ($page === 'visitors'): ?>
<section class="panel"><div class="panel-heading"><div><h2>All Visitor Records</h2><p>Search visitors, track status, and check guests out.</p></div><span class="mini-label">Showing up to 200 records</span></div><form method="get" class="filters"><input type="hidden" name="page" value="visitors"><input class="form-control" name="q" placeholder="Search name, company, purpose…" value="<?=e($search)?>"><select class="form-select" name="status"><option value="all">All statuses</option><option value="inside" <?=$status==='inside'?'selected':''?>>Inside</option><option value="completed" <?=$status==='completed'?'selected':''?>>Checked out</option></select><button class="btn btn-outline-primary">Filter</button></form><?php render_table($visitors,true); ?></section>
<?php elseif ($page === 'new'): ?>
<section class="panel form-panel"><div class="panel-heading"><div><h2>Register a Visitor</h2><p>Fill out the details below to log a new arrival.</p></div><span class="mini-label">● LIVE CHECK-IN</span></div><form method="post" class="row g-4"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="checkin"><div class="col-md-6"><label class="form-label">Visitor full name <b>*</b></label><input class="form-control" name="full_name" maxlength="120" required minlength="2" placeholder="e.g. Alex Santos"></div><div class="col-md-6"><label class="form-label">Company / Organization</label><input class="form-control" name="company" maxlength="120" placeholder="e.g. Acme Inc."></div><div class="col-md-6"><label class="form-label">Contact number</label><input class="form-control" name="phone" maxlength="30" placeholder="e.g. 09XX XXX XXXX"></div><div class="col-md-6"><label class="form-label">Person to visit <b>*</b></label><input class="form-control" name="person_to_visit" maxlength="120" minlength="2" required placeholder="e.g. Maria Cruz"></div><div class="col-12"><label class="form-label">Purpose of visit <b>*</b></label><input class="form-control" name="purpose" maxlength="160" minlength="2" required placeholder="e.g. Meeting, delivery, inquiry…"></div><div class="col-12 d-flex justify-content-end gap-2"><a class="btn btn-light" href="index.php?page=visitors">Cancel</a><button class="btn btn-primary px-4">✓ Check In Visitor</button></div></form></section>
<?php elseif ($page === 'reports'): ?>
<div class="stats-grid"><div class="stat"><span>Total Visits</span><strong><?=number_format((int)$stats['total'])?></strong><small>All-time</small></div><div class="stat"><span>Today's Visits</span><strong><?=number_format((int)$stats['today'])?></strong><small>Today</small></div><div class="stat"><span>Active Visits</span><strong><?=number_format((int)$stats['inside'])?></strong><small>Currently inside</small></div><div class="stat"><span>Finished Visits</span><strong><?=number_format((int)$stats['completed'])?></strong><small>Checked out</small></div></div><section class="panel"><div class="panel-heading"><div><h2>Visitor Activity</h2><p>Check-ins over the last seven days</p></div><a class="btn btn-outline-primary" href="index.php?page=reports&amp;export=csv">↓ Export CSV</a></div><div class="bars"><?php $counts=[];foreach($chart as $c){$counts[$c['day']]=(int)$c['amount'];} $max=max(1,...array_values($counts ?: [0]));for($i=6;$i>=0;$i--){$day=date('Y-m-d',strtotime("-$i days"));$v=$counts[$day]??0;?><div class="bar-col"><strong><?=$v?></strong><div class="bar-track"><div class="bar-fill" style="height:<?=max(3,round($v/$max*100))?>%"></div></div><small><?=e(date('D',strtotime($day)))?></small></div><?php } ?></div><p class="muted small mt-3 mb-0">Export includes the full visitor history, not only the seven-day chart.</p></section>
<?php endif; ?>
<footer class="page-footer">© <?=date('Y')?> VisitFlow · Visitor Log System · Built with PHP + MySQL</footer></div></main></div></body></html>
<?php
function render_table(array $rows, bool $actions = false): void { ?>
<div class="table-responsive"><table class="table visitor-table align-middle"><thead><tr><th>VISITOR</th><th>PURPOSE / HOST</th><th>CHECK-IN</th><th>CHECK-OUT</th><th>STATUS</th><?php if ($actions): ?><th>ACTION</th><?php endif; ?></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><div class="person"><span class="person-avatar"><?=e(strtoupper(substr($r['full_name'],0,1)))?></span><div><strong><?=e($r['full_name'])?></strong><small><?=e($r['company'] ?: 'Individual visitor')?></small></div></div></td><td><strong><?=e($r['purpose'])?></strong><small class="d-block muted">Visiting <?=e($r['person_to_visit'])?></small></td><td><?=e(dt($r['check_in']))?></td><td><?=e(dt($r['check_out']))?></td><td><span class="status <?=$r['check_out']?'done':'inside'?>"><?=$r['check_out']?'Checked out':'Inside'?></span></td><?php if($actions): ?><td><?php if(!$r['check_out']): ?><form method="post" onsubmit="return confirm('Check out this visitor?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="checkout"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button class="btn btn-sm btn-outline-primary">Check out</button></form><?php else: ?>—<?php endif; ?></td><?php endif; ?></tr><?php endforeach; ?><?php if (!$rows): ?><tr><td class="empty" colspan="<?=$actions?6:5?>">No visitors yet. Add a new visitor to get started.</td></tr><?php endif; ?></tbody></table></div>
<?php }
