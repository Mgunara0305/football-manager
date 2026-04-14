<?php
$rootPath = '../';
require_once '../includes/db.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$session = $db->query("SELECT * FROM training WHERE id=$id")->fetch_assoc();
if (!$session) { header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get all active player IDs
    $playerIds = $db->query("SELECT id FROM players WHERE status='Active'");
    while ($p = $playerIds->fetch_assoc()) {
        $pid     = $p['id'];
        $present = isset($_POST['present'][$pid]) ? 1 : 0;
        $notes   = $db->real_escape_string($_POST['notes'][$pid] ?? '');
        $db->query("INSERT INTO attendance (player_id, training_id, present, notes)
                    VALUES ($pid, $id, $present, '$notes')
                    ON DUPLICATE KEY UPDATE present=$present, notes='$notes'");
    }
    header("Location: view.php?id=$id&msg=saved"); exit;
}

$msg = $_GET['msg'] ?? '';

$players = $db->query("
    SELECT p.id, p.name, p.position, p.jersey_number,
           COALESCE(a.present, 0) as present,
           COALESCE(a.notes, '') as att_notes
    FROM players p
    LEFT JOIN attendance a ON a.player_id = p.id AND a.training_id = $id
    WHERE p.status = 'Active'
    ORDER BY p.position, p.name
");

$pageTitle = 'Attendance';
require_once '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-person-check-fill"></i>Mark Attendance</h1>
    <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="alert alert-primary mb-4">
    <i class="bi bi-activity me-2"></i>
    <strong><?= htmlspecialchars($session['topic'] ?? 'Training Session') ?></strong> — 
    <?= date('D, d M Y', strtotime($session['training_date'])) ?>
    <?php if ($session['training_time']): ?> · <?= date('H:i', strtotime($session['training_time'])) ?><?php endif; ?>
    <?php if ($session['location']): ?> · <?= htmlspecialchars($session['location']) ?><?php endif; ?>
</div>

<?php if ($msg === 'saved'): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Attendance saved.</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="mb-3 d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-success" onclick="checkAll(true)">
                    <i class="bi bi-check-all me-1"></i>Mark All Present
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="checkAll(false)">
                    <i class="bi bi-x-lg me-1"></i>Mark All Absent
                </button>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Player</th><th>Position</th><th class="text-center">Present</th><th>Notes</th></tr>
                    </thead>
                    <tbody>
                    <?php while ($p = $players->fetch_assoc()): ?>
                        <tr id="row_<?= $p['id'] ?>" class="<?= $p['present'] ? 'table-success' : '' ?>">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="player-avatar" style="width:32px;height:32px;font-size:0.75rem">
                                        <?= strtoupper(substr($p['name'],0,2)) ?>
                                    </div>
                                    <?= htmlspecialchars($p['name']) ?>
                                    <?php if ($p['jersey_number']): ?>
                                        <span class="text-muted small">#<?= $p['jersey_number'] ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge-position <?= match($p['position']) {'Goalkeeper'=>'pos-gk','Defender'=>'pos-def','Midfielder'=>'pos-mid','Forward'=>'pos-fwd', default=>''} ?>">
                                    <?= $p['position'] ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="form-check form-switch d-flex justify-content-center">
                                    <input class="form-check-input attendance-check" type="checkbox" 
                                           name="present[<?= $p['id'] ?>]" 
                                           value="1" 
                                           data-row="row_<?= $p['id'] ?>"
                                           <?= $p['present'] ? 'checked' : '' ?>
                                           style="width:2.5rem;height:1.3rem;cursor:pointer">
                                </div>
                            </td>
                            <td>
                                <input type="text" name="notes[<?= $p['id'] ?>]" 
                                       class="form-control form-control-sm" 
                                       placeholder="e.g. late, injured..."
                                       value="<?= htmlspecialchars($p['att_notes']) ?>">
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-primary px-4 mt-2">
                <i class="bi bi-save me-2"></i>Save Attendance
            </button>
        </form>
    </div>
</div>

<script>
// Highlight row on toggle
document.querySelectorAll('.attendance-check').forEach(cb => {
    cb.addEventListener('change', function() {
        const row = document.getElementById(this.dataset.row);
        row.classList.toggle('table-success', this.checked);
    });
});

function checkAll(val) {
    document.querySelectorAll('.attendance-check').forEach(cb => {
        cb.checked = val;
        const row = document.getElementById(cb.dataset.row);
        row.classList.toggle('table-success', val);
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
