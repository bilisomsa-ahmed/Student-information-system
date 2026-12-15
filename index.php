<?php
require_once __DIR__ . '/database/auth.php';
header('Location: ' . (empty($_SESSION['username']) ? 'signin.php' : 'dashboard.php'));
exit;
