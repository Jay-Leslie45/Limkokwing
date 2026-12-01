<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();
$me = current_user();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $back = back_to('events.php');
        if (!csrf_valid()) {
            flash('error', 'Your session expired. Please try again.');
            go($back);
        }
        $eventId = (string) ($_POST['event_id'] ?? '');
        $action = $_POST['action'] ?? '';
        $event = $eventId !== '' ? sb_one('web_events', ['id' => 'eq.' . $eventId]) : null;

        if (!$event) {
            flash('error', 'That event no longer exists.');
        } elseif ($action === 'register') {
            $existing = sb_one('web_event_registrations', ['event_id' => 'eq.' . $eventId, 'user_id' => 'eq.' . $me['id']]);
            if (!is_future($event['starts_at'])) {
                flash('error', 'Registration is closed because this event has already started.');
            } elseif ($existing && $existing['status'] !== 'cancelled') {
                flash('success', 'You are already registered for this event.');
            } else {
                $taken = count(sb_get('web_event_registrations', ['event_id' => 'eq.' . $eventId, 'status' => 'neq.cancelled'], ['select' => 'id']));
                if ($event['capacity'] !== null && $taken >= (int) $event['capacity']) {
                    flash('error', 'Sorry, this event is full.');
                } else {
                    if ($existing) {
                        sb_patch('web_event_registrations', ['id' => 'eq.' . $existing['id']], ['status' => 'registered']);
                    } else {
                        sb_insert('web_event_registrations', ['event_id' => $eventId, 'user_id' => $me['id']]);
                    }
                    flash('success', 'You are registered for "' . $event['title'] . '".');
                }
            }
        } elseif ($action === 'cancel') {
            sb_patch('web_event_registrations', [
                'event_id' => 'eq.' . $eventId, 'user_id' => 'eq.' . $me['id'], 'status' => 'eq.registered',
            ], ['status' => 'cancelled']);
            flash('success', 'Your registration was cancelled.');
        }
        go($back);
    }

    $events = sb_get('web_events', [], ['order' => 'starts_at.asc']);
    $mine = [];
    foreach (sb_get('web_event_registrations', ['user_id' => 'eq.' . $me['id']]) as $r) {
        $mine[$r['event_id']] = $r['status'];
    }
    $counts = [];
    foreach (sb_get('web_event_registrations', ['status' => 'neq.cancelled'], ['select' => 'event_id']) as $r) {
        $counts[$r['event_id']] = ($counts[$r['event_id']] ?? 0) + 1;
    }
} catch (RuntimeException $ex) {
    error_log($ex->getMessage());
    flash('error', 'Something went wrong. Please try again.');
    go('dashboard.php');
}

$upcoming = array_values(array_filter($events, fn($ev) => is_future($ev['starts_at'])));
$past = array_reverse(array_values(array_filter($events, fn($ev) => !is_future($ev['starts_at']))));
$myInterests = interests_of($me);

function event_card(array $ev, array $mine, array $counts, array $myInterests, bool $isPast): void
{
    $status = $mine[$ev['id']] ?? null;
    $taken = $counts[$ev['id']] ?? 0;
    $full = $ev['capacity'] !== null && $taken >= (int) $ev['capacity'];
    ?>
    <article class="card event-card">
        <h3><?= e($ev['title']) ?></h3>
        <p class="muted">
            <?= e(fmt_dt($ev['starts_at'])) ?>
            <?= !empty($ev['location']) ? ' &middot; ' . e($ev['location']) : '' ?>
        </p>
        <?php if (!empty($ev['description'])): ?><p><?= e($ev['description']) ?></p><?php endif; ?>
        <p class="tags">
            <?php if (!empty($ev['category'])): ?><?= badge($ev['category']) ?><?php endif; ?>
            <?php if (!$isPast && !empty($ev['category']) && in_array($ev['category'], $myInterests, true)): ?><?= badge('Matches your interests', 'good') ?><?php endif; ?>
            <?php if ($ev['capacity'] !== null): ?><span class="muted"><?= $taken ?> of <?= (int) $ev['capacity'] ?> places taken</span><?php endif; ?>
        </p>
        <?php if ($status === 'attended'): ?>
            <?= badge('You attended', 'good') ?>
        <?php elseif ($isPast): ?>
            <?= $status === 'registered' ? badge('You were registered') : '<span class="muted">This event has finished.</span>' ?>
        <?php elseif ($status === 'registered'): ?>
            <form method="post" action="events.php" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="event_id" value="<?= e($ev['id']) ?>">
                <input type="hidden" name="action" value="cancel">
                <?= back_field('events.php') ?>
                <?= badge('Registered', 'good') ?>
                <button type="submit" class="btn btn-sm btn-outline">Cancel registration</button>
            </form>
        <?php elseif ($full): ?>
            <?= badge('Full', 'warn') ?>
        <?php else: ?>
            <form method="post" action="events.php" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="event_id" value="<?= e($ev['id']) ?>">
                <input type="hidden" name="action" value="register">
                <?= back_field('events.php') ?>
                <button type="submit" class="btn btn-sm">Register</button>
            </form>
        <?php endif; ?>
    </article>
    <?php
}

$pageTitle = 'Events';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <h1>Events</h1>
    <p class="muted">Workshops, talks and meet-ups for members. Register to reserve your place.</p>
</section>

<h2>Upcoming events</h2>
<?php if (!$upcoming): ?><p class="muted">No upcoming events right now. Please check back soon.</p><?php endif; ?>
<div class="grid-cards">
    <?php foreach ($upcoming as $ev) { event_card($ev, $mine, $counts, $myInterests, false); } ?>
</div>

<h2>Past events</h2>
<?php if (!$past): ?><p class="muted">No past events yet.</p><?php endif; ?>
<div class="grid-cards">
    <?php foreach ($past as $ev) { event_card($ev, $mine, $counts, $myInterests, true); } ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>