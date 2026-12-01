<?php
require_once __DIR__ . '/includes/helpers.php';
require_admin();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        try {
            $action = (string) ($_POST['action'] ?? 'save');
            $id = (string) ($_POST['resource_id'] ?? '');
            if ($action === 'delete') {
                if ($id === '') {
                    throw new RuntimeException('Resource not found.');
                }
                sb_remove('web_resource_progress', 'resource_id=eq.' . rawurlencode($id));
                sb_remove('web_resources', 'id=eq.' . rawurlencode($id));
                flash('success', 'Resource deleted.');
                header('Location: admin_resources.php');
                exit;
            }
            $title = trim((string) ($_POST['title'] ?? ''));
            $url = trim((string) ($_POST['url'] ?? ''));
            if ($title === '' || mb_strlen($title) > 160) {
                throw new RuntimeException('A title of up to 160 characters is required.');
            }
            if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url))) {
                throw new RuntimeException('Enter a valid HTTP or HTTPS resource URL.');
            }
            $fields = [
                'title' => $title,
                'description' => trim((string) ($_POST['description'] ?? '')),
                'url' => $url,
                'category' => trim((string) ($_POST['category'] ?? '')),
                'type' => trim((string) ($_POST['type'] ?? 'Tutorial')),
            ];
            if ($id !== '') {
                sb_patch('web_resources', 'id=eq.' . rawurlencode($id), $fields);
                flash('success', 'Resource updated.');
            } else {
                sb_insert('web_resources', $fields);
                flash('success', 'Resource added.');
            }
            header('Location: admin_resources.php');
            exit;
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
}
$resources = sb_get('web_resources', 'order=title.asc');
$editId = (string) ($_GET['edit'] ?? '');
$editResource = $editId !== '' ? sb_one('web_resources', 'id=eq.' . rawurlencode($editId) . '&select=*&limit=1') : null;
$pageTitle = 'Manage resources';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/admin_nav.php';
?>
<section class="page-head"><h1>Resources</h1><p class="muted">Maintain the learning library and track completions.</p></section>
<?php foreach ($errors as $error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<section class="card">
    <h2><?= $editResource ? 'Edit resource' : 'Add resource' ?></h2>
    <form method="post" action="admin_resources.php">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><?php if ($editResource): ?><input type="hidden" name="resource_id" value="<?= e((string) $editResource['id']) ?>"><?php endif; ?>
        <label for="title">Title</label><input id="title" name="title" type="text" maxlength="160" value="<?= e($editResource['title'] ?? '') ?>" required>
        <label for="description">Description</label><textarea id="description" name="description" rows="4"><?= e($editResource['description'] ?? '') ?></textarea>
        <label for="url">Resource URL</label><input id="url" name="url" type="url" value="<?= e($editResource['url'] ?? '') ?>">
        <label for="category">Topic</label><input id="category" name="category" type="text" value="<?= e($editResource['category'] ?? '') ?>">
        <label for="type">Type</label><input id="type" name="type" type="text" value="<?= e($editResource['type'] ?? 'Tutorial') ?>">
        <button class="btn" type="submit"><?= $editResource ? 'Save resource' : 'Add resource' ?></button><?php if ($editResource): ?> <a class="btn btn-outline" href="admin_resources.php">Cancel</a><?php endif; ?>
    </form>
</section>
<section>
    <h2>Resource library</h2>
    <div class="table-wrap"><table class="table"><thead><tr><th>Title</th><th>Topic</th><th>Type</th><th>Completions</th><th>Actions</th></tr></thead><tbody>
    <?php if (!$resources): ?><tr><td colspan="5">No resources added.</td></tr><?php endif; ?>
    <?php foreach ($resources as $resource): $count = count(sb_get('web_resource_progress', 'resource_id=eq.' . rawurlencode((string) $resource['id']) . '&select=id')); ?>
        <tr><td><?= e($resource['title'] ?? '') ?></td><td><?= e($resource['category'] ?? '') ?></td><td><?= e($resource['type'] ?? '') ?></td><td><?= $count ?></td><td><div class="button-row"><a class="btn btn-outline" href="admin_resources.php?edit=<?= e((string) $resource['id']) ?>">Edit</a><form method="post" action="admin_resources.php" onsubmit="return confirm('Delete this resource and its completion records?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="resource_id" value="<?= e((string) $resource['id']) ?>"><button class="btn btn-outline" type="submit">Delete</button></form></div></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
