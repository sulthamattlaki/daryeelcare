<?php
// pages/admin/schedules/index.php — PART B · TASK 1 (your task)
// READ: the list of all working days and hours.
//
// What this page must do:
//   1. Select every schedule with the doctor's name (JOIN doctor_schedules, doctors, users).
//   2. Show the day name (1 = Monday ... 7 = Sunday), start, end and slot length.
//   3. Add an Edit link and a Delete button (POST form with csrf_field()) on each row.
//
// Example to follow: pages/admin/doctors/index.php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

// Write your PHP logic here (read input, validate, query the database).


$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
         5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

$rows = $pdo->query(
    'SELECT s.id, u.full_name, s.day_of_week, s.start_time, s.end_time, s.slot_minutes
     FROM doctor_schedules s
     JOIN doctors d ON d.id = s.doctor_id
     JOIN users u   ON u.id = d.user_id
     ORDER BY u.full_name, s.day_of_week'
)->fetchAll();

$pageTitle = 'Doctor schedules';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <h1>Doctor schedules</h1>
    <a class="btn btn-primary" href="create.php">+ Add schedule</a>
</div>
<table class="table">
    <tr><th>Doctor</th><th>Day</th><th>Start</th><th>End</th><th>Slot</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><b><?= e($r['full_name']) ?></b></td>
            <td><?= e($days[$r['day_of_week']]) ?></td>
            <td><?= e(substr($r['start_time'], 0, 5)) ?></td>
            <td><?= e(substr($r['end_time'], 0, 5)) ?></td>
            <td><?= e($r['slot_minutes']) ?> min</td>
            <td class="row-actions">
                <a class="btn btn-light btn-sm" href="edit.php?id=<?= $r['id'] ?>">Edit</a>
                <form method="post" action="delete.php" class="inline"
                      onsubmit="return confirm('Delete this working day?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button class="btn btn-light btn-sm">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
        <tr><td colspan="6" class="muted">No schedules yet.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
