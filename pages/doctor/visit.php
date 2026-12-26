<?php
// pages/doctor/visit.php — CREATE: record the visit of one appointment (visit.php?appointment=...)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = $stmt->fetchColumn();

$id = (int) ($_GET['appointment'] ?? $_POST['appointment'] ?? 0);

// BR-5: only a BOOKED appointment of THIS doctor (so it can be recorded only once)
$stmt = $pdo->prepare(
    'SELECT a.id, a.appointment_date, a.appointment_time, a.reason, u.full_name AS patient
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN users u    ON u.id = p.user_id
     WHERE a.id = ? AND a.doctor_id = ? AND a.status = \'booked\''
);
$stmt->execute([$id, $doctorId]);
$appointment = $stmt->fetch();

if (!$appointment) {
    flash('error', 'That appointment cannot be recorded.');
    redirect('/pages/doctor/today.php');
}

$errors = [];
$old = ['diagnosis' => '', 'prescription' => '', 'notes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    if (mb_strlen($old['diagnosis']) < 3 || mb_strlen($old['diagnosis']) > 255) {
        $errors[] = 'Write the diagnosis (3 to 255 characters).';
    }

    if (!$errors) {
        try {
            // Two steps that must succeed TOGETHER, or not at all
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO visits (appointment_id, diagnosis, prescription, notes) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$id, $old['diagnosis'], $old['prescription'] ?: null, $old['notes'] ?: null]);

            $stmt = $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ? AND doctor_id = ?");
            $stmt->execute([$id, $doctorId]);

            $pdo->commit();
            flash('success', 'The visit was recorded.');
            redirect('/pages/doctor/today.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}

$pageTitle = 'Record visit';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Record visit</h1></div>
<p class="muted"><b><?= e($appointment['patient']) ?></b> · <?= e($appointment['appointment_date']) ?>
    <?= e(substr($appointment['appointment_time'], 0, 5)) ?> · <?= e($appointment['reason']) ?></p>

<?php if ($errors): ?>
    <div class="alert alert-error"><ul>
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="appointment" value="<?= $id ?>">
    <label>Diagnosis
        <input type="text" name="diagnosis" maxlength="255" value="<?= e($old['diagnosis']) ?>" required>
    </label>
    <label>Prescription
        <textarea name="prescription" rows="3"><?= e($old['prescription']) ?></textarea>
    </label>
    <label>Notes
        <textarea name="notes" rows="3"><?= e($old['notes']) ?></textarea>
    </label>
    <button class="btn btn-primary">Save visit</button>
    <a class="btn btn-light" href="today.php">Cancel</a>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>