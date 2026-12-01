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
            if ($action === 'attendance') {
                $registrationId = (string) ($_POST['registration_id'] ?? '');
                $registration = sb_one('web_event_registrations', 'id=eq.' . rawurlencode($registrationId) . '&select=id,event_id,status&limit=1');
                if (!$registration) {
                    throw new RuntimeException('Registration not found.');
                }
                $status = ($_POST['attended'] ?? '') === '1' ? 'attended' : 'registered';
                sb_patch('web_event_registrations', 'id=eq.' . rawurlencode($registrationId), ['status' => $status]);
                flash('success', 'Attendance status updated.');
                header('Location: admin_events.php?event=' . rawurlencode((string) $registration['event_id']));
                exit;
            }
            $eventId = (string) ($_POST['event_id'] ?? '');
            if ($action === 'delete') {
                if ($eventId === '') {
                    throw new RuntimeException('Event not found.');
                }
                sb_remove('web_event_registrations', 'event_id=eq.' . rawurlencode($eventId));
                sb_remove('web_events', 'id=eq.' . rawurlencode($eventId));
                flash('success', 'Event deleted.');
                header('Location: admin_events.php');
                exit;
            }
            $title = trim((string) ($_POST['title'] ?? ''));
            $dateInput = trim((string) ($_POST['starts_at'] ?? ''));
            if ($title === '' || mb_strlen($title) > 160 || $dateInput === '') {
                throw new RuntimeException('Title and event date are required.');
            }
            $date = (new DateTimeImmutable($dateInput, new DateTimeZone('UTC')))->format(DateTimeInterface::ATOM);
            $capacityInput = trim((string) ($_POST['capacity'] ?? ''));
            if ($capacityInput !== '' && (!ctype_digit($capacityInput) || (int) $capacityInput < 1)) {
                throw new RuntimeException('Capacity must be a positive whole number.');
            }
            $fields = [
                'title' => $title,
                'description' => trim((string) ($_POST['description'] ?? '')),
                'starts_at' => $date,
                'location' => trim((string) ($_POST['location'] ?? '')),
                'category' => trim((string) ($_POST['category'] ?? '')),
                'capacity' => $capacityInput === '' ? null : (int) $capacityInput,
            ];
            if ($eventId !== '') {
                sb_patch('web_events', 'id=eq.' . rawurlencode($eventId), $fields);
                flash('success', 'Event updated.');
            } else {
                sb_insert('web_events', $fields);
                flash('success', 'Event created.');
            }
            header('Location: admin_events.php');
            exit;
        } catch (RuntimeException|Exception $error) {
            $errors[] = $error->getMessage();
        }
    }
}
$events = sb_get('web_events', 'order=starts_at.desc');
$editId = (string) ($_GET['edit'] ?? '');
$editEvent = $editId !== '' ? sb_one('web_events', 'id=eq.' . rawurlencode($editId) . '&select=*&limit=1') : null;
$selectedEventId = (string) ($_GET['event'] ?? '');
$selectedEvent = $selectedEventId !== '' ? sb_one('web_events', 'id=eq.' . rawurlencode($selectedEventId) . '&select=id,title&limit=1') : null;
$registrations = $selectedEvent ? sb_get('web_event_registrations', 'event_id=eq.' . rawurlencode($selectedEventId) . '&order=created_at.asc') : [];
$members = sb_get(USERS_TABLE, 'select=id,full_name,email');
$memberMap = [];
foreach ($members as $member) {
    $memberMap[(string) $member['id']] = $member;
}
$pageTitle = 'Manage events';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/admin_nav.php';
?>
<section class="page-head"><h1>Events</h1><p class="muted">Create events and record attendance.</p></section>
<?php foreach ($errors as $error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<section class="card">
    <h2><?= $editEvent ? 'Edit event' : 'Add event' ?></h2>
    <form method="post" action="admin_events.php">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><?php if ($editEvent): ?><input type="hidden" name="event_id" value="<?= e((string) $editEvent['id']) ?>"><?php endif; ?>
        <label for="title">Title</label><input id="title" name="title" type="text" maxlength="160" value="<?= e($editEvent['title'] ?? '') ?>" required>
        <label for="description">Description</label><textarea id="description" name="description" rows="4"><?= e($editEvent['description'] ?? '') ?></textarea>
        <label for="starts_at">Date and time (UTC)</label><input id="starts_at" name="starts_at" type="datetime-local" value="<?= !empty($editEvent['starts_at']) ? e(date('Y-m-d\TH:i', strtotime((string) $editEvent['starts_at']))) : '' ?>" required>
        <label for="location">Location</label><input id="location" name="location" type="text" value="<?= e($editEvent['location'] ?? '') ?>">
        <label for="category">Category</label><input id="category" name="category" type="text" value="<?= e($editEvent['category'] ?? '') ?>">
        <label for="capacity">Capacity <small>(leave blank for unlimited)</small></label><input id="capacity" name="capacity" type="number" min="1" value="<?= e((string) ($editEvent['capacity'] ?? '')) ?>">
        <button class="btn" type="submit"><?= $editEvent ? 'Save event' : 'Create event' ?></button><?php if ($editEvent): ?> <a class="btn btn-outline" href="admin_events.php">Cancel</a><?php endif; ?>
    </form>
</section>
<section>
    <h2>All events</h2>
    <div class="table-wrap"><table class="table"><thead><tr><th>Event</th><th>Date</th><th>Registrations</th><th>Actions</th></tr></thead><tbody>
    <?php if (!$events): ?><tr><td colspan="4">No events created.</td></tr><?php endif; ?>
    <?php foreach ($events as $event): $count = count(sb_get('web_event_registrations', 'event_id=eq.' . rawurlencode((string) $event['id']) . '&select=id')); ?>
        <tr><td><?= e($event['title'] ?? 'Event') ?></td><td><?= !empty($event['starts_at']) ? e(date('j M Y, H:i', strtotime((string) $event['starts_at'])) . ' UTC') : '—' ?></td><td><?= $count ?></td><td><div class="button-row"><a class="btn btn-outline" href="admin_events.php?edit=<?= e((string) $event['id']) ?>">Edit</a><a class="btn btn-outline" href="admin_events.php?event=<?= e((string) $event['id']) ?>">Registrations</a><form method="post" action="admin_events.php" onsubmit="return confirm('Delete this event and registrations?')"><?= csrf_field() ?><input type="hidden" name="event_id" value="<?= e((string) $event['id']) ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-outline" type="submit">Delete</button></form></div></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
<?php if ($selectedEvent): ?>
<section>
    <h2>Registrations: <?= e($selectedEvent['title']) ?></h2>
    <div class="table-wrap"><table class="table"><thead><tr><th>Member</th><th>Status</th><th>Attendance</th></tr></thead><tbody>
    <?php if (!$registrations): ?><tr><td colspan="3">No registrations yet.</td></tr><?php endif; ?>
    <?php foreach ($registrations as $registration): $attended = ($registration['status'] ?? '') === 'attended'; ?>
        <tr><td><?= e($memberMap[(string) ($registration['user_id'] ?? '')]['full_name'] ?? 'Member') ?></td><td><?= e(ucfirst((string) ($registration['status'] ?? 'registered'))) ?></td><td><form method="post" action="admin_events.php?event=<?= e($selectedEventId) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="attendance"><input type="hidden" name="registration_id" value="<?= e((string) $registration['id']) ?>"><input type="hidden" name="attended" value="<?= $attended ? '0' : '1' ?>"><button class="btn btn-outline" type="submit"><?= $attended ? 'Mark absent' : 'Mark attended' ?></button></form></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
