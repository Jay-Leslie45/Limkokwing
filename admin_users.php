<?php
require_once __DIR__ . '/includes/helpers.php';
require_admin();
$admin = current_user();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        try {
            $id = (string) ($_POST['user_id'] ?? '');
            $member = sb_find_user_by_id($id);
            if (!$member) {
                throw new RuntimeException('Member not found.');
            }
            $action = (string) ($_POST['action'] ?? '');
            if ($id === (string) $admin['id'] && in_array($action, ['toggle_active', 'toggle_role', 'delete'], true)) {
                throw new RuntimeException('You cannot disable, demote, or delete your own administrator account.');
            }
            if ($action === 'toggle_active') {
                $active = !array_key_exists('is_active', $member) || (bool) $member['is_active'];
                sb_update_user($id, ['is_active' => !$active]);
                flash('success', $active ? 'Member deactivated.' : 'Member activated.');
            } elseif ($action === 'toggle_role') {
                $role = strtolower((string) ($member['role'] ?? 'member')) === 'admin' ? 'member' : 'admin';
                sb_update_user($id, ['role' => $role]);
                flash('success', 'Member role updated.');
            } elseif ($action === 'delete') {
                delete_avatar_file($member['avatar_path'] ?? null);
                sb_remove(USERS_TABLE, 'id=eq.' . rawurlencode($id));
                flash('success', 'Member deleted.');
            } else {
                throw new RuntimeException('Invalid member action.');
            }
            header('Location: admin_users.php' . (!empty($_GET['q']) ? '?q=' . rawurlencode((string) $_GET['q']) : ''));
            exit;
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
}
$query = trim((string) ($_GET['q'] ?? ''));
$members = sb_get(USERS_TABLE, 'select=id,full_name,email,created_at,role,is_active,avatar_path&order=full_name.asc');
if ($query !== '') {
    $members = array_values(array_filter($members, static function (array $member) use ($query): bool {
        return stripos((string) ($member['full_name'] ?? '') . ' ' . (string) ($member['email'] ?? ''), $query) !== false;
    }));
}
$pageTitle = 'Manage users';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/admin_nav.php';
?>
<section class="page-head"><h1>Users</h1><p class="muted">Search accounts and manage access.</p></section>
<?php foreach ($errors as $error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<form class="filters" method="get" action="admin_users.php"><div><label for="q">Search name or email</label><input id="q" name="q" type="search" value="<?= e($query) ?>"></div><button class="btn" type="submit">Search</button></form>
<div class="table-wrap"><table class="table"><thead><tr><th>Member</th><th>Email</th><th>Joined</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if (!$members): ?><tr><td colspan="6">No matching members.</td></tr><?php endif; ?>
<?php foreach ($members as $member): $active = !array_key_exists('is_active', $member) || (bool) $member['is_active']; $role = (string) ($member['role'] ?? 'member'); ?>
<tr>
    <td><a href="profile.php?id=<?= e((string) $member['id']) ?>"><?= e($member['full_name'] ?? 'Member') ?></a></td><td><?= e($member['email'] ?? '') ?></td><td><?= !empty($member['created_at']) ? e(date('j M Y', strtotime((string) $member['created_at']))) : '—' ?></td><td><?= e(ucfirst($role)) ?></td><td><?= $active ? badge('Active', 'success') : badge('Inactive', 'danger') ?></td>
    <td><div class="button-row">
        <form method="post" action="admin_users.php<?= $query !== '' ? '?q=' . rawurlencode($query) : '' ?>"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= e((string) $member['id']) ?>"><input type="hidden" name="action" value="toggle_active"><button class="btn btn-outline" type="submit"><?= $active ? 'Deactivate' : 'Activate' ?></button></form>
        <form method="post" action="admin_users.php<?= $query !== '' ? '?q=' . rawurlencode($query) : '' ?>"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= e((string) $member['id']) ?>"><input type="hidden" name="action" value="toggle_role"><button class="btn btn-outline" type="submit"><?= $role === 'admin' ? 'Make member' : 'Make admin' ?></button></form>
        <form method="post" action="admin_users.php<?= $query !== '' ? '?q=' . rawurlencode($query) : '' ?>" onsubmit="return confirm('Delete this member account?')"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= e((string) $member['id']) ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-outline" type="submit">Delete</button></form>
    </div></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
