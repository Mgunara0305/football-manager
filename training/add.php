<?php
$rootPath = '../';
require_once '../includes/db.php';

$db = getDB();
$errors = [];
$session = ['training_date'=>'','training_time'=>'','location'=>'','topic'=>'','notes'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date     = $_POST['training_date'] ?? '';
    $time     = $_POST['training_time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $topic    = trim($_POST['topic'] ?? '');
    $notes    = trim($_POST['notes'] ?? '');

    if (!$date) $errors[] = 'Date is required.';

    if (empty($errors)) {
        $location = $db->real_escape_string($location);
        $topic    = $db->real_escape_string($topic);
        $notes    = $db->real_escape_string($notes);
        $timeVal  = $time ? "'$time'" : 'NULL';

        $db->query("INSERT INTO training (training_date, training_time, location, topic, notes)
                    VALUES ('$date', $timeVal, '$location', '$topic', '$notes')");

        header('Location: index.php?msg=saved'); exit;
    }
    $session = $_POST;
}

$pageTitle = 'Add Training Session';
require_once '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-calendar-plus-fill"></i>Add Training Session</h1>
    <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php foreach ($errors as $e): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Date *</label>
                    <input type="date" name="training_date" class="form-control" value="<?= htmlspecialchars($session['training_date']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Time</label>
                    <input type="time" name="training_time" class="form-control" value="<?= htmlspecialchars($session['training_time']) ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($session['location']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Topic / Focus</label>
                    <input type="text" name="topic" class="form-control" placeholder="e.g. Set pieces, Fitness, Tactical shape..." value="<?= htmlspecialchars($session['topic']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($session['notes']) ?></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-2"></i>Save Session</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
