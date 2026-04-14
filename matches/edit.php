<?php
$rootPath = '../';
require_once '../includes/db.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$match = $db->query("SELECT * FROM matches WHERE id=$id")->fetch_assoc();
if (!$match) { header('Location: index.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $opponent = trim($_POST['opponent'] ?? '');
    $date     = $_POST['match_date'] ?? '';
    $time     = $_POST['match_time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $homeaway = $_POST['home_away'] ?? 'Home';
    $status   = $_POST['status'] ?? 'Scheduled';
    $gf       = (int)($_POST['goals_for'] ?? 0);
    $ga       = (int)($_POST['goals_against'] ?? 0);
    $notes    = trim($_POST['notes'] ?? '');

    if (!$opponent) $errors[] = 'Opponent name is required.';
    if (!$date) $errors[] = 'Match date is required.';

    if (empty($errors)) {
        $opponent = $db->real_escape_string($opponent);
        $location = $db->real_escape_string($location);
        $homeaway = $db->real_escape_string($homeaway);
        $status   = $db->real_escape_string($status);
        $notes    = $db->real_escape_string($notes);
        $timeVal  = $time ? "'$time'" : 'NULL';

        $db->query("UPDATE matches SET
            opponent='$opponent', match_date='$date', match_time=$timeVal,
            location='$location', home_away='$homeaway', status='$status',
            goals_for=$gf, goals_against=$ga, notes='$notes'
            WHERE id=$id");

        header('Location: index.php?msg=saved'); exit;
    }
    $match = array_merge($match, $_POST);
}

$pageTitle = 'Edit Match';
require_once '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-pencil-fill"></i>Edit Match</h1>
    <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php foreach ($errors as $e): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Opponent *</label>
                    <input type="text" name="opponent" class="form-control" value="<?= htmlspecialchars($match['opponent']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date *</label>
                    <input type="date" name="match_date" class="form-control" value="<?= htmlspecialchars($match['match_date']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kick-off Time</label>
                    <input type="time" name="match_time" class="form-control" value="<?= htmlspecialchars($match['match_time'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Location / Venue</label>
                    <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($match['location'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Home / Away</label>
                    <select name="home_away" class="form-select">
                        <?php foreach (['Home','Away','Neutral'] as $ha): ?>
                            <option value="<?= $ha ?>" <?= $match['home_away']===$ha?'selected':'' ?>><?= $ha ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['Scheduled','Completed','Cancelled','Postponed'] as $s): ?>
                            <option value="<?= $s ?>" <?= $match['status']===$s?'selected':'' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Goals For</label>
                    <input type="number" name="goals_for" class="form-control" min="0" value="<?= (int)$match['goals_for'] ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Goals Against</label>
                    <input type="number" name="goals_against" class="form-control" min="0" value="<?= (int)$match['goals_against'] ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($match['notes'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-2"></i>Update Match</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
