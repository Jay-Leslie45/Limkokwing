<?php
require_once __DIR__ . '/includes/helpers.php';
require_admin();
$members = sb_get(USERS_TABLE, 'select=id,full_name,email,created_at,last_login,is_mentor,experience_level&order=created_at.asc');
$events = sb_get('web_events', 'select=id,title,starts_at&order=starts_at.asc');
$registrations = sb_get('web_event_registrations', 'select=id,event_id,user_id,status');
$resources = sb_get('web_resources', 'select=id,title,category&order=title.asc');
$progressRows = sb_get('web_resource_progress', 'select=id,user_id,resource_id,completed_at');
$threads = sb_get('web_forum_threads', 'select=id,user_id,created_at');
$posts = sb_get('web_forum_posts', 'select=id,user_id,created_at');
$mentorships = sb_get('web_mentorships', 'select=id,status');
$memberMap = [];
foreach ($members as $member) {
    $memberMap[(string) $member['id']] = $member;
}
$eventMap = [];
foreach ($events as $event) {
    $eventMap[(string) $event['id']] = $event;
}
$resourceMap = [];
foreach ($resources as $resource) {
    $resourceMap[(string) $resource['id']] = $resource;
}
$thirtyDaysAgo = strtotime('-30 days UTC');
$newThirty = 0;
$activeThirty = 0;
$mentorCount = 0;
$experiencedCount = 0;
foreach ($members as $member) {
    if (!empty($member['created_at']) && strtotime((string) $member['created_at']) >= $thirtyDaysAgo) {
        $newThirty++;
    }
    if (!empty($member['last_login']) && strtotime((string) $member['last_login']) >= $thirtyDaysAgo) {
        $activeThirty++;
    }
    if (!empty($member['is_mentor'])) {
        $mentorCount++;
    }
    if (!empty($member['experience_level']) && strtolower((string) $member['experience_level']) !== 'beginner') {
        $experiencedCount++;
    }
}
$pastRegistrations = array_filter($registrations, static function (array $registration) use ($eventMap): bool {
    $event = $eventMap[(string) ($registration['event_id'] ?? '')] ?? null;
    return $event && !empty($event['starts_at']) && strtotime((string) $event['starts_at']) < time()
        && strtolower((string) ($registration['status'] ?? 'registered')) !== 'cancelled';
});
$pastAttended = count(array_filter($pastRegistrations, static fn(array $row): bool => strtolower((string) ($row['status'] ?? '')) === 'attended'));
$attendanceRate = pct($pastAttended, count($pastRegistrations));
$averageCompleted = count($members) > 0 ? round(count($progressRows) / count($members), 1) : 0;
$topicData = [];
foreach ($resources as $resource) {
    $topic = (string) ($resource['category'] ?? 'Other');
    if ($topic === '') {
        $topic = 'Other';
    }
    $topicData[$topic] ??= ['total' => 0, 'completed' => 0];
    $topicData[$topic]['total']++;
}
foreach ($progressRows as $row) {
    $topic = (string) ($resourceMap[(string) ($row['resource_id'] ?? '')]['category'] ?? 'Other');
    if ($topic === '') {
        $topic = 'Other';
    }
    if (isset($topicData[$topic])) {
        $topicData[$topic]['completed']++;
    }
}
$eventRows = [];
foreach ($events as $event) {
    $eventRegs = array_values(array_filter($registrations, static fn(array $row): bool => (string) ($row['event_id'] ?? '') === (string) $event['id']));
    $cancelled = count(array_filter($eventRegs, static fn(array $row): bool => strtolower((string) ($row['status'] ?? '')) === 'cancelled'));
    $valid = count($eventRegs) - $cancelled;
    $attended = count(array_filter($eventRegs, static fn(array $row): bool => strtolower((string) ($row['status'] ?? '')) === 'attended'));
    $eventRows[] = ['event' => $event, 'registered' => $valid, 'attended' => $attended, 'cancelled' => $cancelled, 'rate' => pct($attended, $valid)];
}
$completionsByResource = [];
foreach ($progressRows as $row) {
    $key = (string) ($row['resource_id'] ?? '');
    $completionsByResource[$key] = ($completionsByResource[$key] ?? 0) + 1;
}
arsort($completionsByResource);
$mostCompleted = array_slice($completionsByResource, 0, 5, true);
$discussionCounts = [];
$replyCounts = [];
$contributorIds = [];
foreach ($threads as $thread) {
    $author = (string) ($thread['user_id'] ?? '');
    $discussionCounts[$author] = ($discussionCounts[$author] ?? 0) + 1;
    if (!empty($thread['created_at']) && strtotime((string) $thread['created_at']) >= $thirtyDaysAgo) {
        $contributorIds[$author] = true;
    }
}
foreach ($posts as $post) {
    $author = (string) ($post['user_id'] ?? '');
    $replyCounts[$author] = ($replyCounts[$author] ?? 0) + 1;
    if (!empty($post['created_at']) && strtotime((string) $post['created_at']) >= $thirtyDaysAgo) {
        $contributorIds[$author] = true;
    }
}
$mentorshipCounts = ['accepted' => 0, 'pending' => 0, 'declined' => 0, 'ended' => 0];
foreach ($mentorships as $mentorship) {
    $status = strtolower((string) ($mentorship['status'] ?? ''));
    if (isset($mentorshipCounts[$status])) {
        $mentorshipCounts[$status]++;
    }
}
$engagement = [];
foreach ($members as $member) {
    $id = (string) $member['id'];
    $attended = count(array_filter($registrations, static fn(array $row): bool => (string) ($row['user_id'] ?? '') === $id && strtolower((string) ($row['status'] ?? '')) === 'attended'));
    $completed = count(array_filter($progressRows, static fn(array $row): bool => (string) ($row['user_id'] ?? '') === $id));
    $score = 3 * $attended + $completed + 2 * ($discussionCounts[$id] ?? 0) + ($replyCounts[$id] ?? 0);
    if ($score > 0) {
        $engagement[] = ['member' => $member, 'score' => $score];
    }
}
usort($engagement, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
$weeks = [];
for ($week = 7; $week >= 0; $week--) {
    $start = strtotime('monday this week', strtotime('-' . $week . ' weeks'));
    $end = strtotime('+1 week', $start);
    $count = count(array_filter($members, static function (array $member) use ($start, $end): bool {
        $created = !empty($member['created_at']) ? strtotime((string) $member['created_at']) : 0;
        return $created >= $start && $created < $end;
    }));
    $weeks[] = ['label' => $week === 0 ? 'This week' : $week . ' wk ago', 'count' => $count];
}
$export = (string) ($_GET['export'] ?? '');
if ($export === 'members') {
    $rows = array_map(static fn(array $member): array => [$member['full_name'] ?? '', $member['email'] ?? '', $member['role'] ?? 'member', $member['created_at'] ?? '', $member['last_login'] ?? ''], $members);
    csv_download('members.csv', ['Name', 'Email', 'Role', 'Joined', 'Last login'], $rows);
}
if ($export === 'participation') {
    $rows = array_map(static fn(array $row): array => [$row['event']['title'] ?? '', $row['event']['starts_at'] ?? '', $row['registered'], $row['attended'], $row['cancelled'], $row['rate'] . '%'], $eventRows);
    csv_download('event-participation.csv', ['Event', 'Date', 'Registered', 'Attended', 'Cancelled', 'Attendance rate'], $rows);
}
if ($export === 'engagement') {
    $rows = array_map(static fn(array $row): array => [$row['member']['full_name'] ?? '', $row['member']['email'] ?? '', $row['score']], $engagement);
    csv_download('engagement.csv', ['Member', 'Email', 'Score'], $rows);
}
$pageTitle = 'Reports and analytics';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/admin_nav.php';
?>
<section class="page-head"><h1>Reports and analytics</h1><p class="muted">Member engagement and participation. Generated <?= e(gmdate('j M Y, H:i')) ?> UTC.</p></section>
<div class="button-row report-actions"><a class="btn" href="admin_reports.php?export=members">Download members (CSV)</a><a class="btn" href="admin_reports.php?export=participation">Download event participation (CSV)</a><a class="btn" href="admin_reports.php?export=engagement">Download engagement scores (CSV)</a><button class="btn btn-outline" type="button" onclick="window.print()">Print report</button></div>
<section class="stats">
    <div class="card stat"><span class="stat-label">Members</span><span class="stat-value"><?= count($members) ?></span></div>
    <div class="card stat"><span class="stat-label">New in 30 days</span><span class="stat-value"><?= $newThirty ?></span></div>
    <div class="card stat"><span class="stat-label">Active in 30 days</span><span class="stat-value"><?= $activeThirty ?> (<?= count($members) ? (int) round($activeThirty / count($members) * 100) : 0 ?>%)</span></div>
    <div class="card stat"><span class="stat-label">Mentors / experienced</span><span class="stat-value"><?= $mentorCount ?> / <?= $experiencedCount ?></span></div>
    <div class="card stat"><span class="stat-label">Event registrations</span><span class="stat-value"><?= count($registrations) ?></span></div>
    <div class="card stat"><span class="stat-label">Attendance rate (past events)</span><span class="stat-value"><?= $attendanceRate ?>%</span></div>
    <div class="card stat"><span class="stat-label">Resources completed</span><span class="stat-value"><?= count($progressRows) ?></span></div>
    <div class="card stat"><span class="stat-label">Avg completed per member</span><span class="stat-value"><?= e((string) $averageCompleted) ?></span></div>
</section>
<div class="reports-grid">
    <section class="card"><h2>New members per week</h2><?php foreach ($weeks as $week): ?><div class="report-bar-row"><span><?= e($week['label']) ?></span><div class="progress"><span class="progress-bar" style="width:<?= pct($week['count'], max(1, count($members))) ?>%"></span></div><strong><?= (int) $week['count'] ?></strong></div><?php endforeach; ?></section>
    <section class="card"><h2>Learning completion by topic</h2><p class="muted">Share of possible completions (resources in topic × members).</p><?php foreach ($topicData as $topic => $data): $percent = pct($data['completed'], $data['total'] * count($members)); ?><div class="report-bar-row"><span><?= e($topic) ?></span><div class="progress"><span class="progress-bar" style="width:<?= $percent ?>%"></span></div><strong><?= $percent ?>%</strong></div><?php endforeach; ?></section>
</div>
<section>
    <h2>Event participation</h2><div class="table-wrap"><table class="table"><thead><tr><th>Event</th><th>Date</th><th>Registered</th><th>Attended</th><th>Cancelled</th><th>Attendance</th></tr></thead><tbody>
    <?php foreach ($eventRows as $row): ?><tr><td><?= e($row['event']['title'] ?? '') ?></td><td><?= !empty($row['event']['starts_at']) ? e(date('j M Y', strtotime((string) $row['event']['starts_at']))) : '—' ?></td><td><?= (int) $row['registered'] ?></td><td><?= (int) $row['attended'] ?></td><td><?= (int) $row['cancelled'] ?></td><td><?= $row['registered'] ? (int) $row['rate'] . '%' : '—' ?></td></tr><?php endforeach; ?>
    <?php if (!$eventRows): ?><tr><td colspan="6">No events yet.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<div class="reports-grid">
    <section class="card"><h2>Most completed resources</h2><?php if (!$mostCompleted): ?><p class="muted">No completions yet.</p><?php else: ?><ol><?php foreach ($mostCompleted as $resourceId => $count): ?><li><?= e($resourceMap[$resourceId]['title'] ?? 'Resource') ?> (<?= (int) $count ?>)</li><?php endforeach; ?></ol><?php endif; ?></section>
    <section class="card"><h2>Community and mentorship</h2><table class="table"><tbody><tr><th>Discussions</th><td><?= count($threads) ?></td></tr><tr><th>Replies</th><td><?= count($posts) ?></td></tr><tr><th>Contributors in 30 days</th><td><?= count(array_filter(array_keys($contributorIds))) ?></td></tr><tr><th>Mentorships accepted</th><td><?= $mentorshipCounts['accepted'] ?></td></tr><tr><th>Mentorships pending</th><td><?= $mentorshipCounts['pending'] ?></td></tr><tr><th>Mentorships declined</th><td><?= $mentorshipCounts['declined'] ?></td></tr></tbody></table></section>
</div>
<section>
    <h2>Most engaged members</h2><p class="muted">Score = 3 per event attended + 1 per resource completed + 2 per discussion + 1 per reply.</p>
    <div class="table-wrap"><table class="table"><thead><tr><th>Member</th><th>Score</th></tr></thead><tbody><?php foreach (array_slice($engagement, 0, 10) as $row): ?><tr><td><?= e($row['member']['full_name'] ?? '') ?></td><td><?= (int) $row['score'] ?></td></tr><?php endforeach; ?><?php if (!$engagement): ?><tr><td colspan="2">No activity recorded yet.</td></tr><?php endif; ?></tbody></table></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
