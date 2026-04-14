<?php
$rootPath = '../';
require_once '../includes/db.php';

$db = getDB();
$matchId = (int)($_GET['match_id'] ?? 0);
if (!$matchId) { header('Location: ../matches/index.php'); exit; }

$match = $db->query("SELECT * FROM matches WHERE id=$matchId")->fetch_assoc();
if (!$match) { header('Location: ../matches/index.php'); exit; }

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['availability'] ?? [] as $playerId => $data) {
        $pid    = (int)$playerId;
        $status = $db->real_escape_string($data['status'] ?? 'Available');
        $reason = $db->real_escape_string($data['reason'] ?? '');
        $db->query("INSERT INTO availability (player_id, match_id, status, reason)
                    VALUES ($pid, $matchId, '$status', '$reason')
                    ON DUPLICATE KEY UPDATE status='$status', reason='$reason'");
    }
    header("Location: index.php?match_id=$matchId&msg=saved"); exit;
}

$msg = $_GET['msg'] ?? '';

// Get all active players with their current availability
$players = $db->query("
    SELECT p.id, p.name, p.position, p.jersey_number,
           COALESCE(a.status, 'Available') as avail_status,
           COALESCE(a.reason, '') as reason
    FROM players p
    LEFT JOIN availability a ON a.player_id = p.id AND a.match_id = $matchId
    WHERE p.status = 'Active'
    ORDER BY p.position, p.name
");

$pageTitle = 'Availability';
require_once '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-person-check-fill"></i>Player Availability</h1>
    <a href="../matches/view.php?id=<?= $matchId ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Match</a>
</div>

<div class="alert alert-primary mb-4">
    <i class="bi bi-calendar-event me-2"></i>
    <strong>vs <?= htmlspecialchars($match['opponent']) ?></strong> — 
    <?= date('D, d M Y', strtotime($match['match_date'])) ?>
    <?php if ($match['location']): ?> · <?= htmlspecialchars($match['location']) ?><?php endif; ?>
</div>

<?php if ($msg === 'saved'): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Availability saved.</div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><i class="bi bi-people me-2"></i>Set Availability for All Players</div>
    <div class="card-body">
        <form method="POST">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Player</th>
                            <th>Position</th>
                            <th>Status</th>
                            <th>Reason (optional)</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($p = $players->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="player-avatar" style="width:32px;height:32px;font-size:0.75rem">
                                        <?= strtoupper(substr($p['name'],0,2)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold"><?= htmlspecialchars($p['name']) ?></div>
                                        <?php if ($p['jersey_number']): ?>
                                            <div class="text-muted small">#<?= $p['jersey_number'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge-position <?= match($p['position']) { 'Goalkeeper'=>'pos-gk','Defender'=>'pos-def','Midfielder'=>'pos-mid','Forward'=>'pos-fwd', default=>'' } ?>">
                                    <?= $p['position'] ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-2">
                                    <?php foreach (['Available','Maybe','Unavailable'] as $opt):
                                        $checked = $p['avail_status'] === $opt ? 'checked' : '';
                                        $cls = match($opt) { 'Available'=>'success','Maybe'=>'warning','Unavailable'=>'danger' };
                                    ?>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" 
                                               name="availability[<?= $p['id'] ?>][status]" 
                                               value="<?= $opt ?>" <?= $checked ?> id="avail_<?= $p['id'] ?>_<?= $opt ?>">
                                        <label class="form-check-label text-<?= $cls ?> fw-semibold small" for="avail_<?= $p['id'] ?>_<?= $opt ?>">
                                            <?= $opt ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td>
                                <input type="text" name="availability[<?= $p['id'] ?>][reason]" 
                                       class="form-control form-control-sm" 
                                       placeholder="e.g. injured, work..."
                                       value="<?= htmlspecialchars($p['reason']) ?>">
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-primary px-4 mt-2">
                <i class="bi bi-save me-2"></i>Save Availability
            </button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
