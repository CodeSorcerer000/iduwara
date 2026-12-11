<?php
/**
 * admin.php — private control panel for the site owner.
 *
 *  • Selected Work  → add / edit / delete / re-order projects   (data/work.json)
 *  • Certificates   → upload PDFs, edit details, re-order, delete (certificates/)
 *  • Settings       → change the admin password
 *
 * FIRST VISIT: you are asked to create the admin password (stored hashed in data/admin.json).
 * FORGOT IT?   Delete data/admin.json and open this page again to set a new one.
 */
declare(strict_types=1);

require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/site_data.php';

const MAX_PDF_BYTES = 15 * 1024 * 1024; // 15 MB per certificate

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

session_name('induwra_admin');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
session_start();

/* ------------------------------------------------------------------ */
/*  Small helpers                                                      */
/* ------------------------------------------------------------------ */

function flash(bool $ok, string $msg): void { $_SESSION['flash'] = ['ok' => $ok, 'msg' => $msg]; }

function go(string $query = ''): never {
    header('Location: admin.php' . ($query !== '' ? '?' . $query : ''), true, 303);
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

function post(string $key): string {
    return trim(str_replace("\r\n", "\n", (string)($_POST[$key] ?? '')));
}

function len(string $s): int { return mb_strlen($s); }

/* --- login throttling (per IP, stored in data/) --- */
function throttle_path(): string { return data_dir() . '/login_attempts.json'; }
function throttle_remaining(string $ip): int {
    $d = read_json_file(throttle_path()) ?? [];
    return max(0, (int)($d[$ip]['until'] ?? 0) - time());
}
function throttle_fail(string $ip): void {
    $d = read_json_file(throttle_path()) ?? [];
    $e = $d[$ip] ?? ['count' => 0, 'until' => 0, 'last' => 0];
    if (time() - (int)$e['last'] > 900) $e['count'] = 0;
    $e['count']++;
    $e['last'] = time();
    if ($e['count'] >= 5) { $e['until'] = time() + 300; $e['count'] = 0; }
    $d[$ip] = $e;
    foreach ($d as $k => $v) if (time() - (int)($v['last'] ?? 0) > 86400) unset($d[$k]);
    write_json_file(throttle_path(), $d);
}
function throttle_clear(string $ip): void {
    $d = read_json_file(throttle_path()) ?? [];
    unset($d[$ip]);
    write_json_file(throttle_path(), $d);
}

/* --- validation --- */
function valid_link(string $l): bool {
    if ($l === '') return true;
    if (preg_match('~^https?://~i', $l)) return filter_var($l, FILTER_VALIDATE_URL) !== false;
    return (bool)preg_match('~^[\w\-./]+\.php(\?[\w=&%.\-]*)?(#[\w\-]*)?$~', $l);
}

function slugify(string $s): string {
    $s = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $s));
    return trim($s, '-');
}

/* ------------------------------------------------------------------ */
/*  Authentication                                                     */
/* ------------------------------------------------------------------ */

$adminFile = data_dir() . '/admin.json';
$admin     = read_json_file($adminFile);
$ip        = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$isPost    = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$action    = $isPost ? (string)($_POST['action'] ?? '') : '';
$authError = '';

// 1) First-time setup: create the password.
if ($admin === null || empty($admin['hash'])) {
    if ($isPost && $action === 'setup' && csrf_ok()) {
        $pw = (string)($_POST['password'] ?? '');
        if (strlen($pw) < 8)                           $authError = 'Use at least 8 characters.';
        elseif ($pw !== (string)($_POST['password2'] ?? '')) $authError = 'The two passwords do not match.';
        elseif (!write_json_file($adminFile, ['hash' => password_hash($pw, PASSWORD_DEFAULT)])) {
            $authError = 'Could not save the password. Make sure the "data" folder is writable.';
        } else {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            flash(true, 'Password created. Welcome to your admin panel!');
            go();
        }
    }
    render_auth('setup', $authError);
}

// 2) Log in.
if (empty($_SESSION['admin'])) {
    if ($isPost && $action === 'login') {
        $wait = throttle_remaining($ip);
        if (!csrf_ok()) {
            $authError = 'Session expired. Please try again.';
        } elseif ($wait > 0) {
            $authError = 'Too many attempts. Try again in ' . ceil($wait / 60) . ' minute(s).';
        } elseif (password_verify((string)($_POST['password'] ?? ''), (string)$admin['hash'])) {
            throttle_clear($ip);
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            go();
        } else {
            throttle_fail($ip);
            usleep(600000);
            $authError = 'Wrong password.';
        }
    }
    render_auth('login', $authError);
}

/* ------------------------------------------------------------------ */
/*  Actions (all POST + CSRF protected, then redirect)                 */
/* ------------------------------------------------------------------ */

if ($isPost) {
    if (!csrf_ok()) { flash(false, 'Session expired. Please try again.'); go(); }

    switch ($action) {

        case 'logout':
            $_SESSION = [];
            session_destroy();
            header('Location: admin.php', true, 303);
            exit;

        /* ---------- Selected Work ---------- */
        case 'work_save': {
            $projects = load_projects();
            $id    = (string)($_POST['id'] ?? 'new');
            $isNew = $id === 'new';
            $back  = $isNew ? 'tab=work&new=1' : 'tab=work&edit=' . (int)$id;
            if (!$isNew && !isset($projects[(int)$id])) { flash(false, 'That project no longer exists.'); go('tab=work'); }

            $cats = work_categories(); unset($cats['all']);
            $tags = array_values(array_filter(array_map('trim', explode(',', post('tags'))), 'strlen'));
            $p = [
                'title'    => post('title'),
                'category' => post('category'),
                'year'     => post('year'),
                'summary'  => post('summary'),
                'details'  => post('details'),
                'tags'     => $tags,
                'link'     => post('link'),
                'style'    => post('style'),
                'kicker'   => post('kicker'),
                'headline' => post('headline'),
            ];
            $_SESSION['work_old'] = $p + ['tags_raw' => post('tags')];

            $err = '';
            if (len($p['title']) < 1 || len($p['title']) > 80)      $err = 'Title is required (max 80 characters).';
            elseif (!isset($cats[$p['category']]))                  $err = 'Please choose a category.';
            elseif (len($p['year']) > 12)                           $err = 'Year is too long.';
            elseif (len($p['summary']) < 1 || len($p['summary']) > 200) $err = 'Summary is required (max 200 characters).';
            elseif (len($p['details']) > 1500)                      $err = 'Details are too long (max 1500 characters).';
            elseif (count($tags) > 8 || max(array_map('len', $tags ?: [''])) > 24) $err = 'Use up to 8 tags, each under 24 characters.';
            elseif (!valid_link($p['link']))                        $err = 'Link must start with http:// or https://, or be a page like contact.php.';
            elseif (!isset(work_styles()[$p['style']]))             $err = 'Please choose a card style.';
            elseif (len($p['kicker']) > 24)                         $err = 'Small top text is too long (max 24).';
            elseif (len($p['headline']) > 60 || substr_count($p['headline'], "\n") > 3) $err = 'Big text: max 60 characters and 4 lines.';

            if ($err !== '') { flash(false, $err); go($back); }

            $p = normalize_project($p);
            if ($isNew) $projects[] = $p; else $projects[(int)$id] = $p;
            unset($_SESSION['work_old']);

            if (save_projects($projects)) flash(true, $isNew ? 'Project added.' : 'Project updated.');
            else flash(false, 'Could not save. Make sure the "data" folder is writable.');
            go('tab=work');
        }

        case 'work_delete': {
            $projects = load_projects();
            $i = (int)($_POST['id'] ?? -1);
            if (isset($projects[$i])) {
                array_splice($projects, $i, 1);
                save_projects($projects) ? flash(true, 'Project deleted.') : flash(false, 'Could not save changes.');
            }
            go('tab=work');
        }

        case 'work_move': {
            $projects = load_projects();
            $i = (int)($_POST['id'] ?? -1);
            $j = $i + ((string)($_POST['dir'] ?? '') === 'up' ? -1 : 1);
            if (isset($projects[$i], $projects[$j])) {
                [$projects[$i], $projects[$j]] = [$projects[$j], $projects[$i]];
                save_projects($projects);
            }
            go('tab=work');
        }

        /* ---------- Certificates ---------- */
        case 'cert_upload': {
            $f = $_FILES['pdf'] ?? null;
            $date = post('date');
            if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) { flash(false, 'Please choose a PDF file.'); go('tab=certificates'); }
            if ($f['error'] !== UPLOAD_ERR_OK) {
                flash(false, in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'That file is too large for the server settings (upload_max_filesize in php.ini).'
                    : 'Upload failed. Please try again.');
                go('tab=certificates');
            }
            if ($f['size'] > MAX_PDF_BYTES) { flash(false, 'The PDF is larger than ' . format_bytes(MAX_PDF_BYTES) . '.'); go('tab=certificates'); }

            $isPdf = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION)) === 'pdf'
                  && is_uploaded_file($f['tmp_name'])
                  && file_get_contents($f['tmp_name'], false, null, 0, 5) === '%PDF-';
            if ($isPdf && function_exists('finfo_open')) {
                $mime = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $f['tmp_name']);
                $isPdf = $mime === 'application/pdf';
            }
            if (!$isPdf) { flash(false, 'Only real PDF files are allowed.'); go('tab=certificates'); }

            $title  = post('title');
            $issuer = post('issuer');
            if (len($title) > 120 || len($issuer) > 100) { flash(false, 'Title or issuer is too long.'); go('tab=certificates'); }
            if ($date !== '' && !(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date))) {
                flash(false, 'Please enter a valid date.'); go('tab=certificates');
            }

            $base = slugify(pathinfo((string)$f['name'], PATHINFO_FILENAME)) ?: 'certificate';
            $base = substr($base, 0, 80);
            $name = $base . '.pdf';
            for ($n = 2; is_file(cert_dir() . '/' . $name); $n++) $name = $base . '-' . $n . '.pdf';

            if (!move_uploaded_file($f['tmp_name'], cert_dir() . '/' . $name)) {
                flash(false, 'Could not save the file. Make sure the "certificates" folder is writable.'); go('tab=certificates');
            }

            $certs = load_certificates(); // new file is now included (at the end, A–Z) — set its details & put it first
            foreach ($certs as $k => $c) {
                if ($c['file'] === $name) {
                    $c['title']    = $title !== '' ? $title : $c['title'];
                    $c['issuer']   = $issuer;
                    $c['date_iso'] = $date !== '' ? date('Y-m-d', strtotime($date)) : date('Y-m-d');
                    unset($certs[$k]);
                    array_unshift($certs, $c);
                    break;
                }
            }
            save_certificates(array_values($certs));
            flash(true, 'Certificate uploaded.');
            go('tab=certificates');
        }

        case 'cert_save': {
            $certs = load_certificates();
            $file = (string)($_POST['file'] ?? '');
            $title = post('title'); $issuer = post('issuer'); $date = post('date');
            $err = '';
            if (len($title) < 1 || len($title) > 120) $err = 'Title is required (max 120 characters).';
            elseif (len($issuer) > 100)               $err = 'Issuer is too long (max 100).';
            elseif ($date !== '' && !(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date))) $err = 'Please enter a valid date.';
            if ($err !== '') { flash(false, $err); go('tab=certificates'); }

            foreach ($certs as &$c) {
                if ($c['file'] === $file) {
                    $c['title'] = $title; $c['issuer'] = $issuer;
                    if ($date !== '') $c['date_iso'] = date('Y-m-d', strtotime($date));
                    save_certificates($certs);
                    flash(true, 'Certificate updated.');
                    go('tab=certificates');
                }
            }
            unset($c);
            flash(false, 'Certificate not found.');
            go('tab=certificates');
        }

        case 'cert_delete': {
            $certs = load_certificates();
            $file = (string)($_POST['file'] ?? '');
            foreach ($certs as $k => $c) {
                if ($c['file'] === $file) {            // only files that the list itself contains
                    @unlink(cert_dir() . '/' . $c['file']);
                    unset($certs[$k]);
                    save_certificates(array_values($certs));
                    flash(true, 'Certificate deleted.');
                    go('tab=certificates');
                }
            }
            go('tab=certificates');
        }

        case 'cert_move': {
            $certs = load_certificates();
            $file = (string)($_POST['file'] ?? '');
            foreach ($certs as $i => $c) {
                if ($c['file'] !== $file) continue;
                $j = $i + ((string)($_POST['dir'] ?? '') === 'up' ? -1 : 1);
                if (isset($certs[$j])) {
                    [$certs[$i], $certs[$j]] = [$certs[$j], $certs[$i]];
                    save_certificates($certs);
                }
                break;
            }
            go('tab=certificates');
        }

        /* ---------- Settings ---------- */
        case 'pw_change': {
            $cur = (string)($_POST['current'] ?? '');
            $new = (string)($_POST['password'] ?? '');
            if (!password_verify($cur, (string)$admin['hash']))     flash(false, 'Current password is wrong.');
            elseif (strlen($new) < 8)                               flash(false, 'New password needs at least 8 characters.');
            elseif ($new !== (string)($_POST['password2'] ?? ''))   flash(false, 'The new passwords do not match.');
            elseif (!write_json_file($adminFile, ['hash' => password_hash($new, PASSWORD_DEFAULT)])) flash(false, 'Could not save the password.');
            else flash(true, 'Password changed.');
            go('tab=settings');
        }
    }
    go();
}

/* ------------------------------------------------------------------ */
/*  Pages (GET)                                                        */
/* ------------------------------------------------------------------ */

$tab = (string)($_GET['tab'] ?? 'work');
if (!in_array($tab, ['work', 'certificates', 'settings'], true)) $tab = 'work';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

render_top($tab, $flash);

if ($tab === 'work')          render_work();
elseif ($tab === 'certificates') render_certificates();
else                          render_settings();

render_bottom();
exit;

/* ================================================================== */
/*  Views                                                              */
/* ================================================================== */

function render_head(string $title): void { ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
:root { --orange:#f25c05; --orange-h:#ff6b0b; --ink:#102b35; --line:#102b3524; --muted:#5f747b; --bg:#f3f5f5; }
* { box-sizing:border-box; }
body { margin:0; background:var(--bg); color:var(--ink); font:14px/1.5 "DM Sans", system-ui, -apple-system, "Segoe UI", sans-serif; }
a { color:inherit; }
.bar { display:flex; flex-wrap:wrap; align-items:center; gap:14px 24px; padding:14px 4%; background:var(--ink); color:#fff; }
.bar .brand { font-weight:700; letter-spacing:.08em; text-decoration:none; }
.bar .brand small { color:#ff9a5d; font-weight:600; margin-left:6px; }
.tabs { display:flex; gap:6px; flex-wrap:wrap; }
.tabs a { padding:8px 16px; border-radius:30px; font-size:13px; font-weight:600; text-decoration:none; color:#d6e1e2; }
.tabs a:hover { background:#ffffff1c; }
.tabs a.on { background:var(--orange); color:#fff; }
.bar .right { margin-left:auto; display:flex; gap:16px; align-items:center; font-size:13px; }
.bar .right a { color:#d6e1e2; text-decoration:none; } .bar .right a:hover { color:#fff; }
.linkbtn { background:none; border:0; color:#d6e1e2; font:inherit; cursor:pointer; padding:0; } .linkbtn:hover { color:#fff; }
main { max-width:1080px; margin:0 auto; padding:30px 4% 70px; }
h1 { margin:0 0 4px; font-size:26px; letter-spacing:-.03em; }
.sub { margin:0 0 24px; color:var(--muted); }
.card { background:#fff; border:1px solid var(--line); border-radius:10px; padding:22px; margin-bottom:22px; }
.card h2 { margin:0 0 14px; font-size:16px; }
.flash { padding:12px 16px; border-radius:8px; margin-bottom:20px; font-weight:600; }
.flash.ok { background:#e3f6ea; color:#14532d; border:1px solid #b7e4c7; }
.flash.bad { background:#fde8e1; color:#8a2a05; border:1px solid #f5c1ab; }
label { display:block; margin:0 0 5px; font-size:12px; font-weight:700; }
label small { font-weight:400; color:var(--muted); }
input[type=text], input[type=password], input[type=date], input[type=file], select, textarea {
  width:100%; padding:10px 12px; border:1px solid #102b3536; border-radius:6px; background:#fff; color:var(--ink); font:inherit; }
input:focus, select:focus, textarea:focus { outline:2px solid #f25c0555; border-color:var(--orange); }
textarea { resize:vertical; min-height:70px; }
.grid { display:grid; grid-template-columns:1fr 1fr; gap:14px 18px; }
.grid .full { grid-column:1 / -1; }
.hint { margin:4px 0 0; font-size:11px; color:var(--muted); }
.btn { display:inline-flex; align-items:center; gap:7px; padding:10px 18px; border:1px solid var(--orange); border-radius:6px; background:var(--orange); color:#fff; font-family:inherit; font-weight:700; font-size:13px; line-height:1; text-decoration:none; cursor:pointer; }
.btn:hover { background:var(--orange-h); }
.btn.ghost { background:#fff; color:var(--ink); border-color:#102b3536; } .btn.ghost:hover { background:var(--ink); color:#fff; border-color:var(--ink); }
.btn.danger { background:#fff; color:#b42318; border-color:#f0b4ab; } .btn.danger:hover { background:#b42318; color:#fff; border-color:#b42318; }
.btn.sm { padding:7px 11px; font-size:12px; }
.btn[disabled] { opacity:.35; pointer-events:none; }
.row-actions { display:flex; gap:6px; flex-wrap:wrap; align-items:center; }
.row-actions form { margin:0; }
table { width:100%; border-collapse:collapse; }
th { text-align:left; font-size:11px; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); padding:0 10px 10px; }
td { padding:12px 10px; border-top:1px solid var(--line); vertical-align:middle; }
td.num { width:34px; color:var(--muted); font-weight:700; }
.pill { display:inline-block; padding:3px 10px; border-radius:20px; background:#102b3510; font-size:11px; font-weight:700; }
.empty { padding:26px; text-align:center; color:var(--muted); }
.cert { display:grid; grid-template-columns:40px 1fr auto; gap:14px 18px; align-items:start; padding:18px 0; border-top:1px solid var(--line); }
.cert:first-of-type { border-top:0; }
.cert .n { color:var(--muted); font-weight:700; padding-top:26px; }
.cert .fields { display:grid; grid-template-columns:2fr 1.4fr 1fr; gap:10px 12px; }
.cert .meta { grid-column:1 / -1; font-size:12px; color:var(--muted); }
.cert .side { display:flex; flex-direction:column; gap:6px; padding-top:20px; align-items:stretch; }
.cert .side form { margin:0; } .cert .side .btn { width:100%; justify-content:center; }
.auth { min-height:100vh; display:grid; place-items:center; padding:20px; background:var(--ink); }
.auth .box { width:100%; max-width:380px; background:#fff; border-radius:12px; padding:30px; }
.auth h1 { font-size:22px; } .auth .box p { color:var(--muted); margin:0 0 20px; }
.auth .box .f { margin-bottom:14px; }
.auth .box .btn { width:100%; justify-content:center; padding:13px; }
@media (max-width:760px) {
  .grid, .cert .fields { grid-template-columns:1fr; }
  .cert { grid-template-columns:1fr; } .cert .n { display:none; } .cert .side { padding-top:0; flex-direction:row; flex-wrap:wrap; }
  .cert .side .btn { width:auto; }
  table, thead, tbody, tr, td { display:block; } thead { display:none; }
  tr { border-top:1px solid var(--line); padding:10px 0; } td { border:0; padding:4px 10px; } td.num { display:none; }
}
</style>
</head>
<body>
<?php }

function render_auth(string $mode, string $error): never {
    render_head($mode === 'setup' ? 'Create password' : 'Log in'); ?>
<div class="auth">
  <form class="box" method="post" action="admin.php" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= e($mode) ?>">
    <?php if ($mode === 'setup'): ?>
      <h1>Create your admin password</h1>
      <p>First time here. Choose a password (at least 8 characters). You will use it to log in from now on.</p>
    <?php else: ?>
      <h1>Admin login</h1>
      <p>Manage your Selected Work and Certificates.</p>
    <?php endif; ?>
    <?php if ($error !== ''): ?><div class="flash bad"><?= e($error) ?></div><?php endif; ?>
    <div class="f"><label for="password">Password</label><input id="password" name="password" type="password" required autofocus autocomplete="<?= $mode === 'setup' ? 'new-password' : 'current-password' ?>"></div>
    <?php if ($mode === 'setup'): ?>
      <div class="f"><label for="password2">Repeat password</label><input id="password2" name="password2" type="password" required autocomplete="new-password"></div>
    <?php endif; ?>
    <button class="btn" type="submit"><?= $mode === 'setup' ? 'Create password &amp; continue' : 'Log in' ?></button>
  </form>
</div>
</body></html>
<?php exit; }

function render_top(string $tab, ?array $flash): void {
    render_head('Dashboard'); ?>
<div class="bar">
  <a class="brand" href="admin.php">P.M.S.V. INDUWRA <small>ADMIN</small></a>
  <nav class="tabs" aria-label="Admin sections">
    <a href="admin.php?tab=work" class="<?= $tab === 'work' ? 'on' : '' ?>"><i class="bi bi-grid"></i> Selected Work</a>
    <a href="admin.php?tab=certificates" class="<?= $tab === 'certificates' ? 'on' : '' ?>"><i class="bi bi-patch-check"></i> Certificates</a>
    <a href="admin.php?tab=settings" class="<?= $tab === 'settings' ? 'on' : '' ?>"><i class="bi bi-gear"></i> Settings</a>
  </nav>
  <div class="right">
    <a href="index.php" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> View site</a>
    <form method="post" action="admin.php" style="margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="linkbtn" type="submit"><i class="bi bi-box-arrow-right"></i> Log out</button></form>
  </div>
</div>
<main>
<?php if ($flash): ?><div class="flash <?= $flash['ok'] ? 'ok' : 'bad' ?>" role="status"><?= e($flash['msg']) ?></div><?php endif; ?>
<?php }

function render_bottom(): void { ?>
</main>
<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (ev) { if (!confirm(f.dataset.confirm)) ev.preventDefault(); });
});
</script>
</body></html>
<?php }

function mini_form(string $action, array $fields, string $label, string $class = 'btn ghost sm', string $confirm = '', bool $disabled = false): void { ?>
<form method="post" action="admin.php"<?= $confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '' ?>>
  <?= csrf_field() ?><input type="hidden" name="action" value="<?= e($action) ?>">
  <?php foreach ($fields as $k => $v): ?><input type="hidden" name="<?= e((string)$k) ?>" value="<?= e((string)$v) ?>"><?php endforeach; ?>
  <button class="<?= e($class) ?>" type="submit"<?= $disabled ? ' disabled' : '' ?>><?= $label ?></button>
</form>
<?php }

function render_work(): void {
    $projects = load_projects();
    $cats = work_categories();
    $editing = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
    $adding  = isset($_GET['new']);
    $formOpen = $adding || ($editing !== null && isset($projects[$editing]));
    ?>
<h1>Selected Work</h1>
<p class="sub">Projects shown on <a href="work.php" target="_blank" rel="noopener">work.php</a>. Changes go live as soon as you save.</p>

<?php if ($formOpen):
    $old = $_SESSION['work_old'] ?? null; unset($_SESSION['work_old']);
    $p = $old ?? ($adding ? ['title'=>'','category'=>'digital','year'=>date('Y'),'summary'=>'','details'=>'','link'=>'','style'=>'dark','kicker'=>'','headline'=>''] : $projects[$editing]);
    $tagsRaw = $old['tags_raw'] ?? implode(', ', (array)($p['tags'] ?? []));
    $catList = $cats; unset($catList['all']); ?>
<form class="card" method="post" action="admin.php">
  <h2><?= $adding ? 'Add a project' : 'Edit project' ?></h2>
  <?= csrf_field() ?><input type="hidden" name="action" value="work_save"><input type="hidden" name="id" value="<?= $adding ? 'new' : (int)$editing ?>">
  <div class="grid">
    <div class="full"><label for="title">Title</label><input id="title" name="title" type="text" maxlength="80" required value="<?= e($p['title']) ?>"></div>
    <div><label for="category">Category</label>
      <select id="category" name="category"><?php foreach ($catList as $slug => [$lab]): ?><option value="<?= e($slug) ?>"<?= $p['category'] === $slug ? ' selected' : '' ?>><?= e($lab) ?></option><?php endforeach; ?></select></div>
    <div><label for="year">Year</label><input id="year" name="year" type="text" maxlength="12" value="<?= e($p['year']) ?>"></div>
    <div class="full"><label for="summary">Short summary <small>(shown on the card, max 200)</small></label><textarea id="summary" name="summary" rows="2" maxlength="200" required><?= e($p['summary']) ?></textarea></div>
    <div class="full"><label for="details">Details <small>(shown in the pop-up, max 1500)</small></label><textarea id="details" name="details" rows="5" maxlength="1500"><?= e($p['details']) ?></textarea></div>
    <div><label for="tags">Tags <small>(separate with commas)</small></label><input id="tags" name="tags" type="text" value="<?= e($tagsRaw) ?>" placeholder="PHP, CSS, UI"></div>
    <div><label for="link">Link <small>(optional)</small></label><input id="link" name="link" type="text" value="<?= e($p['link']) ?>" placeholder="https://… or index.php"></div>
    <div><label for="style">Card style</label>
      <select id="style" name="style"><?php foreach (work_styles() as $slug => $lab): ?><option value="<?= e($slug) ?>"<?= $p['style'] === $slug ? ' selected' : '' ?>><?= e($lab) ?></option><?php endforeach; ?></select></div>
    <div><label for="kicker">Small top text <small>(dark &amp; cream styles)</small></label><input id="kicker" name="kicker" type="text" maxlength="24" value="<?= e($p['kicker']) ?>" placeholder="MAKE IT"></div>
    <div class="full"><label for="headline">Big text on the card</label><textarea id="headline" name="headline" rows="3" maxlength="64"><?= e($p['headline']) ?></textarea>
      <p class="hint">Press Enter for a new line (up to 4 lines). Capital letters look best.</p></div>
  </div>
  <div class="row-actions" style="margin-top:18px">
    <button class="btn" type="submit"><i class="bi bi-check2"></i> Save project</button>
    <a class="btn ghost" href="admin.php?tab=work">Cancel</a>
  </div>
</form>
<?php else: ?>
<div class="card">
  <div class="row-actions" style="justify-content:space-between;margin-bottom:14px">
    <h2 style="margin:0"><?= count($projects) ?> project<?= count($projects) === 1 ? '' : 's' ?></h2>
    <a class="btn" href="admin.php?tab=work&amp;new=1"><i class="bi bi-plus-lg"></i> Add project</a>
  </div>
  <?php if (!$projects): ?>
    <div class="empty">No projects yet. Click “Add project” to create the first one.</div>
  <?php else: ?>
  <table>
    <thead><tr><th>#</th><th>Title</th><th>Category</th><th>Year</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($projects as $i => $p): ?>
      <tr>
        <td class="num"><?= $i + 1 ?></td>
        <td><strong><?= e($p['title']) ?></strong><div class="hint"><?= e(mb_substr($p['summary'], 0, 90)) ?><?= len($p['summary']) > 90 ? '…' : '' ?></div></td>
        <td><span class="pill"><?= e($cats[$p['category']][0] ?? $p['category']) ?></span></td>
        <td><?= e($p['year']) ?></td>
        <td><div class="row-actions">
          <?php mini_form('work_move', ['id' => $i, 'dir' => 'up'], '&uarr;', 'btn ghost sm', '', $i === 0); ?>
          <?php mini_form('work_move', ['id' => $i, 'dir' => 'down'], '&darr;', 'btn ghost sm', '', $i === count($projects) - 1); ?>
          <a class="btn ghost sm" href="admin.php?tab=work&amp;edit=<?= $i ?>"><i class="bi bi-pencil"></i> Edit</a>
          <?php mini_form('work_delete', ['id' => $i], '<i class="bi bi-trash"></i> Delete', 'btn danger sm', 'Delete “' . $p['title'] . '”? This cannot be undone.'); ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php endif;
}

function render_certificates(): void {
    $certs = load_certificates(); ?>
<h1>Certificates</h1>
<p class="sub">PDFs shown on <a href="Certificate.php" target="_blank" rel="noopener">Certificate.php</a>. Upload new ones, edit their details, change the order or delete them.</p>

<form class="card" method="post" action="admin.php" enctype="multipart/form-data">
  <h2>Upload a certificate</h2>
  <?= csrf_field() ?><input type="hidden" name="action" value="cert_upload">
  <div class="grid">
    <div class="full"><label for="pdf">PDF file <small>(max <?= e(format_bytes(MAX_PDF_BYTES)) ?>)</small></label><input id="pdf" name="pdf" type="file" accept="application/pdf,.pdf" required></div>
    <div><label for="u-title">Title <small>(optional, taken from the file name if empty)</small></label><input id="u-title" name="title" type="text" maxlength="120" placeholder="Web Design for Beginners"></div>
    <div><label for="u-issuer">Issued by <small>(optional)</small></label><input id="u-issuer" name="issuer" type="text" maxlength="100" placeholder="eAcademy"></div>
    <div><label for="u-date">Date <small>(optional, today if empty)</small></label><input id="u-date" name="date" type="date"></div>
  </div>
  <div class="row-actions" style="margin-top:18px"><button class="btn" type="submit"><i class="bi bi-upload"></i> Upload</button></div>
</form>

<div class="card">
  <h2><?= count($certs) ?> certificate<?= count($certs) === 1 ? '' : 's' ?></h2>
  <?php if (!$certs): ?>
    <div class="empty">No certificates yet. Upload your first PDF above.</div>
  <?php endif; ?>
  <?php foreach ($certs as $i => $c): ?>
    <div class="cert">
      <div class="n"><?= $i + 1 ?></div>
      <form method="post" action="admin.php" id="cf-<?= $i ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="cert_save"><input type="hidden" name="file" value="<?= e($c['file']) ?>">
        <div class="fields">
          <div><label for="t<?= $i ?>">Title</label><input id="t<?= $i ?>" name="title" type="text" maxlength="120" required value="<?= e($c['title']) ?>"></div>
          <div><label for="s<?= $i ?>">Issued by</label><input id="s<?= $i ?>" name="issuer" type="text" maxlength="100" value="<?= e($c['issuer']) ?>"></div>
          <div><label for="d<?= $i ?>">Date</label><input id="d<?= $i ?>" name="date" type="date" value="<?= e($c['date_iso']) ?>"></div>
          <div class="meta"><i class="bi bi-file-earmark-pdf"></i> <?= e($c['file']) ?> · <?= e($c['size']) ?> · <a href="<?= e($c['url']) ?>" target="_blank" rel="noopener">Open PDF</a></div>
        </div>
      </form>
      <div class="side">
        <button class="btn sm" type="submit" form="cf-<?= $i ?>"><i class="bi bi-check2"></i> Save</button>
        <div class="row-actions">
          <?php mini_form('cert_move', ['file' => $c['file'], 'dir' => 'up'], '&uarr;', 'btn ghost sm', '', $i === 0); ?>
          <?php mini_form('cert_move', ['file' => $c['file'], 'dir' => 'down'], '&darr;', 'btn ghost sm', '', $i === count($certs) - 1); ?>
        </div>
        <?php mini_form('cert_delete', ['file' => $c['file']], '<i class="bi bi-trash"></i> Delete', 'btn danger sm', 'Delete “' . $c['title'] . '” and its PDF file? This cannot be undone.'); ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php }

function render_settings(): void { ?>
<h1>Settings</h1>
<p class="sub">Change your admin password.</p>
<form class="card" method="post" action="admin.php" autocomplete="off" style="max-width:480px">
  <h2>Change password</h2>
  <?= csrf_field() ?><input type="hidden" name="action" value="pw_change">
  <div style="display:grid;gap:14px">
    <div><label for="current">Current password</label><input id="current" name="current" type="password" required autocomplete="current-password"></div>
    <div><label for="npw">New password <small>(at least 8 characters)</small></label><input id="npw" name="password" type="password" required autocomplete="new-password"></div>
    <div><label for="npw2">Repeat new password</label><input id="npw2" name="password2" type="password" required autocomplete="new-password"></div>
  </div>
  <div class="row-actions" style="margin-top:18px"><button class="btn" type="submit"><i class="bi bi-key"></i> Change password</button></div>
  <p class="hint" style="margin-top:14px">Forgot the password? Delete <code>data/admin.json</code> from the site files and open admin.php again to create a new one.</p>
</form>
<?php }
