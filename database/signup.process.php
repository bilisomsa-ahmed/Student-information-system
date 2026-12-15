<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/dbconnection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');
$plainPassword = $_POST['password'] ?? '';
$picture = $_FILES['profpicId'] ?? null;
if ($fullname === '' || strlen($fullname) > 30 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 30 || $username === '' || strlen($username) > 10 || strlen($plainPassword) < 8 || !$picture || $picture['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['flash_error'] = 'Complete each field, use a password with at least 8 characters, and upload a profile picture.';
    header('Location: ../signup.php');
    exit;
}

if ($picture['size'] > 3 * 1024 * 1024) {
    $_SESSION['flash_error'] = 'Profile pictures must be smaller than 3 MB.';
    header('Location: ../signup.php');
    exit;
}

$imageInfo = @getimagesize($picture['tmp_name']);
$extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
if (!$imageInfo || !isset($extensions[$imageInfo[2]])) {
    $_SESSION['flash_error'] = 'Upload a JPG, PNG, GIF, or WebP picture.';
    header('Location: ../signup.php');
    exit;
}

$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    $_SESSION['flash_error'] = 'The upload folder is not writable.';
    header('Location: ../signup.php');
    exit;
}

$filename = bin2hex(random_bytes(16)) . '.' . $extensions[$imageInfo[2]];
$targetFile = $uploadDir . $filename;
if (!move_uploaded_file($picture['tmp_name'], $targetFile)) {
    $_SESSION['flash_error'] = 'The profile picture could not be saved.';
    header('Location: ../signup.php');
    exit;
}

try {
    $insert = $conn->prepare('INSERT INTO `user` (fullname, email, username, password, profpicId, created_date) VALUES (:fullname, :email, :username, :password, :profpicId, :created_date)');
    $insert->execute([
        ':fullname' => $fullname,
        ':email' => $email,
        ':username' => $username,
        ':password' => password_hash($plainPassword, PASSWORD_DEFAULT),
        ':profpicId' => 'uploads/' . $filename,
        ':created_date' => date('Y-m-d H:i:s'),
    ]);
    $_SESSION['flash_success'] = 'Registration successful. Sign in to continue.';
    header('Location: ../signin.php');
    exit;
} catch (PDOException $exception) {
    if (is_file($targetFile)) {
        unlink($targetFile);
    }
    $_SESSION['flash_error'] = 'That username or email is already registered.';
    header('Location: ../signup.php');
    exit;
}
?>
