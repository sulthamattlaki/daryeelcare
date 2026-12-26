<?php
// pages/doctor/lab-result.php — CREATE: add a lab test (name, result, optional PDF/photo) to a visit
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = $stmt->fetchColumn();

$visitId = (int) ($_GET['visit'] ?? $_POST['visit'] ?? 0);

// Upload check 1 · WHO: the visit must belong to THIS doctor
$stmt = $pdo->prepare(
    'SELECT v.id, a.appointment_date, u.full_name AS patient
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     JOIN patients p     ON p.id = a.patient_id
     JOIN users u        ON u.id = p.user_id
     WHERE v.id = ? AND a.doctor_id = ?'
);
$stmt->execute([$visitId, $doctorId]);
$visit = $stmt->fetch();

if (!$visit) {
    flash('error', 'That visit was not found.');
    redirect('/pages/doctor/today.php');
}

$errors = [];
$old = ['test_name' => '', 'result' => ''];
$uploadDir = __DIR__ . '/../../uploads/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $old['test_name'] = trim($_POST['test_name'] ?? '');
    $old['result']    = trim($_POST['result'] ?? '');

    if (mb_strlen($old['test_name']) < 2 || mb_strlen($old['test_name']) > 100) {
        $errors[] = 'Write the test name (2 to 100 characters).';
    }
    if (mb_strlen($old['result']) > 255) {
        $errors[] = 'The result is too long (255 characters at most).';
    }

    // The file is optional
    $fileName = null;
    $file = $_FILES['file'] ?? null;
    if (!$errors && $file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The file could not be uploaded.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {                       // check 2 · SIZE: 2 MB
            $errors[] = 'The file is too big (2 MB at most).';
        } else {
            // check 3 · REAL TYPE: read it from the file itself, never from its name
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only PDF, JPG or PNG files are allowed.';
            } else {
                $fileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];   // check 4 · NEW RANDOM NAME
                if (!is_dir($uploadDir) || !move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {   // check 5 · SAFE FOLDER
                    $errors[] = 'The file could not be saved.';
                    $fileName = null;
                }
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO lab_results (visit_id, test_name, result, file_path) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$visitId, $old['test_name'], $old['result'] ?: null, $fileName]);
        flash('success', 'The lab result was added.');
        redirect('/pages/doctor/lab-result.php?visit=' . $visitId);
    }
}

$stmt = $pdo->prepare('SELECT test_name, result, file_path, created_at FROM lab_results WHERE visit_id = ? ORDER BY id DESC');
$stmt->execute([$visitId]);
$results = $stmt->fetchAll();

$pageTitle = 'Lab results';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Lab results</h1>
    <a class="btn btn-light" href="today.php">← Today</a>
</div>
<p class="muted"><b><?= e($visit['patient']) ?></b> · visit of <?= e($visit['appointment_date']) ?></p>

<?php if ($errors): ?>
    <div class="alert alert-error"><ul>
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="visit" value="<?= $visitId ?>">
    <label>Test name
        <input type="text" name="test_name" maxlength="100" value="<?= e($old['test_name']) ?>" placeholder="Malaria test" required>
    </label>
    <label>Result
        <input type="text" name="result" maxlength="255" value="<?= e($old['result']) ?>" placeholder="Positive">
    </label>
    <label>File (PDF, JPG or PNG, 2 MB at most; optional)
        <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png">
    </label>
    <button class="btn btn-primary">Add lab result</button>
</form>

<h2>Added so far</h2>
<table class="table">
    <tr><th>Test</th><th>Result</th><th>File</th></tr>
    <?php foreach ($results as $r): ?>
        <tr>
            <td><?= e($r['test_name']) ?></td>
            <td><?= e($r['result']) ?></td>
            <td><?php if ($r['file_path']): ?>
                <a href="<?= BASE_URL ?>/uploads/<?= e($r['file_path']) ?>" target="_blank">Open file</a>
            <?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$results): ?>
        <tr><td colspan="3" class="muted">No lab results yet.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>m