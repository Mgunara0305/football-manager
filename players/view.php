<?php
$rootPath = '../';
require_once '../includes/db.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$player = $db->query("SELECT * FROM players WHERE id = $id")->fetch_assoc();
if (!$player) { header('Location: index.php'); exit; }

// Stats summary
$stats = $db->query("
    SELECT SUM(goals) as goals, SUM(assists) as assists,
           SUM(yellow_cards) as yellows, SUM(red_cards) as reds,
           COUNT(*) as matches_played
    FROM match_stats WHERE player_id = $id
")->fetch_assoc();

// Training attendance
$attended  = $db->query("SELECT COUNT(*) FROM attendance WHERE player_id = $id AND present = 1")->fetch_row()[0];
$totalSess = $db->query("SELECT COUNT(*) FROM attendance WHERE player_id = $id")->fetch_row()[0];

// Recent match stats
$recent = $db->query("
    SELECT ms.*, m.opponent, m.match_date
    FROM match_stats ms
    JOIN matches m ON m.id = ms.match_id
    WHERE ms.player_id = $id
    ORDER BY m.match_date DESC
    LIMIT 5
");

$pageTitle = $player['name'];
require_once '../includes/header.php';

function posClass($pos) {
    return match($pos) { 'Goalkeeper'=>'pos-gk','Defender'=>'pos-def','Midfielder'=>'pos-mid','Forward'=>'pos-fwd', default=>'' };
}
?>

<div class="page-header">
    <h1><i class="bi bi-person-fill"></i><?= htmlspecialchars($player['name']) ?></h1>
    <div class="d-flex gap-2">
        <a href="edit.php?id=<?= $id ?>" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center pt-4">
                <div class="player-avatar mx-auto mb-3" style="width:72px;height:72px;font-size:1.5rem">
                    <?= strtoupper(substr($player['name'], 0, 2)) ?>
                </div>
                <h4 class="mb-1"><?= htmlspecialchars($player['name']) ?></h4>
                <span class="badge-position <?= posClass($player['position']) ?>"><?= $player['position'] ?></span>
                <?php if ($player['jersey_number']): ?>
                    <div class="text-muted mt-2">Jersey #<?= $player['jersey_number'] ?></div>
                <?php endif; ?>
                <hr>
                <div class="text-start small">
                    <?php if ($player['contact']): ?>
                        <div class="mb-2"><i class="bi bi-telephone me-2 text-muted"></i><?= htmlspecialchars($player['contact']) ?></div>
                    <?php endif; ?>
                    <?php if ($player['email']): ?>
                        <div class="mb-2"><i class="bi bi-envelope me-2 text-muted"></i><?= htmlspecialchars($player['email']) ?></div>
                    <?php endif; ?>
                    <?php if ($player['date_of_birth']): ?>
                        <div class="mb-2"><i class="bi bi-calendar me-2 text-muted"></i><?= date('d M Y', strtotime($player['date_of_birth'])) ?></div>
                    <?php endif; ?>
                    <div class="mb-2">
                        <i class="bi bi-circle-fill me-2 text-muted"></i>
                        <span class="badge-position status-<?= strtolower($player['status']) ?>"><?= $player['status'] ?></span>
                    </div>
                </div>
                <?php if ($player['notes']): ?>
                    <hr>
                    <p class="text-muted small text-start"><?= nl2br(htmlspecialchars($player['notes'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-8 d-flex flex-column gap-4">
        <!-- Career Stats -->
        <div class="card">
            <div class="card-header"><i class="bi bi-bar-chart me-2 text-success"></i>Career Stats</div>
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-4 col-md-2">
                        <div class="stat-number text-success"><?= $stats['goals'] ?? 0 ?></div>
                        <div class="stat-label">Goals</div>
                    </div>
                    <div class="col-4 col-md-2">
                        <div class="stat-number text-primary"><?= $stats['assists'] ?? 0 ?></div>
                        <div class="stat-label">Assists</div>
                    </div>
                    <div class="col-4 col-md-2">
                        <div class="stat-number"><?= $stats['matches_played'] ?? 0 ?></div>
                        <div class="stat-label">Matches</div>
                    </div>
                    <div class="col-4 col-md-2">
                        <div class="stat-number text-warning"><?= $stats['yellows'] ?? 0 ?></div>
                        <div class="stat-label">Yellows</div>
                    </div>
                    <div class="col-4 col-md-2">
                        <div class="stat-number text-danger"><?= $stats['reds'] ?? 0 ?></div>
                        <div class="stat-label">Reds</div>
                    </div>
                    <div class="col-4 col-md-2">
                        <div class="stat-number"><?= $totalSess > 0 ? $attended . '/' . $totalSess : '—' ?></div>
                        <div class="stat-label">Training</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Match Performance -->
        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Match Performance</div>
            <div class="card-body p-0">
                <?php if ($recent->num_rows === 0): ?>
                    <div class="text-center text-muted py-4 small">No match stats logged yet</div>
                <?php else: ?>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Opponent</th><th>Date</th><th class="text-center">G</th><th class="text-center">A</th><th class="text-center">Mins</th></tr></thead>
                        <tbody>
                        <?php while ($r = $recent->fetch_assoc()): ?>
                            <tr>
                                <td>vs <?= htmlspecialchars($r['opponent']) ?></td>
                                <td class="text-muted small"><?= date('d M', strtotime($r['match_date'])) ?></td>
                                <td class="text-center"><?= $r['goals'] ?></td>
                                <td class="text-center"><?= $r['assists'] ?></td>
                                <td class="text-center text-muted"><?= $r['minutes_played'] ?: '—' ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
