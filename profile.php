<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();
$viewer = current_user();
$targetId = (string) ($_GET['id'] ?? $viewer['id']);
$isOwner = $targetId === (string) $viewer['id'];
$user = $isOwner ? $viewer : sb_find_user_by_id($targetId);
if (!$user) {
    http_response_code(404);
    exit('Member not found');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif (!$isOwner) {
        http_response_code(403);
        exit('Forbidden');
    } else {
        try {
            if (($_POST['action'] ?? '') === 'remove_avatar') {
                delete_avatar_file($user['avatar_path'] ?? null);
                sb_update_user($user['id'], ['avatar_path' => null]);
            } else {
                $name = trim((string) ($_POST['full_name'] ?? ''));
                $bio = trim((string) ($_POST['bio'] ?? ''));
                $interests = trim((string) ($_POST['interests'] ?? ''));
                $experience = trim((string) ($_POST['experience_level'] ?? ''));
                if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
                    throw new RuntimeException('Name must be between 2 and 100 characters.');
                }
                if (mb_strlen($bio) > 2000 || mb_strlen($interests) > 1000) {
                    throw new RuntimeException('Bio or interests are too long.');
                }
                if (!in_array($experience, ['', 'Beginner', 'Intermediate', 'Advanced'], true)) {
                    throw new RuntimeException('Choose a valid experience level.');
                }
                $avatarPath = $user['avatar_path'] ?? null;
                if (isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $avatarPath = save_avatar($_FILES['avatar'], $avatarPath);
                }
                sb_update_user($user['id'], [
                    'full_name' => $name,
                    'bio' => $bio,
                    'interests' => $interests,
                    'experience_level' => $experience,
                    'is_mentor' => isset($_POST['is_mentor']),
                    'avatar_path' => $avatarPath,
                ]);
            }
            flash('success', 'Profile updated.');
            header('Location: profile.php');
            exit;
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
}

$stats = member_stats($user['id']);
$pageTitle = $isOwner ? 'My profile' : 'Member profile';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <h1><?= e($pageTitle) ?></h1>
    <p class="muted"><?= e($user['full_name']) ?></p>
</section>
<?php foreach ($errors as $error): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endforeach; ?>
<section class="card">
    <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap">
        <?php if (!empty($user['avatar_path']) && str_starts_with((string) $user['avatar_path'], 'uploads/avatars/')): ?>
            <img class="avatar avatar-lg" src="<?= e($user['avatar_path']) ?>" alt="Profile photo">
        <?php else: ?>
            <span class="avatar avatar-lg avatar-initials" aria-hidden="true"><?= e(strtoupper(substr((string) $user['full_name'], 0, 1))) ?></span>
        <?php endif; ?>
        <div>
            <h2><?= e($user['full_name']) ?></h2>
            <p class="muted"><?= e($user['experience_level'] ?? 'Experience not set') ?><?= !empty($user['is_mentor']) ? ' · Mentor' : '' ?></p>
        </div>
    </div>
    <h3>About</h3>
    <p><?= nl2br(e($user['bio'] ?? 'No bio added yet.')) ?></p>
    <h3>Interests</h3>
    <p><?= nl2br(e($user['interests'] ?? 'No interests added yet.')) ?></p>
</section>
<section class="stats">
    <div class="card stat"><span class="stat-label">Events registered</span><span class="stat-value"><?= (int) $stats['events_registered'] ?></span></div>
    <div class="card stat"><span class="stat-label">Events attended</span><span class="stat-value"><?= (int) $stats['events_attended'] ?></span></div>
    <div class="card stat"><span class="stat-label">Resources completed</span><span class="stat-value"><?= (int) $stats['resources_completed'] ?> / <?= (int) $stats['resources_total'] ?></span></div>
</section>
<?php if ($isOwner): ?>
<section class="card">
    <h2>Edit profile</h2>
    <form method="post" action="profile.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label for="full_name">Name</label>
        <input type="text" id="full_name" name="full_name" maxlength="100" value="<?= e($user['full_name']) ?>" required>
        <label for="bio">Bio</label>
        <textarea id="bio" name="bio" maxlength="2000" rows="4"><?= e($user['bio'] ?? '') ?></textarea>
        <label for="interests">Interests</label>
        <textarea id="interests" name="interests" maxlength="1000" rows="3"><?= e($user['interests'] ?? '') ?></textarea>
        <label for="experience_level">Experience level</label>
        <select id="experience_level" name="experience_level">
            <?php foreach (['' => 'Choose one', 'Beginner' => 'Beginner', 'Intermediate' => 'Intermediate', 'Advanced' => 'Advanced'] as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= ($user['experience_level'] ?? '') === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <label><input type="checkbox" name="is_mentor" value="1"<?= !empty($user['is_mentor']) ? ' checked' : '' ?>> Available as a mentor</label>
        <label for="avatar">Profile photo</label>
        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp">
        <button class="btn" type="submit">Save profile</button>
    </form>
    <?php if (!empty($user['avatar_path'])): ?>
        <form method="post" action="profile.php" style="margin-top:12px">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove_avatar">
            <button class="btn btn-outline" type="submit">Remove photo</button>
        </form>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
