<?php
$page = (($_GET['page'] ?? '') === 'register') ? 'register' : 'login';
header('Location: ../index.php?page=' . $page);
exit;
