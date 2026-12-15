<?php
require_once __DIR__ . '/database/auth.php';
if (!empty($_SESSION['username'])) {
    header('Location: dashboard.php');
    exit;
}
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | SIS</title>
    <link rel="stylesheet" href="assets/auth.css">
</head>
<body>
<main class="auth-layout">
    <section class="auth-intro">
        <div class="auth-brand">🎓 <span>SIS</span></div>
        <div><p class="auth-kicker">STUDENT INFORMATION SYSTEM</p><h1>Everything<br>starts here.</h1><p class="auth-description">Create your administrator account to organize your institution's student records.</p></div>
        <p class="auth-footer">Student Information Management System</p>
    </section>
    <section class="auth-side signup-side">
        <div class="auth-card signup-card">
            <div class="mobile-brand">🎓 SIS</div>
            <p class="auth-kicker">GET STARTED</p>
            <h2>Create your account</h2>
            <p class="auth-subtitle">Set up your SIS administrator profile.</p>
            <?php if ($error !== ''): ?><div class="notice error" role="alert"><?= sis_escape($error) ?></div><?php endif; ?>
            <form action="database/signup.process.php" method="POST" enctype="multipart/form-data">
                <label for="fullname">Full name</label>
                <input id="fullname" name="fullname" type="text" maxlength="30" autocomplete="name" placeholder="Your full name" required>
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" maxlength="30" autocomplete="email" placeholder="you@example.com" required>
                <label for="username">Username</label>
                <input id="username" name="username" type="text" maxlength="10" autocomplete="username" placeholder="Choose a username" required>
                <label for="password">Password <span class="label-hint">8 characters minimum</span></label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Create a password" required>
                <label for="profpicId">Profile picture <span class="label-hint">JPG, PNG, GIF or WebP · up to 3 MB</span></label>
                <input id="profpicId" name="profpicId" type="file" accept="image/jpeg,image/png,image/gif,image/webp" required>
                <button class="auth-submit" type="submit">Create Account <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Already have an account? <a href="signin.php">Sign in</a></p>
        </div>
    </section>
</main>
</body>
</html>
