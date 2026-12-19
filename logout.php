<?php
require_once __DIR__ . '/config/app.php';

if (isAdmin()) {
    $pdo = getDbConnection();
    $adm = currentUser();
    logAdminActivity($pdo, (int) $adm['admin_id'], 'LOGOUT', "Admin {$adm['name']} keluar dari sistem.", 'admin', (int) $adm['admin_id']);
}

destroyCurrentSession();
session_start();
setFlash('info', 'Anda telah keluar dari akun.');
redirect('login.php');
