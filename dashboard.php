<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();

$user = current_user();
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', (string) ($user['full_name'] ?? 'Member'))[0];
$daysMember = max(0, (int) floor((time() - strtotime((string) ($user['created_at'] ?? 'now'))) / 86400));
$previous = $_SESSION['previous_login'] ?? null;
$stats = member_stats($user['id']);
$now = rawurlencode(gmdate('c'));
$upcomingEvents = sb_get('web_events', 'starts_at=gte.' . $now . '&order=starts_at.asc&limit=3');
$resources = sb_get('web_resources', 'order=title.asc');
$completedRows = sb_get('web_resource_progress', 'user_id=eq.' . rawurlencode((string) $user['id']) . '&select=*');
$completedIds = [];
foreach ($completedRows as $row) {
    $completedIds[(string) ($row['resource_id'] ?? '')] = true;
}
$interestWords = array_filter(array_map('trim', explode(',', (string) ($user['interests'] ?? ''))));
usort($resources, static function (array $left, array $right) use ($interestWords): int {
    $score = static function (array $resource) use ($interestWords): int {
        foreach ($interestWords as $interest) {
            if ($interest !== '' && stripos((string) ($resource['category'] ?? ''), $interest) !== false) {
                return 0;
            }
        }
        return 1;
    };
    return $score($left) <=> $score($right);
});
$recommended = array_slice($resources, 0, 3);
$recentRegistrations = sb_get('web_event_registrations', 'user_id=eq.' . rawurlencode((string) $user['id']) . '&order=created_at.desc&limit=5');
$recentProgress = sb_get('web_resource_progress', 'user_id=eq.' . rawurlencode((string) $user['id']) . '&order=completed_at.desc&limit=5');
$recentActivity = [];
foreach ($recentRegistrations as $row) {
    $recentActivity[] = ['date' => $row['created_at'] ?? '', 'label' => 'Registered for an event'];
}
foreach ($recentProgress as $row) {
    $recentActivity[] = ['date' => $row['completed_at'] ?? '', 'label' => 'Completed a learning resource'];
}
usort($recentActivity, static fn(array $a, array $b): int => strcmp((string) $b['date'], (string) $a['date']));
$recentActivity = array_slice($recentActivity, 0, 5);

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="dashboard-head">
    <h1><?= e($greeting) ?>, <?= e($firstName) ?>!</h1>
    <p>Here is your personalised summary of resources, events and training progress.</p>
</section>
<?php if (empty($user['interests'])): ?><div class="alert alert-success">Tell us what you are interested in so we can recommend the right resources and events. <a href="profile.php">Update your profile</a>.</div><?php endif; ?>

<section class="stats">
    <div class="card stat"><span class="stat-label">Member since</span><span class="stat-value"><?= e(date('j M Y', strtotime((string) $user['created_at']))) ?></span></div>
    <div class="card stat"><span class="stat-label">Days as a member</span><span class="stat-value"><?= $daysMember ?></span></div>
    <div class="card stat"><span class="stat-label">Last login</span><span class="stat-value"><?= $previous ? e(date('j M Y, H:i', strtotime((string) $previous))) . ' UTC' : 'This is your first login' ?></span></div>
    <div class="card stat"><span class="stat-label">Email</span><span class="stat-value"><?= e($user['email'] ?? '') ?></span></div>
</section>

<section class="card">
    <h2>Your training progress</h2>
    <p><strong><?= (int) $stats['resources_completed'] ?> of <?= (int) $stats['resources_total'] ?></strong> learning materials completed (<?= (int) $stats['completion_percent'] ?>%)</p>
    <?= progress_bar((int) $stats['resources_completed'], (int) $stats['resources_total'], 'Training progress') ?>
    <p class="muted"><?= (int) $stats['events_attended'] ?> events attended · <?= (int) $stats['upcoming_registrations'] ?> upcoming registrations</p>
</section>

<div class="dashboard-columns">
    <section>
        <h2>Upcoming events</h2>
        <?php if (!$upcomingEvents): ?><p class="muted">No upcoming events.</p><?php else: ?>
            <?php foreach ($upcomingEvents as $event): ?><article class="card compact-card"><h3><?= e($event['title'] ?? 'Event') ?></h3><p class="muted"><?= !empty($event['starts_at']) ? e(date('j M Y, H:i', strtotime((string) $event['starts_at'])) . ' UTC') : 'Date to be announced' ?><?php if (!empty($event['location'])): ?> · <?= e($event['location']) ?><?php endif; ?></p><a class="btn" href="events.php">View events</a></article><?php endforeach; ?>
        <?php endif; ?>
        <a href="events.php">See all events</a>
    </section>
    <section>
        <h2>Recommended for you</h2>
        <?php if (!$recommended): ?><p class="muted">No resources available yet.</p><?php else: ?>
            <?php foreach ($recommended as $resource): ?><article class="card compact-card"><h3><?= e($resource['title'] ?? 'Resource') ?></h3><p><?= e(mb_strimwidth((string) ($resource['description'] ?? ''), 0, 140, '...')) ?></p><p><?php if (!empty($resource['type'])): ?><?= badge((string) $resource['type']) ?><?php endif; ?> <?php if (!empty($resource['category'])): ?><?= badge((string) $resource['category']) ?><?php endif; ?></p><div class="button-row"><?php if (!empty($resource['url']) && preg_match('#^https?://#i', (string) $resource['url'])): ?><a class="btn" href="<?= e($resource['url']) ?>" target="_blank" rel="noopener noreferrer">Open</a><?php endif; ?><a class="btn btn-outline" href="resources.php">Browse resources</a></div></article><?php endforeach; ?>
        <?php endif; ?>
        <a href="resources.php">Browse the library</a>
    </section>
</div>

<section class="card" style="margin-top:24px">
    <h2>Your recent activity</h2>
    <?php if (!$recentActivity): ?><p class="muted">Nothing yet. Register for an event or complete a resource to get started.</p><?php else: ?>
        <ul><?php foreach ($recentActivity as $activity): ?><li><?= e($activity['label']) ?><?= $activity['date'] ? ' · ' . e(date('j M Y', strtotime((string) $activity['date']))) : '' ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
</section>
<p class="button-row"><a class="btn btn-outline" href="profile.php">My profile</a><a class="btn btn-outline" href="forum.php">Community forum</a><a class="btn btn-outline" href="logout.php">Log out</a></p>
<?php require __DIR__ . '/includes/footer.php'; ?>
