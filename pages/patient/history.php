<?php
// pages/patient/history.php — READ: the patient's past visits (diagnosis and prescription)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

// A visit belongs to an appointment; the appointment knows the patient and the doctor
$stmt = $pdo->prepare(
    'SELECT v.id, a.appointment_date, u.full_name AS doctor, v.diagnosis, v.prescription, v.notes
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     JOIN doctors d      ON d.id = a.doctor_id
     JOIN users u        ON u.id = d.user_id
     WHERE a.patient_id = ?
     ORDER BY a.appointment_date DESC'
);
$stmt->execute([$patientId]);
$visits = $stmt->fetchAll();

// Task 5: the lab tests of each visit
$labStmt = $pdo->prepare('SELECT test_name, result, file_path FROM lab_results WHERE visit_id = ? ORDER BY id');
foreach ($visits as $i => $v) {
    $labStmt->execute([$v['id']]);
    $visits[$i]['labs'] = $labStmt->fetchAll();
}

$pageTitle = 'My history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>My history</h1></div>

<table class="table">
    <tr><th>Date</th><th>Doctor</th><th>Diagnosis</th><th>Prescription</th><th>Lab results</th></tr>
    <?php foreach ($visits as $v): ?>
        <tr>
            <td><?= e($v['appointment_date']) ?></td>
            <td><?= e($v['doctor']) ?></td>
            <td><?= e($v['diagnosis']) ?></td>
            <td><?= e($v['prescription']) ?></td>
            <td>
                <?php foreach ($v['labs'] as $lab): ?>
                    <div><b><?= e($lab['test_name']) ?></b>: <?= e($lab['result']) ?>
                        <?php if ($lab['file_path']): ?>
                            <a href="<?= BASE_URL ?>/uploads/<?= e($lab['file_path']) ?>" target="_blank">file</a>
                        <?php endif; ?></div>
                <?php endforeach; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$visits): ?>
        <tr><td colspan="5" class="muted">No visits yet.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>