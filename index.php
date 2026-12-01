<?php
$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <h1>Welcome to <?= e(SITE_NAME) ?></h1>
    <p>Create an account to access your personal dashboard, or log in if you already have one.</p>
    <div class="hero-actions">
        <?php if (is_logged_in()): ?>
            <a href="dashboard.php" class="btn">Go to dashboard</a>
        <?php else: ?>
            <a href="signup.php" class="btn">Sign up</a>
            <a href="login.php" class="btn btn-outline">Log in</a>
        <?php endif; ?>
    </div>
</section>

<section class="features">
    <div class="card">
        <h3>Create an account</h3>
        <p>Register in seconds with your name, email and a secure password.</p>
    </div>
    <div class="card">
        <h3>Secure login</h3>
        <p>Passwords are hashed and sessions are protected against common attacks.</p>
    </div>
    <div class="card">
        <h3>Personal dashboard</h3>
        <p>See your account details and activity as soon as you sign in.</p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
