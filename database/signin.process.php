<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/dbconnection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$identity = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
if ($identity === '' || $password === '') {
    $_SESSION['flash_error'] = 'Enter your username and password.';
    header('Location: ../signin.php');
    exit;
}

$query = $conn->prepare('SELECT username, fullname, email, password, profpicId FROM `user` WHERE username = :username OR email = :email LIMIT 1');
$query->execute([':username' => $identity, ':email' => $identity]);
$user = $query->fetch();
if (!$user || !password_verify($password, $user['password'])) {
    $_SESSION['flash_error'] = 'The username or password is incorrect.';
    header('Location: ../signin.php');
    exit;
}

session_regenerate_id(true);
$_SESSION['username'] = $user['username'];
$_SESSION['fullname'] = $user['fullname'];
$_SESSION['email'] = $user['email'];
$_SESSION['profpicId'] = $user['profpicId'];
unset($_SESSION['flash_error']);
header('Location: ../dashboard.php');
exit;
?>
