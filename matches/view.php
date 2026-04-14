<?php
$rootPath = '../';
require_once '../includes/db.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$match = $db->query("SELECT * FROM matches WHERE id=$id")->fetch_assoc();
if (!$match) { header('Location: index.php'); exit; }

// Availability with player info
$availability = $db->query("
    SELECT p.id as player_id, p.name, p.position, p.jersey_number,
           COALESCE(a.status, 'Not Set') as avail_status, a.reason
    FROM players p
    LEFT JOIN availability a ON a.player_id = p.id AND a.match_id = $id
    WHERE p.status = 'Active'
    ORDER BY p.position, p.name
");

// Match stats
$stats = $db->query("
    SELECT ms.*, p.name, p.position
    FROM match_stats ms
    JOIN players p ON p.id = ms.player_id
    WHERE ms.match_id = $id
    ORDER BY ms.goals DESC
");

$pageTitle = 'vs ' . $match['opponent'];
require_once '../includes/header.php';

function posClass($pos) {
    return match($pos) { 'Goalkeeper'=>'pos-gk','Defender'=>'pos-def','Midfielder'=>'pos-mid','Forward'=>'pos-fwd', default=>'' };
}
?>

<div class="page-header">
    <h1><i class="bi bi-calendar-event-fill"></i>vs <?= htmlspecialchars($match['opponent']) ?></h1>
    <div class="d-flex gap-2">
        <a href="edit.php?id=<?= $id ?>" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-2 text-primary"></i>Match Details</div>
            <div class="card-body small">
                <div class="mb-2"><i class="bi bi-calendar3 me-2 text-muted"></i><?= date('D, d M Y', strtotime($match['match_date'])) ?></div>
                <?php if ($match['match_time']): ?>
                    <div class="mb-2"><i class="bi bi-clock me-2 text-muted"></i><?= date('H:i', strtotime($match['match_time'])) ?></div>
                <?php endif; ?>
                <?php if ($match['location']): ?>
                    <div class="mb-2"><i class="bi bi-geo-alt me-2 text-muted"></i><?= htmlspecialchars($match['location']) ?></div>
                <?php endif; ?>
                <div class="mb-2"><i class="bi bi-house me-2 text-muted"></i><?= $match['home_away'] ?></div>
                <div class="mb-2">
                    <span class="badge-position status-<?= strtolower($match['status']) ?>"><?= $match['status'] ?></span>
                </div>
                <?php if ($match['status'] === 'Completed'): ?>
                    <hr>
                    <div class="text-center">
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:2px">
                            <?= $match['goals_for'] ?> – <?= $match['goals_against'] ?>
                        </div>
                        <?php
                        $gf = $match['goals_for']; $ga = $match['goals_against'];
                        if ($gf > $ga) echo '<span class="badge-position status-active">WIN</span>';
                        elseif ($gf == $ga) echo '<span class="badge-position pos-gk">DRAW</span>';
                        else echo '<span class="badge-position status-injured">LOSS</span>';
                        ?>
                    </div>
                <?php endif; ?>
                <?php if ($match['notes']): ?>
                    <hr>
                    <p class="text-muted"><?= nl2br(htmlspecialchars($match['notes'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-8 d-flex flex-column gap-4">
        <!-- Availability -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-person-check me-2 text-success"></i>Player Availability</span>
                <a href="../availability/index.php?match_id=<?= $id ?>" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Player</th><th>Position</th><th>Status</th><th>Reason</th></tr></thead>
                    <tbody>
                    <?php while ($a = $availability->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="player-avatar" style="width:28px;height:28px;font-size:0.7rem">
                                        <?= strtoupper(substr($a['name'],0,2)) ?>
                                    </div>
                                    <?= htmlspecialchars($a['name']) ?>
                                </div>
                            </td>
                            <td><span class="badge-position <?= posClass($a['position']) ?> small"><?= $a['position'] ?></span></td>
                            <td>
                                <?php $icon = match($a['avail_status']) {
                                    'Available'   => '<i class="bi bi-check-circle-fill text-success"></i>',
                                    'Unavailable' => '<i class="bi bi-x-circle-fill text-danger"></i>',
                                    'Maybe'       => '<i class="bi bi-question-circle-fill text-warning"></i>',
                                    default       => '<i class="bi bi-dash-circle text-muted"></i>'
                                }; echo $icon . ' ' . $a['avail_status']; ?>
                            </td>
                            <td class="text-muted small"><?= htmlspecialchars($a['reason'] ?? '—') ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Match Stats -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart me-2 text-primary"></i>Match Statistics</span>
                <a href="../stats/log.php?match_id=<?= $id ?>" class="btn btn-sm btn-outline-primary">Log Stats</a>
            </div>
            <div class="card-body p-0">
                <?php if ($stats->num_rows === 0): ?>
                    <div class="text-center text-muted py-4 small">No stats logged yet. <a href="../stats/log.php?match_id=<?= $id ?>">Log stats →</a></div>
                <?php else: ?>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Player</th><th class="text-center">Goals</th><th class="text-center">Assists</th><th class="text-center">Mins</th><th class="text-center">🟨</th><th class="text-center">🟥</th></tr></thead>
                        <tbody>
                        <?php while ($s = $stats->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['name']) ?></td>
                                <td class="text-center fw-bold text-success"><?= $s['goals'] ?></td>
                                <td class="text-center"><?= $s['assists'] ?></td>
                                <td class="text-center text-muted"><?= $s['minutes_played'] ?: '—' ?></td>
                                <td class="text-center"><?= $s['yellow_cards'] ?: '—' ?></td>
                                <td class="text-center"><?= $s['red_cards'] ?: '—' ?></td>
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
