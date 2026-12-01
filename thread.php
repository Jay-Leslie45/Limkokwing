<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();
$user = current_user();
$threadId = (string) ($_GET['id'] ?? $_POST['thread_id'] ?? '');
$thread = sb_one('web_forum_threads', 'id=eq.' . rawurlencode($threadId) . '&select=*&limit=1');
if (!$thread) {
    http_response_code(404);
    exit('Discussion not found');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $action = (string) ($_POST['action'] ?? 'reply');
        $isAuthor = (string) ($thread['user_id'] ?? '') === (string) $user['id'];
        try {
            if ($action === 'delete_thread') {
                if (!$isAuthor && !is_admin()) {
                    http_response_code(403);
                    exit('Forbidden');
                }
                sb_remove('web_forum_posts', 'thread_id=eq.' . rawurlencode($threadId));
                sb_remove('web_forum_threads', 'id=eq.' . rawurlencode($threadId));
                flash('success', 'Discussion deleted.');
                header('Location: forum.php');
                exit;
            }
            if ($action === 'delete_reply') {
                $postId = (string) ($_POST['post_id'] ?? '');
                $post = sb_one('web_forum_posts', 'id=eq.' . rawurlencode($postId) . '&thread_id=eq.' . rawurlencode($threadId) . '&select=*&limit=1');
                if (!$post) {
                    throw new RuntimeException('Reply not found.');
                }
                if ((string) ($post['user_id'] ?? '') !== (string) $user['id'] && !is_admin()) {
                    http_response_code(403);
                    exit('Forbidden');
                }
                sb_remove('web_forum_posts', 'id=eq.' . rawurlencode($postId) . '&thread_id=eq.' . rawurlencode($threadId));
                flash('success', 'Reply deleted.');
                header('Location: thread.php?id=' . rawurlencode($threadId));
                exit;
            }
            $body = trim((string) ($_POST['body'] ?? ''));
            if (mb_strlen($body) < 1 || mb_strlen($body) > 10000) {
                throw new RuntimeException('Reply must be between 1 and 10,000 characters.');
            }
            sb_insert('web_forum_posts', [
                'thread_id' => $threadId,
                'user_id' => (string) $user['id'],
                'body' => $body,
            ]);
            flash('success', 'Reply posted.');
            header('Location: thread.php?id=' . rawurlencode($threadId));
            exit;
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
}

$posts = sb_get('web_forum_posts', 'thread_id=eq.' . rawurlencode($threadId) . '&order=created_at.asc');
$users = sb_get(USERS_TABLE, 'select=id,full_name,avatar_path');
$userMap = [];
foreach ($users as $member) {
    $userMap[(string) $member['id']] = $member;
}
$threadAuthorId = (string) ($thread['user_id'] ?? '');
$pageTitle = (string) ($thread['title'] ?? 'Discussion');
require __DIR__ . '/includes/header.php';
?>
<section class="page-head"><p><a href="forum.php">Community forum</a></p><h1><?= e($thread['title'] ?? 'Discussion') ?></h1><p class="muted">By <?= e($userMap[$threadAuthorId]['full_name'] ?? 'Member') ?> · <?= !empty($thread['created_at']) ? e(date('j M Y, H:i', strtotime((string) $thread['created_at'])) . ' UTC') : '' ?></p></section>
<?php foreach ($errors as $error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<article class="card post"><p><?= nl2br(e($thread['body'] ?? '')) ?></p></article>
<?php if ($threadAuthorId === (string) $user['id'] || is_admin()): ?>
<form method="post" action="thread.php?id=<?= e($threadId) ?>" style="margin:12px 0">
    <?= csrf_field() ?><input type="hidden" name="thread_id" value="<?= e($threadId) ?>"><input type="hidden" name="action" value="delete_thread"><button class="btn btn-outline" type="submit">Delete discussion</button>
</form>
<?php endif; ?>
<section>
    <h2>Replies (<?= count($posts) ?>)</h2>
    <?php if (!$posts): ?><p class="muted">No replies yet.</p><?php endif; ?>
    <?php foreach ($posts as $post): $authorId = (string) ($post['user_id'] ?? ''); ?>
        <article class="post">
            <p><strong><?= e($userMap[$authorId]['full_name'] ?? 'Member') ?></strong> <span class="muted"><?= !empty($post['created_at']) ? e(date('j M Y, H:i', strtotime((string) $post['created_at'])) . ' UTC') : '' ?></span></p>
            <p><?= nl2br(e($post['body'] ?? '')) ?></p>
            <?php if ($authorId === (string) $user['id'] || is_admin()): ?>
                <form method="post" action="thread.php?id=<?= e($threadId) ?>">
                    <?= csrf_field() ?><input type="hidden" name="thread_id" value="<?= e($threadId) ?>"><input type="hidden" name="post_id" value="<?= e((string) $post['id']) ?>"><input type="hidden" name="action" value="delete_reply"><button class="btn btn-outline" type="submit">Delete reply</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<section class="card">
    <h2>Write a reply</h2>
    <form method="post" action="thread.php?id=<?= e($threadId) ?>">
        <?= csrf_field() ?><input type="hidden" name="thread_id" value="<?= e($threadId) ?>">
        <label for="body">Reply</label><textarea id="body" name="body" rows="4" maxlength="10000" required></textarea>
        <button class="btn" type="submit">Post reply</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
