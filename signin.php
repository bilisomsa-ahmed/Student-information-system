<?php
require_once __DIR__ . '/database/auth.php';
if (!empty($_SESSION['username'])) {
    header('Location: dashboard.php');
    exit;
}
$error = $_SESSION['flash_error'] ?? '';
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | SIS</title>
    <link rel="stylesheet" href="assets/auth.css">
</head>
<body>
<main class="auth-layout">
    <section class="auth-intro">
        <div class="auth-brand">🎓 <span>SIS</span></div>
        <div><p class="auth-kicker">STUDENT INFORMATION SYSTEM</p><h1>Your campus,<br>in one place.</h1><p class="auth-description">Manage students, courses, attendance, results, fees, and more from a single dashboard.</p></div>
        <p class="auth-footer">Student Information Management System</p>
    </section>
    <section class="auth-side">
        <div class="auth-card">
            <div class="mobile-brand">🎓 SIS</div>
            <p class="auth-kicker">WELCOME BACK</p>
            <h2>Sign in to your account</h2>
            <p class="auth-subtitle">Enter your account details to continue.</p>
            <?php if ($error !== ''): ?><div class="notice error" role="alert"><?= sis_escape($error) ?></div><?php endif; ?>
            <?php if ($success !== ''): ?><div class="notice success" role="status"><?= sis_escape($success) ?></div><?php endif; ?>
            <form action="database/signin.process.php" method="POST">
                <label for="username">Username or email</label>
                <input id="username" name="username" type="text" autocomplete="username" placeholder="Enter your username or email" required>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                <button class="auth-submit" type="submit">Sign In <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Don't have an account? <a href="signup.php">Create an account</a></p>
        </div>
    </section>
</main>
</body>
</html>
