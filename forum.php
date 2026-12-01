<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();
$user = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $title = trim((string) ($_POST['title'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));
        if (mb_strlen($title) < 3 || mb_strlen($title) > 160 || mb_strlen($body) < 3 || mb_strlen($body) > 10000) {
            $errors[] = 'Enter a title and post between 3 and 10,000 characters.';
        } else {
            try {
                $thread = sb_insert('web_forum_threads', [
                    'title' => $title,
                    'body' => $body,
                    'user_id' => (string) $user['id'],
                ]);
                if (!$thread || empty($thread['id'])) {
                    throw new RuntimeException('Could not create the discussion.');
                }
                header('Location: thread.php?id=' . rawurlencode((string) $thread['id']));
                exit;
            } catch (RuntimeException $error) {
                $errors[] = $error->getMessage();
            }
        }
    }
}

$threads = sb_get('web_forum_threads', 'order=created_at.desc');
$users = sb_get(USERS_TABLE, 'select=id,full_name');
$userNames = [];
foreach ($users as $member) {
    $userNames[(string) $member['id']] = (string) ($member['full_name'] ?? 'Member');
}
$pageTitle = 'Community forum';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head"><h1>Community forum</h1><p class="muted">Ask questions and share what you are learning.</p></section>
<?php foreach ($errors as $error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<section class="card">
    <h2>Start a discussion</h2>
    <form method="post" action="forum.php">
        <?= csrf_field() ?>
        <label for="title">Title</label><input type="text" id="title" name="title" maxlength="160" required>
        <label for="body">Message</label><textarea id="body" name="body" rows="4" maxlength="10000" required></textarea>
        <button class="btn" type="submit">Post discussion</button>
    </form>
</section>
<section>
    <h2>Recent discussions</h2>
    <?php if (!$threads): ?><p class="muted">No discussions yet. Start the first one.</p><?php else: ?>
        <?php foreach ($threads as $thread): ?>
            <article class="thread-row">
                <h3><a href="thread.php?id=<?= e((string) $thread['id']) ?>"><?= e($thread['title'] ?? 'Untitled discussion') ?></a></h3>
                <p class="muted">By <?= e($userNames[(string) ($thread['user_id'] ?? '')] ?? 'Member') ?> · <?= !empty($thread['created_at']) ? e(date('j M Y, H:i', strtotime((string) $thread['created_at'])) . ' UTC') : 'Recently' ?></p>
                <?php if (!empty($thread['body'])): ?><p><?= e(mb_strimwidth((string) $thread['body'], 0, 240, '...')) ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
