<?php
$rootPath = '../';
require_once '../includes/db.php';

$db = getDB();

// Pre-select match from query string
$preMatchId = (int)($_GET['match_id'] ?? 0);

$errors = [];
$saved  = false;
$selectedMatchId = $preMatchId;

// Load completed matches for dropdown
$completedMatches = $db->query("SELECT id, opponent, match_date FROM matches WHERE status='Completed' ORDER BY match_date DESC");
// Also load all matches (in case coach wants to log stats for scheduled match)
$allMatches = $db->query("SELECT id, opponent, match_date, status FROM matches ORDER BY match_date DESC");

// Handle form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matchId = (int)($_POST['match_id'] ?? 0);
    if (!$matchId) { $errors[] = 'Please select a match.'; }

    if (empty($errors)) {
        foreach ($_POST['stats'] ?? [] as $playerId => $data) {
            $pid     = (int)$playerId;
            $goals   = (int)($data['goals'] ?? 0);
            $assists = (int)($data['assists'] ?? 0);
            $yellows = (int)($data['yellow_cards'] ?? 0);
            $reds    = (int)($data['red_cards'] ?? 0);
            $mins    = (int)($data['minutes_played'] ?? 0);
            $rating  = floatval($data['rating'] ?? 0);
            $notes   = $db->real_escape_string($data['notes'] ?? '');

            // Only save if at least one stat was entered
            if ($goals || $assists || $yellows || $reds || $mins || $rating) {
                $ratingVal = $rating > 0 ? $rating : 'NULL';
                $db->query("INSERT INTO match_stats (player_id, match_id, goals, assists, yellow_cards, red_cards, minutes_played, rating, notes)
                            VALUES ($pid, $matchId, $goals, $assists, $yellows, $reds, $mins, $ratingVal, '$notes')
                            ON DUPLICATE KEY UPDATE
                            goals=$goals, assists=$assists, yellow_cards=$yellows,
                            red_cards=$reds, minutes_played=$mins, rating=$ratingVal, notes='$notes'");
            }
        }
        header("Location: index.php?msg=saved"); exit;
    }
    $selectedMatchId = (int)($_POST['match_id'] ?? 0);
}

// Load players for the stats form
$players = $db->query("SELECT * FROM players WHERE status='Active' ORDER BY position, name");

// If a match is selected, load existing stats
$existingStats = [];
if ($selectedMatchId) {
    $res = $db->query("SELECT * FROM match_stats WHERE match_id=$selectedMatchId");
    while ($r = $res->fetch_assoc()) {
        $existingStats[$r['player_id']] = $r;
    }
}

$pageTitle = 'Log Match Stats';
require_once '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-pencil-square"></i>Log Match Stats</h1>
    <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php foreach ($errors as $e): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="card mb-4">
    <div class="card-body">
        <label class="form-label fw-semibold">Select Match</label>
        <select id="matchSelect" class="form-select" style="max-width:400px"
                onchange="window.location='log.php?match_id='+this.value">
            <option value="">— Choose a match —</option>
            <?php 
            $allMatches->data_seek(0);
            while ($m = $allMatches->fetch_assoc()): ?>
                <option value="<?= $m['id'] ?>" <?= $selectedMatchId == $m['id'] ? 'selected' : '' ?>>
                    vs <?= htmlspecialchars($m['opponent']) ?> — <?= date('d M Y', strtotime($m['match_date'])) ?> (<?= $m['status'] ?>)
                </option>
            <?php endwhile; ?>
        </select>
    </div>
</div>

<?php if ($selectedMatchId): ?>
<form method="POST">
    <input type="hidden" name="match_id" value="<?= $selectedMatchId ?>">
    <div class="card">
        <div class="card-header">
            <i class="bi bi-table me-2 text-primary"></i>
            Enter stats per player — leave fields as 0 if not applicable
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Player</th>
                            <th class="text-center" style="width:70px">Goals</th>
                            <th class="text-center" style="width:70px">Assists</th>
                            <th class="text-center" style="width:70px">Mins</th>
                            <th class="text-center" style="width:60px">🟨</th>
                            <th class="text-center" style="width:60px">🟥</th>
                            <th style="width:120px">Rating</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    $players->data_seek(0);
                    while ($p = $players->fetch_assoc()):
                        $e = $existingStats[$p['id']] ?? [];
                    ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="player-avatar" style="width:30px;height:30px;font-size:0.7rem">
                                        <?= strtoupper(substr($p['name'],0,2)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold small"><?= htmlspecialchars($p['name']) ?></div>
                                        <div class="text-muted" style="font-size:0.7rem"><?= $p['position'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><input type="number" name="stats[<?= $p['id'] ?>][goals]" class="form-control form-control-sm text-center" min="0" value="<?= $e['goals'] ?? 0 ?>"></td>
                            <td><input type="number" name="stats[<?= $p['id'] ?>][assists]" class="form-control form-control-sm text-center" min="0" value="<?= $e['assists'] ?? 0 ?>"></td>
                            <td><input type="number" name="stats[<?= $p['id'] ?>][minutes_played]" class="form-control form-control-sm text-center" min="0" max="120" value="<?= $e['minutes_played'] ?? 0 ?>"></td>
                            <td><input type="number" name="stats[<?= $p['id'] ?>][yellow_cards]" class="form-control form-control-sm text-center" min="0" max="2" value="<?= $e['yellow_cards'] ?? 0 ?>"></td>
                            <td><input type="number" name="stats[<?= $p['id'] ?>][red_cards]" class="form-control form-control-sm text-center" min="0" max="1" value="<?= $e['red_cards'] ?? 0 ?>"></td>
                            <td>
                                <select name="stats[<?= $p['id'] ?>][rating]" class="form-select form-select-sm">
                                    <option value="0">—</option>
                                    <?php for ($r = 10; $r >= 1; $r--): 
                                        $rv = number_format($r, 1);
                                        $sel = isset($e['rating']) && number_format($e['rating'],1) == $rv ? 'selected' : '';
                                    ?>
                                        <option value="<?= $rv ?>" <?= $sel ?>><?= $rv ?></option>
                                    <?php endfor; ?>
                                </select>
                            </td>
                            <td><input type="text" name="stats[<?= $p['id'] ?>][notes]" class="form-control form-control-sm" placeholder="optional..." value="<?= htmlspecialchars($e['notes'] ?? '') ?>"></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-save me-2"></i>Save All Stats
            </button>
        </div>
    </div>
</form>
<?php else: ?>
    <div class="text-center text-muted py-5">
        <i class="bi bi-arrow-up-circle" style="font-size:2rem"></i>
        <p class="mt-2">Select a match above to log player statistics</p>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
