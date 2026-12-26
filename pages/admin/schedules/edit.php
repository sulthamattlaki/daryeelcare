<?php
// pages/admin/schedules/create.php — CREATE: add a working day for a doctor
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$errors = [];
$old = ['doctor_id' => '', 'day' => '', 'start' => '', 'end' => '', 'slot' => '20'];

// Doctors for the dropdown (name is in users, so we JOIN)
$doctors = $pdo->query(
    'SELECT d.id, u.full_name
     FROM doctors d JOIN users u ON u.id = d.user_id
     WHERE u.is_active = 1
     ORDER BY u.full_name'
)->fetchAll();
$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
         5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // 1. Read the input
    $old['doctor_id'] = (int) ($_POST['doctor_id'] ?? 0);
    $old['day']       = (int) ($_POST['day'] ?? 0);
    $old['start']     = trim($_POST['start'] ?? '');
    $old['end']       = trim($_POST['end'] ?? '');
    $old['slot']      = (int) ($_POST['slot'] ?? 0);

    // 2. Validate
    $doctorIds = array_column($doctors, 'id');
    if (!in_array($old['doctor_id'], $doctorIds)) {
        $errors[] = 'Choose a doctor.';
    }
    if ($old['day'] < 1 || $old['day'] > 7) {
        $errors[] = 'Choose a day.';
    }
    if ($old['start'] === '' || $old['end'] === '' || $old['start'] >= $old['end']) {
        $errors[] = 'The start time must be before the end time.';
    }
    if ($old['slot'] < 1) {
        $errors[] = 'The slot length must be at least 1 minute.';
    }

    // 3. Does this doctor already work on this day?
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ?');
        $stmt->execute([$old['doctor_id'], $old['day']]);
        if ($stmt->fetch()) {
            $errors[] = 'This doctor already has a schedule on that day.';
        }
    }

    // 4. Save
    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_minutes)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$old['doctor_id'], $old['day'], $old['start'], $old['end'], $old['slot']]);
        flash('success', 'The working day was added.');
        redirect('/pages/admin/schedules/index.php');
    }
}

$pageTitle = 'Add working day';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head"><h1>Add working day</h1></div>

<?php if ($errors): ?>
    <div class="alert alert-error"><ul>
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<form method="post" class="card">
    <?= csrf_field() ?>
    <label>Doctor
        <select name="doctor_id">
            <option value="">Choose…</option>
            <?php foreach ($doctors as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $old['doctor_id'] == $d['id'] ? 'selected' : '' ?>><?= e($d['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Day
        <select name="day">
            <option value="">Choose…</option>
            <?php foreach ($days as $n => $name): ?>
                <option value="<?= $n ?>" <?= $old['day'] == $n ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Start <input type="time" name="start" value="<?= e($old['start']) ?>"></label>
    <label>End <input type="time" name="end" value="<?= e($old['end']) ?>"></label>
    <label>Slot (minutes) <input type="number" name="slot" min="1" value="<?= e($old['slot']) ?>"></label>
    <button class="btn btn-primary">Save</button>
    <a class="btn btn-light" href="index.php">Cancel</a>
</form>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>