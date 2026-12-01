<?php
require_once __DIR__ . '/auth.php';
require_admin();
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'admin.php');
?>
<nav class="subnav" aria-label="Admin navigation">
    <a href="admin.php"<?= $currentPage === 'admin.php' ? ' aria-current="page"' : '' ?>>Overview</a>
    <a href="admin_users.php"<?= $currentPage === 'admin_users.php' ? ' aria-current="page"' : '' ?>>Users</a>
    <a href="admin_events.php"<?= $currentPage === 'admin_events.php' ? ' aria-current="page"' : '' ?>>Events</a>
    <a href="admin_resources.php"<?= $currentPage === 'admin_resources.php' ? ' aria-current="page"' : '' ?>>Resources</a>
    <a href="admin_reports.php"<?= $currentPage === 'admin_reports.php' ? ' aria-current="page"' : '' ?>>Reports</a>
</nav>
