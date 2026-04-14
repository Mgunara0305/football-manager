<?php
$rootPath = '../';
require_once '../includes/db.php';

$db = getDB();
$errors = [];
$player = ['name'=>'','position'=>'','jersey_number'=>'','contact'=>'','email'=>'','date_of_birth'=>'','status'=>'Active','notes'=>''];

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $position = $_POST['position'] ?? '';
    $jersey   = (int)($_POST['jersey_number'] ?? 0);
    $contact  = trim($_POST['contact'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $dob      = $_POST['date_of_birth'] ?? '';
    $status   = $_POST['status'] ?? 'Active';
    $notes    = trim($_POST['notes'] ?? '');

    if (!$name) $errors[] = 'Player name is required.';
    if (!$position) $errors[] = 'Position is required.';

    if (empty($errors)) {
        $name     = $db->real_escape_string($name);
        $position = $db->real_escape_string($position);
        $contact  = $db->real_escape_string($contact);
        $email    = $db->real_escape_string($email);
        $status   = $db->real_escape_string($status);
        $notes    = $db->real_escape_string($notes);
        $dobVal   = $dob ? "'$dob'" : 'NULL';

        $db->query("INSERT INTO players (name, position, jersey_number, contact, email, date_of_birth, status, notes)
                    VALUES ('$name', '$position', " . ($jersey ?: 'NULL') . ", '$contact', '$email', $dobVal, '$status', '$notes')");

        header('Location: index.php?msg=saved');
        exit;
    }
    $player = $_POST;
}

$pageTitle = 'Add Player';
require_once '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-person-plus-fill"></i>Add Player</h1>
    <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php foreach ($errors as $e): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($player['name']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Position *</label>
                    <select name="position" class="form-select" required>
                        <option value="">— Select —</option>
                        <?php foreach (['Goalkeeper','Defender','Midfielder','Forward'] as $pos): ?>
                            <option value="<?= $pos ?>" <?= $player['position'] === $pos ? 'selected' : '' ?>><?= $pos ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Jersey #</label>
                    <input type="number" name="jersey_number" class="form-control" min="1" max="99" value="<?= htmlspecialchars($player['jersey_number']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone / WhatsApp</label>
                    <input type="text" name="contact" class="form-control" value="<?= htmlspecialchars($player['contact']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($player['email']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Date of Birth</label>
                    <input type="date" name="date_of_birth" class="form-control" value="<?= htmlspecialchars($player['date_of_birth']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['Active','Inactive','Injured'] as $s): ?>
                            <option value="<?= $s ?>" <?= $player['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($player['notes']) ?></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-lg me-2"></i>Save Player
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
