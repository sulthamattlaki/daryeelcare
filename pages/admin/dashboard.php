<?php
// pages/admin/dashboard.php — only a logged-in admin can open this page
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');            // authorisation: check the role on EVERY private page

// Task 4: today's appointments counted by status, in ONE query
$stmt = $pdo->prepare('SELECT status, COUNT(*) FROM appointments
                       WHERE appointment_date = ? GROUP BY status');
$stmt->execute([date('Y-m-d')]);
$counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);   // e.g. ['booked' => 5, 'completed' => 3]

$booked    = $counts['booked'] ?? 0;
$completed = $counts['completed'] ?? 0;
$cancelled = $counts['cancelled'] ?? 0;
$noShows   = $counts['no_show'] ?? 0;

$user = current_user();
$pageTitle = 'Admin dashboard';
require __DIR__ . '/../../includes/header.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">Admin dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>admin</b>. Manage the clinic below.</p>
    </div>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</section>

<div class="section section-head"><h2>Today in numbers</h2></div>
<div class="tiles">
    <div class="tile"><b style="font-size:32px"><?= (int) $booked ?></b><span>Booked appointments</span></div>
    <div class="tile"><b style="font-size:32px"><?= (int) $completed ?></b><span>Completed visits</span></div>
    <div class="tile"><b style="font-size:32px"><?= (int) $cancelled ?></b><span>Cancelled appointments</span></div>
    <div class="tile"><b style="font-size:32px"><?= (int) $noShows ?></b><span>No-shows</span></div>
</div>

<div class="section section-head"><h2>Manage the clinic</h2></div>
<div class="tiles">
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/departments/index.php">
        <span class="icon-box"><i class="icon ic-building"></i></span>
        <b>Departments</b><span>Add and edit clinic sections</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/doctors/index.php">
        <span class="icon-box"><i class="icon ic-users"></i></span>
        <b>Doctors</b><span>Add, edit and deactivate doctors</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/schedules/index.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b>Schedules</b><span>Working days and hours</span><em>Open</em>
    </a>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>