<?php
// pages/patient/book.php — CREATE: the patient books a free time
// Part 1 (GET form): department, doctor, date  ->  "Show free times"
// Part 2 (POST form): the free times as radio buttons + the reason
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// The logged-in user is in users, but appointments needs the id from patients
$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

// Free times of one doctor on one date (used when showing AND when saving)
function free_times(PDO $pdo, int $doctorId, string $date): array
{
    // 1. Does the doctor work on this day? (1 = Monday ... 7 = Sunday)
    $day = (int) date('N', strtotime($date));
    $stmt = $pdo->prepare('SELECT start_time, end_time, slot_minutes FROM doctor_schedules
                           WHERE doctor_id = ? AND day_of_week = ?');
    $stmt->execute([$doctorId, $day]);
    $schedule = $stmt->fetch();

    // 2. Which times are already taken?
    $stmt = $pdo->prepare('SELECT appointment_time FROM appointments
                           WHERE doctor_id = ? AND appointment_date = ? AND slot_active = 1');
    $stmt->execute([$doctorId, $date]);
    $taken = array_map(fn($t) => substr($t, 0, 5), $stmt->fetchAll(PDO::FETCH_COLUMN));

    // 3. Make every time from start to end, and keep the free ones
    $free = [];
    if ($schedule) {
        $time = strtotime($schedule['start_time']);
        $end  = strtotime($schedule['end_time']);
        while ($time < $end) {
            $t = date('H:i', $time);
            if (!in_array($t, $taken)) {
                $free[] = $t;
            }
            $time += $schedule['slot_minutes'] * 60;
        }
    }
    return $free;
}

// BR-3: only in the future, at most 30 days ahead
function date_is_allowed(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
        return false;
    }
    return $date > date('Y-m-d') && $date <= date('Y-m-d', strtotime('+30 days'));
}

// Is this an active doctor? (returns the doctor's name or false)
function doctor_name(PDO $pdo, int $doctorId)
{
    $stmt = $pdo->prepare('SELECT u.full_name FROM doctors d JOIN users u ON u.id = d.user_id
                           WHERE d.id = ? AND u.is_active = 1');
    $stmt->execute([$doctorId]);
    return $stmt->fetchColumn();
}

$errors = [];
$departments = $pdo->query('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name')->fetchAll();

// ---------- Part 2: save the booking (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $doctorId = (int) ($_POST['doctor_id'] ?? 0);
    $date     = trim($_POST['date'] ?? '');
    $time     = trim($_POST['time'] ?? '');
    $reason   = trim($_POST['reason'] ?? '');

    // The page list is not enough: check every rule again on the server
    if (!$patientId) {
        $errors[] = 'Your patient record was not found.';
    }
    if (!doctor_name($pdo, $doctorId)) {
        $errors[] = 'Choose a doctor.';
    }
    if (!date_is_allowed($date)) {                          // BR-3
        $errors[] = 'Choose a date from tomorrow up to 30 days ahead.';
    } elseif ($doctorId && !in_array($time, free_times($pdo, $doctorId, $date), true)) {   // BR-1
        $errors[] = 'That time is not available. Please choose another time.';
    }
    if (mb_strlen($reason) > 255) {
        $errors[] = 'The reason is too long (255 characters at most).';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$patientId, $doctorId, $date, $time, $reason ?: null]);
            flash('success', 'Your appointment is booked.');
            redirect('/pages/patient/my-appointments.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {                 // BR-2: someone took it a second ago
                $errors[] = 'Sorry, that time was just taken. Please choose another time.';
            } else {
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}

// ---------- Part 1: choose department, doctor, date (GET) ----------
$deptId   = (int) ($_GET['department'] ?? ($_POST['department'] ?? 0));
$doctorId = (int) ($_GET['doctor'] ?? ($_POST['doctor_id'] ?? 0));
$date     = trim($_GET['date'] ?? ($_POST['date'] ?? ''));

$doctors = [];
if ($deptId) {
    $stmt = $pdo->prepare('SELECT d.id, u.full_name FROM doctors d JOIN users u ON u.id = d.user_id
                           WHERE d.department_id = ? AND u.is_active = 1 ORDER BY u.full_name');
    $stmt->execute([$deptId]);
    $doctors = $stmt->fetchAll();
}

$free = null;          // null = not asked yet
if (isset($_GET['show']) && $doctorId && doctor_name($pdo, $doctorId)) {
    if (date_is_allowed($date)) {
        $free = free_times($pdo, $doctorId, $date);
    } else {
        $errors[] = 'Choose a date from tomorrow up to 30 days ahead.';
    }
}

$pageTitle = 'Book an appointment';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Book an appointment</h1></div>

<?php if ($errors): ?>
    <div class="alert alert-error"><ul>
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<form method="get" class="card">
    <label>Department
        <select name="department" onchange="this.form.doctor.value=''; this.form.submit()">
            <option value="">Choose…</option>
            <?php foreach ($departments as $dep): ?>
                <option value="<?= $dep['id'] ?>" <?= $deptId == $dep['id'] ? 'selected' : '' ?>><?= e($dep['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Doctor
        <select name="doctor">
            <option value="">Choose…</option>
            <?php foreach ($doctors as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $doctorId == $d['id'] ? 'selected' : '' ?>><?= e($d['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Date
        <input type="date" name="date" value="<?= e($date) ?>"
               min="<?= date('Y-m-d', strtotime('+1 day')) ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>">
    </label>
    <button class="btn btn-primary" name="show" value="1">Show free times</button>
</form>

<?php if ($free !== null): ?>
    <div class="card">
        <?php if (!$free): ?>
            <p class="muted">No free times on this date. The doctor may not work that day. Try another date.</p>
        <?php else: ?>
            <h2>Free times on <?= e($date) ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">
                <input type="hidden" name="date" value="<?= e($date) ?>">
                <p>
                    <?php foreach ($free as $t): ?>
                        <label><input type="radio" name="time" value="<?= e($t) ?>" required> <?= e($t) ?></label>&nbsp;&nbsp;
                    <?php endforeach; ?>
                </p>
                <label>Reason for the visit
                    <input type="text" name="reason" maxlength="255" placeholder="Fever, check-up…">
                </label>
                <button class="btn btn-primary">Book appointment</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>