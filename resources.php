<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();
$user = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        try {
            $resourceId = (string) ($_POST['resource_id'] ?? '');
            $resource = sb_one('web_resources', 'id=eq.' . rawurlencode($resourceId) . '&select=id&limit=1');
            if (!$resource) {
                throw new RuntimeException('Resource not found.');
            }
            $filter = 'user_id=eq.' . rawurlencode((string) $user['id']) . '&resource_id=eq.' . rawurlencode($resourceId);
            $progress = sb_one('web_resource_progress', $filter . '&select=*&limit=1');
            if (($_POST['action'] ?? '') === 'undo') {
                if ($progress) {
                    sb_remove('web_resource_progress', $filter);
                }
                flash('success', 'Completion status removed.');
            } else {
                if (!$progress) {
                    sb_insert('web_resource_progress', [
                        'user_id' => (string) $user['id'],
                        'resource_id' => $resourceId,
                        'completed_at' => gmdate('c'),
                    ]);
                }
                flash('success', 'Resource marked completed.');
            }
            $back = (string) ($_POST['back'] ?? 'resources.php');
            if (!str_starts_with($back, 'resources.php') || str_contains($back, '://') || str_contains($back, "\n")) {
                $back = 'resources.php';
            }
            header('Location: ' . $back);
            exit;
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$allResources = sb_get('web_resources', 'order=title.asc');
$progressRows = sb_get('web_resource_progress', 'user_id=eq.' . rawurlencode((string) $user['id']) . '&select=*');
$completedIds = [];
foreach ($progressRows as $row) {
    $completedIds[(string) ($row['resource_id'] ?? '')] = true;
}
$categories = [];
$resources = [];
foreach ($allResources as $resource) {
    $resourceCategory = (string) ($resource['category'] ?? '');
    if ($resourceCategory !== '') {
        $categories[$resourceCategory] = true;
    }
    if ($category !== '' && $resourceCategory !== $category) {
        continue;
    }
    if ($search !== '' && stripos((string) ($resource['title'] ?? '') . ' ' . (string) ($resource['description'] ?? ''), $search) === false) {
        continue;
    }
    $resources[] = $resource;
}
$back = 'resources.php' . ($_SERVER['QUERY_STRING'] ?? '' ? '?' . $_SERVER['QUERY_STRING'] : '');

$pageTitle = 'Resources';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head"><h1>Learning resources</h1><p class="muted">Browse resources and track your progress.</p></section>
<?php foreach ($errors as $error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<form class="filters" method="get" action="resources.php">
    <div><label for="q">Search</label><input type="text" id="q" name="q" value="<?= e($search) ?>"></div>
    <div><label for="category">Topic</label><select id="category" name="category"><option value="">All topics</option><?php foreach (array_keys($categories) as $topic): ?><option value="<?= e($topic) ?>"<?= $category === $topic ? ' selected' : '' ?>><?= e($topic) ?></option><?php endforeach; ?></select></div>
    <button class="btn" type="submit">Filter</button>
</form>
<?php if (!$resources): ?><p class="muted">No matching resources found.</p><?php else: ?>
<div class="grid-cards">
    <?php foreach ($resources as $resource): $done = isset($completedIds[(string) $resource['id']]); ?>
        <article class="card">
            <h2><?= e($resource['title'] ?? 'Untitled resource') ?></h2>
            <?php if (!empty($resource['description'])): ?><p><?= nl2br(e($resource['description'])) ?></p><?php endif; ?>
            <p><?php if (!empty($resource['type'])): ?><?= badge((string) $resource['type']) ?><?php endif; ?><?php if (!empty($resource['category'])): ?> <?= badge((string) $resource['category']) ?><?php endif; ?><?php if ($done): ?> <?= badge('Completed', 'success') ?><?php endif; ?></p>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <?php if (!empty($resource['url']) && preg_match('#^https?://#i', (string) $resource['url'])): ?><a class="btn" href="<?= e($resource['url']) ?>" target="_blank" rel="noopener noreferrer">Open</a><?php endif; ?>
                <form method="post" action="resources.php">
                    <?= csrf_field() ?><input type="hidden" name="resource_id" value="<?= e((string) $resource['id']) ?>"><input type="hidden" name="back" value="<?= e($back) ?>"><input type="hidden" name="action" value="<?= $done ? 'undo' : 'complete' ?>">
                    <button class="btn btn-outline" type="submit"><?= $done ? 'Undo' : 'Mark completed' ?></button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
