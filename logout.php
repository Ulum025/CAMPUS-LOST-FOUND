<?php
require_once __DIR__ . '/config/app.php';

$role = $_GET['role'] ?? '';

if ($role === 'admin') {
    if (isAdmin()) {
        $pdo = getDbConnection();
        $adm = currentAdmin();
        logAdminActivity($pdo, (int) $adm['admin_id'], 'LOGOUT', "Admin {$adm['name']} keluar dari sistem.", 'admin', (int) $adm['admin_id']);
    }
    clearRoleSession('admin');
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $note = isStudent() ? ' Akun Mahasiswa masih aktif di tab lain.' : '';
    setFlash('info', 'Anda telah keluar dari akun Admin.' . $note, 'admin');
    redirect('login.php?role=admin');
}

if ($role === 'student') {
    clearRoleSession('student');
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $note = isAdmin() ? ' Akun Admin masih aktif di tab lain.' : '';
    setFlash('info', 'Anda telah keluar dari akun Mahasiswa.' . $note, 'student');
    redirect('login.php?role=student');
}

if (isAdmin()) {
    $pdo = getDbConnection();
    $adm = currentAdmin();
    logAdminActivity($pdo, (int) $adm['admin_id'], 'LOGOUT', "Admin {$adm['name']} keluar dari sistem.", 'admin', (int) $adm['admin_id']);
}

destroyCurrentSession();
session_start();
setFlash('info', 'Anda telah keluar dari akun.', 'student');
redirect('login.php');
