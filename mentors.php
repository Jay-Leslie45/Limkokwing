<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();
$user = current_user();
$userId = (string) $user['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        try {
            $action = (string) ($_POST['action'] ?? '');
            if ($action === 'request') {
                $mentorId = (string) ($_POST['mentor_id'] ?? '');
                if ($mentorId === $userId) {
                    throw new RuntimeException('You cannot request yourself as a mentor.');
                }
                $mentor = sb_one(USERS_TABLE, 'id=eq.' . rawurlencode($mentorId) . '&select=id,is_mentor,is_active&limit=1');
                if (!$mentor || empty($mentor['is_mentor']) || (array_key_exists('is_active', $mentor) && !$mentor['is_active'])) {
                    throw new RuntimeException('This mentor is not available.');
                }
                $existing = sb_one('web_mentorships', 'mentor_id=eq.' . rawurlencode($mentorId) . '&mentee_id=eq.' . rawurlencode($userId) . '&select=*&limit=1');
                if ($existing && in_array(strtolower((string) $existing['status']), ['pending', 'accepted'], true)) {
                    throw new RuntimeException('You already have an active request or connection with this mentor.');
                }
                if ($existing) {
                    sb_patch('web_mentorships', 'id=eq.' . rawurlencode((string) $existing['id']), ['status' => 'pending']);
                } else {
                    sb_insert('web_mentorships', ['mentor_id' => $mentorId, 'mentee_id' => $userId, 'status' => 'pending']);
                }
                flash('success', 'Mentorship request sent.');
            } else {
                $requestId = (string) ($_POST['request_id'] ?? '');
                $request = sb_one('web_mentorships', 'id=eq.' . rawurlencode($requestId) . '&select=*&limit=1');
                if (!$request) {
                    throw new RuntimeException('Mentorship record not found.');
                }
                $status = (string) ($request['status'] ?? '');
                if (in_array($action, ['accept', 'decline'], true)) {
                    if ((string) $request['mentor_id'] !== $userId || $status !== 'pending') {
                        http_response_code(403);
                        exit('Forbidden');
                    }
                    sb_patch('web_mentorships', 'id=eq.' . rawurlencode($requestId), ['status' => $action === 'accept' ? 'accepted' : 'declined']);
                    flash('success', 'Request ' . ($action === 'accept' ? 'accepted.' : 'declined.'));
                } elseif ($action === 'end') {
                    if (!in_array($userId, [(string) $request['mentor_id'], (string) $request['mentee_id']], true) || $status !== 'accepted') {
                        http_response_code(403);
                        exit('Forbidden');
                    }
                    sb_patch('web_mentorships', 'id=eq.' . rawurlencode($requestId), ['status' => 'ended']);
                    flash('success', 'Mentorship connection ended.');
                } else {
                    throw new RuntimeException('Invalid mentorship action.');
                }
            }
            header('Location: mentors.php');
            exit;
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
}

$mentors = sb_get(USERS_TABLE, 'is_mentor=eq.true&is_active=eq.true&select=id,full_name,bio,interests,experience_level,avatar_path&order=full_name.asc');
$incoming = sb_get('web_mentorships', 'mentor_id=eq.' . rawurlencode($userId) . '&status=eq.pending&order=created_at.desc');
$outgoing = sb_get('web_mentorships', 'mentee_id=eq.' . rawurlencode($userId) . '&order=created_at.desc');
$asMentor = sb_get('web_mentorships', 'mentor_id=eq.' . rawurlencode($userId) . '&status=eq.accepted');
$connections = [];
foreach (array_merge($outgoing, $asMentor) as $record) {
    if (strtolower((string) ($record['status'] ?? '')) === 'accepted') {
        $connections[(string) $record['id']] = $record;
    }
}
$members = sb_get(USERS_TABLE, 'select=id,full_name,experience_level,bio');
$memberMap = [];
foreach ($members as $member) {
    $memberMap[(string) $member['id']] = $member;
}
$pageTitle = 'Mentors';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head"><h1>Mentors</h1><p class="muted">Connect with experienced members and support one another.</p></section>
<?php foreach ($errors as $error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<section>
    <h2>Find a mentor</h2>
    <?php if (!$mentors): ?><p class="muted">No mentors are available right now.</p><?php else: ?>
    <div class="grid-cards">
        <?php foreach ($mentors as $mentor): if ((string) $mentor['id'] === $userId) { continue; } ?>
            <article class="card">
                <h3><?= e($mentor['full_name'] ?? 'Mentor') ?></h3>
                <p class="muted"><?= e($mentor['experience_level'] ?? 'Experience not listed') ?></p>
                <?php if (!empty($mentor['bio'])): ?><p><?= nl2br(e($mentor['bio'])) ?></p><?php endif; ?>
                <?php if (!empty($mentor['interests'])): ?><p><strong>Interests:</strong> <?= e($mentor['interests']) ?></p><?php endif; ?>
                <form method="post" action="mentors.php">
                    <?= csrf_field() ?><input type="hidden" name="action" value="request"><input type="hidden" name="mentor_id" value="<?= e((string) $mentor['id']) ?>"><button class="btn" type="submit">Request mentorship</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<section>
    <h2>Incoming requests</h2>
    <?php if (!$incoming): ?><p class="muted">No pending requests.</p><?php else: ?>
        <?php foreach ($incoming as $request): ?><article class="card" style="margin-bottom:12px"><strong><?= e($memberMap[(string) $request['mentee_id']]['full_name'] ?? 'Member') ?></strong><div style="display:flex;gap:8px;margin-top:12px"><form method="post" action="mentors.php"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= e((string) $request['id']) ?>"><input type="hidden" name="action" value="accept"><button class="btn" type="submit">Accept</button></form><form method="post" action="mentors.php"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= e((string) $request['id']) ?>"><input type="hidden" name="action" value="decline"><button class="btn btn-outline" type="submit">Decline</button></form></div></article><?php endforeach; ?>
    <?php endif; ?>
</section>
<section>
    <h2>Current connections</h2>
    <?php if (!$connections): ?><p class="muted">No active mentorship connections.</p><?php else: ?>
        <?php foreach ($connections as $connection): $otherId = (string) ($connection['mentor_id'] === $userId ? $connection['mentee_id'] : $connection['mentor_id']); ?>
            <article class="card" style="margin-bottom:12px"><strong><?= e($memberMap[$otherId]['full_name'] ?? 'Member') ?></strong><form method="post" action="mentors.php" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= e((string) $connection['id']) ?>"><input type="hidden" name="action" value="end"><button class="btn btn-outline" type="submit">End connection</button></form></article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
