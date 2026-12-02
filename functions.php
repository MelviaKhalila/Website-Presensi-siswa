<?php
if (session_status() === PHP_SESSION_NONE) session_start();
function e($value) : string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function redirect(string $to) : never {
    header('Location: ' . $to);
    exit;
}
function flash(string $type, string $message) : void {
    $_SESSION['flash'] =  ['type' => $type, 'message' => $message];
}
function take_flash() : ? array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
function csrf_token() : string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf() : void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Muat ulang halaman.');
    }
}
function current_user() : ? array {
    return $_SESSION['user'] ?? null;
}
function require_login() : void {
    if (!current_user()) {
        flash('warning', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
}
function require_roles(array $roles) : void {
    require_login();
    if (!in_array(current_user()['role'], $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak: role akun tidak memiliki izin.');
    }
}
function layout_header(string $title) : void {
    $u = current_user();
    $f = take_flash();
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($title) . ' · PresensiKu</title><link rel="stylesheet" href="assets/style.css"></head><body><div class="app-shell">';
    echo '<aside class="sidebar"><a class="brand" href="index.php"><span class="brand-mark">P</span><span>Presensi<span class="brand-light">Ku</span><small>STUDENT WORKSPACE</small></span></a><div class="side-label">MENU UTAMA</div>';
    if ($u) {
        echo '<a class="nav-link" href="index.php">▦ <span>Dashboard</span></a>';
        echo '<a class="nav-link" href="attendance.php">✓ <span>Presensi</span></a>';
        echo '<a class="nav-link" href="leave.php">▤ <span>Pengajuan Izin</span></a>';
        if (in_array($u['role'], ['superadmin', 'admin', 'wali'], true)) echo '<a class="nav-link" href="approvals.php">◷ <span>Persetujuan Izin</span></a>';
        if (in_array($u['role'], ['superadmin', 'admin'], true)) echo '<a class="nav-link" href="users.php">♙ <span>Manajemen User</span></a><a class="nav-link" href="classes.php">▣ <span>Data Kelas</span></a><a class="nav-link" href="reports.php">▥ <span>Laporan</span></a>';
    }
    echo '<div class="sidebar-bottom"><div class="mini-avatar">' . e(strtoupper(substr($u['name']??'P', 0, 1))) . '</div><div class="mini-user">' . e($u['name']??'Pengunjung') . '<small>' . e(strtoupper($u['role']??'GUEST')) . '</small></div>';
    if ($u) echo '<a class="logout" href="logout.php" title="Keluar">↗</a>';
    echo '</div></aside><main class="main-area"><header class="topbar"><div><span class="eyebrow">SISTEM INFORMASI SEKOLAH</span><h1>' . e($title) . '</h1></div><div class="top-actions"><span class="status-dot"></span><span>Online</span>' . ($u ? '<span class="top-avatar">' . e(strtoupper(substr($u['name'], 0, 1))) . '</span>' : '') . '</div></header><section class="content">';
    if ($f) echo '<div class="alert ' . e($f['type']) . '">' . e($f['message']) . '</div>';
}
function layout_footer() : void {
    echo '</section><footer class="footer">© ' . date('Y') . ' PresensiKu <span>•</span> Dibuat untuk proyek Capstone Pemrograman Web</footer></main></div><script src="assets/app.js"></script></body></html>';
}
