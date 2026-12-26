<?php
// pages/patient/cancel.php — UPDATE: cancel an upcoming appointment (POST only)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/patient/my-appointments.php');
}
check_csrf();

$id     = (int) ($_POST['id'] ?? 0);
$reason = trim($_POST['cancel_reason'] ?? '');

$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

// BR-4: only MY appointment (patient_id = ?), and it must still be booked
$stmt = $pdo->prepare('SELECT appointment_date, appointment_time, status
                       FROM appointments WHERE id = ? AND patient_id = ?');
$stmt->execute([$id, $patientId]);
$a = $stmt->fetch();

if (!$a || $a['status'] !== 'booked') {
    flash('error', 'That appointment cannot be cancelled.');
} elseif (strtotime($a['appointment_date'] . ' ' . $a['appointment_time']) <= time()) {
    flash('error', 'You can only cancel before the appointment time.');   // BR-4
} elseif ($reason === '' || mb_strlen($reason) > 255) {
    flash('error', 'Write a reason (255 characters at most).');
} else {
    // BR-6: the time becomes free again (slot_active = NULL)
    $stmt = $pdo->prepare(
        "UPDATE appointments SET status = 'cancelled', cancel_reason = ?, slot_active = NULL
         WHERE id = ? AND patient_id = ?"
    );
    $stmt->execute([$reason, $id, $patientId]);
    flash('success', 'Your appointment was cancelled.');
}
redirect('/pages/patient/my-appointments.php');