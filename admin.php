<?php
require_once __DIR__ . '/includes/helpers.php';
require_admin();
$members = sb_get(USERS_TABLE, 'select=id,full_name,email,created_at,role,is_active&order=created_at.desc');
$events = sb_get('web_events', 'select=id,title,starts_at');
$resources = sb_get('web_resources', 'select=id,title');
$registrations = sb_get('web_event_registrations', 'select=id,status');
$progress = sb_get('web_resource_progress', 'select=id,completed_at');
$activeMembers = count(array_filter($members, static fn(array $member): bool => !array_key_exists('is_active', $member) || (bool) $member['is_active']));
$pageTitle = 'Admin overview';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/admin_nav.php';
?>
<section class="page-head"><h1>Administration</h1><p class="muted">Manage members, events, resources and community activity.</p></section>
<section class="stats">
    <div class="card stat"><span class="stat-label">Members</span><span class="stat-value"><?= count($members) ?></span></div>
    <div class="card stat"><span class="stat-label">Active members</span><span class="stat-value"><?= $activeMembers ?></span></div>
    <div class="card stat"><span class="stat-label">Events</span><span class="stat-value"><?= count($events) ?></span></div>
    <div class="card stat"><span class="stat-label">Resources</span><span class="stat-value"><?= count($resources) ?></span></div>
    <div class="card stat"><span class="stat-label">Event registrations</span><span class="stat-value"><?= count($registrations) ?></span></div>
    <div class="card stat"><span class="stat-label">Resource completions</span><span class="stat-value"><?= count($progress) ?></span></div>
</section>
<section class="card">
    <h2>Recent members</h2>
    <?php if (!$members): ?><p class="muted">No member accounts yet.</p><?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Email</th><th>Joined</th><th>Status</th></tr></thead><tbody>
        <?php foreach (array_slice($members, 0, 8) as $member): ?><tr><td><?= e($member['full_name'] ?? '') ?></td><td><?= e($member['email'] ?? '') ?></td><td><?= !empty($member['created_at']) ? e(date('j M Y', strtotime((string) $member['created_at']))) : '—' ?></td><td><?= !array_key_exists('is_active', $member) || $member['is_active'] ? badge('Active', 'success') : badge('Inactive', 'danger') ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
