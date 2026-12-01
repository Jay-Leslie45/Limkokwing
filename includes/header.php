<?php
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'Home';
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="logo-wrap">
        <a href="index.php" aria-label="<?= e(SITE_NAME) ?> home">
            <?php if (file_exists(__DIR__ . '/../' . LOGO_PATH)): ?>
                <img class="logo" src="<?= e(LOGO_PATH) ?>" alt="<?= e(SITE_NAME) ?> logo">
            <?php else: ?>
                <img class="logo" src="assets/img/logo-placeholder.svg" alt="Logo placeholder">
            <?php endif; ?>
        </a>
    </div>
    <nav class="nav">
        <a href="index.php">Home</a>
        <?php if (is_logged_in()): ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="events.php">Events</a>
            <a href="resources.php">Resources</a>
            <a href="forum.php">Community</a>
            <a href="mentors.php">Mentors</a>
            <a href="profile.php">Profile</a>
            <?php if (is_admin()): ?>
                <a href="admin.php">Admin</a>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-outline">Log out</a>
        <?php else: ?>
            <a href="login.php">Log in</a>
            <a href="signup.php" class="btn">Sign up</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>
