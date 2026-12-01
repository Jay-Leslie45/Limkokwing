<?php
require_once __DIR__ . '/includes/auth.php';
redirect_if_logged_in();

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        try {
            $user = sb_find_user_by_email($email);

            // Same message whether the email or password is wrong
            $active = !$user || !array_key_exists('is_active', $user)
                || !in_array($user['is_active'], [false, 0, '0', 'false'], true);
            if ($user && $active && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true); // prevent session fixation
                $_SESSION['user_id'] = (string) $user['id'];

                $fields = ['last_login' => gmdate('c')];
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    $fields['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                }
                // Remember the previous login for the dashboard, then stamp this one
                $_SESSION['previous_login'] = $user['last_login'] ?? null;
                sb_update_user($user['id'], $fields);

                header('Location: dashboard.php');
                exit;
            }
            $error = 'Invalid email or password.';
        } catch (RuntimeException $ex) {
            error_log($ex->getMessage());
            $error = 'Something went wrong while logging in. Please try again.';
        }
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<section class="form-card">
    <h1>Log in</h1>
    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="login.php" novalidate>
        <?= csrf_field() ?>
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">

        <button type="submit" class="btn btn-block">Log in</button>
    </form>
    <p class="form-alt">New here? <a href="signup.php">Create an account</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
