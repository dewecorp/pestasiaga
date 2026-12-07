<?php
include __DIR__ . '/config/koneksi.php';
$_SESSION['id_user'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['level'] = 'admin';
header('Location: admin/index.php?page=taman');
exit;
