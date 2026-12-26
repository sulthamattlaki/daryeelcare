<?php
// pages/doctor/history.php — READ: the past visits of one patient (history.php?patient=...)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = $stmt->fetchColumn();
$patientId = (int) ($_GET['patient'] ?? 0);

// Only visits of THIS doctor: a doctor never sees another doctor's patients
$stmt = $pdo->prepare(
    'SELECT v.id, a.appointment_date, v.diagnosis, v.prescription, v.notes, u.full_name AS patient
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     JOIN patients p     ON p.id = a.patient_id
     JOIN users u        ON u.id = p.user_id
     WHERE a.patient_id = ? AND a.doctor_id = ?
     ORDER BY a.appointment_date DESC'
);
$stmt->execute([$patientId, $doctorId]);
$visits = $stmt->fetchAll();

$pageTitle = 'Patient history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Patient history</h1>
    <a class="btn btn-light" href="today.php">← Today</a>
</div>

<table class="table">
    <tr><th>Date</th><th>Diagnosis</th><th>Prescription</th><th>Notes</th><th></th></tr>
    <?php foreach ($visits as $v): ?>
        <tr>
            <td><?= e($v['appointment_date']) ?></td>
            <td><?= e($v['diagnosis']) ?></td>
            <td><?= e($v['prescription']) ?></td>
            <td><?= e($v['notes']) ?></td>
            <td><a class="btn btn-light btn-sm" href="lab-result.php?visit=<?= $v['id'] ?>">Lab results</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$visits): ?>
        <tr><td colspan="5" class="muted">No visits recorded yet.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>