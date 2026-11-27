<?php
/** layout/head.php — <head> dan pemuatan CSS. Urutan CSS penting (responsive harus terakhir). */
$cssFiles = ['base', 'buttons', 'forms', 'login', 'landing', 'layout', 'dashboard', 'tables', 'components', 'survey', 'review', 'rules', 'responsive', 'theme'];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sahabat Bansos</title>
<?php foreach ($cssFiles as $css): ?>
<link rel="stylesheet" href="assets/css/<?= h($css) ?>.css">
<?php endforeach; ?>
</head>
<body>
