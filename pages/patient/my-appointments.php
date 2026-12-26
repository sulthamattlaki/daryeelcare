<?php
// pages/patient/my-appointments.php — READ: upcoming and past appointments of this patient
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

$stmt = $pdo->prepare(
    'SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status, a.cancel_reason, u.full_name AS doctor
     FROM appointments a
     JOIN doctors d ON d.id = a.doctor_id
     JOIN users u   ON u.id = d.user_id
     WHERE a.patient_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC'
);
$stmt->execute([$patientId]);

// Upcoming = still booked and the time has not come yet. Everything else is past.
$upcoming = [];
$past = [];
foreach ($stmt->fetchAll() as $a) {
    $when = strtotime($a['appointment_date'] . ' ' . $a['appointment_time']);
    if ($a['status'] === 'booked' && $when > time()) {
        $upcoming[] = $a;
    } else {
        $past[] = $a;
    }
}
$upcoming = array_reverse($upcoming);   // soonest first

$pageTitle = 'My appointments';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My appointments</h1>
    <a class="btn btn-primary" href="book.php">+ Book appointment</a>
</div>

<h2>Upcoming</h2>
<table class="table">
    <tr><th>Date</th><th>Time</th><th>Doctor</th><th>Reason</th><th></th></tr>
    <?php foreach ($upcoming as $a): ?>
        <tr>
            <td><?= e($a['appointment_date']) ?></td>
            <td><?= e(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><?= e($a['doctor']) ?></td>
            <td><?= e($a['reason']) ?></td>
            <td>
                <form method="post" action="cancel.php" class="inline"
                      onsubmit="return confirm('Cancel this appointment?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                    <input type="text" name="cancel_reason" placeholder="Reason" maxlength="255" required>
                    <button class="btn btn-light btn-sm">Cancel</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$upcoming): ?>
        <tr><td colspan="5" class="muted">No upcoming appointments.</td></tr>
    <?php endif; ?>
</table>

<h2>Past</h2>
<table class="table">
    <tr><th>Date</th><th>Time</th><th>Doctor</th><th>Status</th></tr>
    <?php foreach ($past as $a): ?>
        <tr>
            <td><?= e($a['appointment_date']) ?></td>
            <td><?= e(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><?= e($a['doctor']) ?></td>
            <td><?= e($a['status']) ?><?= $a['cancel_reason'] ? ' (' . e($a['cancel_reason']) . ')' : '' ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$past): ?>
        <tr><td colspan="4" class="muted">No past appointments.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>