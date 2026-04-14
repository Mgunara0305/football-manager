<?php
$pageTitle = 'Statistics';
$rootPath = '../';
require_once '../includes/db.php';
require_once '../includes/header.php';

$db = getDB();

// Top scorers
$topScorers = $db->query("
    SELECT p.id, p.name, p.position, p.jersey_number,
           SUM(ms.goals) as goals, SUM(ms.assists) as assists,
           SUM(ms.yellow_cards) as yellows, SUM(ms.red_cards) as reds,
           COUNT(ms.id) as matches_played,
           SUM(ms.minutes_played) as total_mins
    FROM players p
    JOIN match_stats ms ON ms.player_id = p.id
    GROUP BY p.id
    ORDER BY goals DESC, assists DESC
");

// Training attendance rate
$attendance = $db->query("
    SELECT p.id, p.name, p.position,
           COUNT(a.id) as sessions,
           SUM(a.present) as attended,
           ROUND(SUM(a.present) / COUNT(a.id) * 100) as rate
    FROM players p
    JOIN attendance a ON a.player_id = p.id
    GROUP BY p.id
    ORDER BY rate DESC, attended DESC
");

// Overall team stats
$team = $db->query("SELECT 
    COUNT(*) as total_matches,
    SUM(CASE WHEN status='Completed' THEN 1 ELSE 0 END) as played,
    SUM(CASE WHEN status='Completed' AND goals_for > goals_against THEN 1 ELSE 0 END) as wins,
    SUM(CASE WHEN status='Completed' AND goals_for = goals_against THEN 1 ELSE 0 END) as draws,
    SUM(CASE WHEN status='Completed' AND goals_for < goals_against THEN 1 ELSE 0 END) as losses,
    SUM(goals_for) as gf, SUM(goals_against) as ga
    FROM matches")->fetch_assoc();

function posClass($pos) {
    return match($pos) { 'Goalkeeper'=>'pos-gk','Defender'=>'pos-def','Midfielder'=>'pos-mid','Forward'=>'pos-fwd', default=>'' };
}
?>

<div class="page-header">
    <h1><i class="bi bi-bar-chart-fill"></i>Statistics</h1>
</div>

<!-- Team Summary -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-calendar-check"></i></div>
            <div><div class="stat-number"><?= $team['played'] ?></div><div class="stat-label">Played</div></div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-trophy"></i></div>
            <div><div class="stat-number text-success"><?= $team['wins'] ?></div><div class="stat-label">Wins</div></div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="bi bi-dash-circle"></i></div>
            <div><div class="stat-number text-warning"><?= $team['draws'] ?></div><div class="stat-label">Draws</div></div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="stat-card">
            <div class="stat-icon red"><i class="bi bi-x-circle"></i></div>
            <div><div class="stat-number text-danger"><?= $team['losses'] ?></div><div class="stat-label">Losses</div></div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-bullseye"></i></div>
            <div><div class="stat-number"><?= $team['gf'] ?></div><div class="stat-label">Goals For</div></div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="stat-card">
            <div class="stat-icon red"><i class="bi bi-shield-x"></i></div>
            <div><div class="stat-number"><?= $team['ga'] ?></div><div class="stat-label">Goals Against</div></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Player Performance -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart me-2 text-success"></i>Player Performance</span>
                <a href="log.php" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Log Stats</a>
            </div>
            <div class="card-body p-0">
                <?php if ($topScorers->num_rows === 0): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-bar-chart" style="font-size:2rem"></i>
                        <p class="mt-2">No match stats logged yet.</p>
                        <a href="log.php" class="btn btn-primary btn-sm">Log Match Stats</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Player</th>
                                    <th>Pos</th>
                                    <th class="text-center">MP</th>
                                    <th class="text-center">Goals</th>
                                    <th class="text-center">Assists</th>
                                    <th class="text-center">🟨</th>
                                    <th class="text-center">🟥</th>
                                    <th class="text-center">Mins</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php while ($s = $topScorers->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="player-avatar" style="width:30px;height:30px;font-size:0.7rem">
                                                <?= strtoupper(substr($s['name'],0,2)) ?>
                                            </div>
                                            <a href="../players/view.php?id=<?= $s['id'] ?>" class="text-decoration-none fw-semibold">
                                                <?= htmlspecialchars($s['name']) ?>
                                            </a>
                                        </div>
                                    </td>
                                    <td><span class="badge-position <?= posClass($s['position']) ?> small"><?= substr($s['position'],0,3) ?></span></td>
                                    <td class="text-center text-muted"><?= $s['matches_played'] ?></td>
                                    <td class="text-center fw-bold text-success"><?= $s['goals'] ?></td>
                                    <td class="text-center"><?= $s['assists'] ?></td>
                                    <td class="text-center text-warning"><?= $s['yellows'] ?: '—' ?></td>
                                    <td class="text-center text-danger"><?= $s['reds'] ?: '—' ?></td>
                                    <td class="text-center text-muted small"><?= $s['total_mins'] ?: '—' ?></td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Training Attendance -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-activity me-2 text-warning"></i>Training Attendance</div>
            <div class="card-body p-0">
                <?php if ($attendance->num_rows === 0): ?>
                    <div class="text-center text-muted py-4 small">No attendance recorded yet</div>
                <?php else: ?>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Player</th><th class="text-center">Sessions</th><th class="text-center">Rate</th></tr></thead>
                        <tbody>
                        <?php while ($a = $attendance->fetch_assoc()): 
                            $color = $a['rate'] >= 80 ? 'success' : ($a['rate'] >= 50 ? 'warning' : 'danger');
                        ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <div class="player-avatar" style="width:26px;height:26px;font-size:0.65rem">
                                            <?= strtoupper(substr($a['name'],0,2)) ?>
                                        </div>
                                        <span class="small"><?= htmlspecialchars($a['name']) ?></span>
                                    </div>
                                </td>
                                <td class="text-center small text-muted"><?= $a['attended'] ?>/<?= $a['sessions'] ?></td>
                                <td class="text-center">
                                    <span class="fw-bold text-<?= $color ?>"><?= $a['rate'] ?>%</span>
                                </td>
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
