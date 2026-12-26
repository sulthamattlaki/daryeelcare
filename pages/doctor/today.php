<?php
// pages/doctor/today.php — READ: today's appointments of THIS doctor
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

// The doctor id (every query below uses it, so a doctor never sees another doctor's patients)
$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = $stmt->fetchColumn();

$stmt = $pdo->prepare(
    'SELECT a.id, a.appointment_time, a.reason, a.status, a.patient_id, u.full_name AS patient
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN users u    ON u.id = p.user_id
     WHERE a.doctor_id = ? AND a.appointment_date = ? AND a.status <> \'cancelled\'
     ORDER BY a.appointment_time'
);
$stmt->execute([$doctorId, date('Y-m-d')]);
$appointments = $stmt->fetchAll();

$pageTitle = 'Today\'s appointments';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Today's appointments</h1>
</div>

<table class="table">
    <tr><th>Time</th><th>Patient</th><th>Reason</th><th>Status</th><th></th></tr>
    <?php foreach ($appointments as $a): ?>
        <tr>
            <td><?= e(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><b><?= e($a['patient']) ?></b></td>
            <td><?= e($a['reason']) ?></td>
            <td><?= e($a['status']) ?></td>
            <td class="row-actions">
                <?php if ($a['status'] === 'booked'): ?>
                    <a class="btn btn-primary btn-sm" href="visit.php?appointment=<?= $a['id'] ?>">Record visit</a>
                    <form method="post" action="no-show.php" class="inline"
                          onsubmit="return confirm('Mark this patient as a no-show?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $a['id'] ?>">
                        <button class="btn btn-light btn-sm">No-show</button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-light btn-sm" href="history.php?patient=<?= $a['patient_id'] ?>">History</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?>
        <tr><td colspan="5" class="muted">No appointments today.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>