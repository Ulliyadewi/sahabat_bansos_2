<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

$user = $_SESSION['user'] ?? null;
if (!$user) {
    header('Location: ../login/index.php');
    exit;
}
if (($user['role'] ?? null) !== 'masyarakat') {
    $directories = ['petugas' => 'petugas', 'admin_pakar' => 'admin'];
    $directory = $directories[$user['role'] ?? ''] ?? null;
    header('Location: ' . ($directory ? '../' . $directory . '/index.php' : '../index.php'));
    exit;
}

require dirname(__DIR__) . '/index.php';
