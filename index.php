<?php
$pageTitle = 'Dashboard';
$rootPath = '';
require_once 'includes/db.php';
require_once 'includes/header.php';

$db = getDB();

// Fetch summary stats
$stats = [];
$stats['players']  = $db->query("SELECT COUNT(*) FROM players WHERE status = 'Active'")->fetch_row()[0];
$stats['injured']  = $db->query("SELECT COUNT(*) FROM players WHERE status = 'Injured'")->fetch_row()[0];
$stats['matches']  = $db->query("SELECT COUNT(*) FROM matches WHERE status = 'Scheduled' AND match_date >= CURRENT_DATE")->fetch_row()[0];
$stats['training'] = $db->query("SELECT COUNT(*) FROM training WHERE training_date >= CURRENT_DATE")->fetch_row()[0];

// Win/loss record
$completed = $db->query("SELECT goals_for, goals_against FROM matches WHERE status = 'Completed'");
$wins = $draws = $losses = 0;
while ($m = $completed->fetch_assoc()) {
    if ($m['goals_for'] > $m['goals_against']) $wins++;
    elseif ($m['goals_for'] == $m['goals_against']) $draws++;
    else $losses++;
}

// Upcoming matches
$upcoming = $db->query("
    SELECT m.*, 
           COUNT(a.id) as available_count
    FROM matches m
    LEFT JOIN availability a ON a.match_id = m.id AND a.status = 'Available'
    WHERE m.status = 'Scheduled' AND m.match_date >= CURRENT_DATE
    ORDER BY m.match_date ASC
    LIMIT 3
");

// Next training
$nextTraining = $db->query("
    SELECT * FROM training WHERE training_date >= CURRENT_DATE ORDER BY training_date ASC LIMIT 1
")->fetch_assoc();

// Top scorers
$topScorers = $db->query("
    SELECT p.name, p.position, SUM(ms.goals) as total_goals, SUM(ms.assists) as total_assists
    FROM match_stats ms
    JOIN players p ON p.id = ms.player_id
    GROUP BY p.id
    ORDER BY total_goals DESC, total_assists DESC
    LIMIT 5
");
?>

<div class="page-header">
    <h1><i class="bi bi-speedometer2"></i>Dashboard</h1>
    <span class="text-muted"><?= date('l, d F Y') ?></span>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-people-fill"></i></div>
            <div>
                <div class="stat-number"><?= $stats['players'] ?></div>
                <div class="stat-label">Active Players</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-calendar-event-fill"></i></div>
            <div>
                <div class="stat-number"><?= $stats['matches'] ?></div>
                <div class="stat-label">Upcoming Matches</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="bi bi-activity"></i></div>
            <div>
                <div class="stat-number"><?= $stats['training'] ?></div>
                <div class="stat-label">Upcoming Sessions</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon red"><i class="bi bi-bandaid-fill"></i></div>
            <div>
                <div class="stat-number"><?= $stats['injured'] ?></div>
                <div class="stat-label">Injured Players</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Upcoming Matches -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-event text-success me-2"></i>Upcoming Matches</span>
                <a href="matches/add.php" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Match</a>
            </div>
            <div class="card-body p-0">
                <?php if ($upcoming->num_rows === 0): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-calendar-x" style="font-size:2rem"></i>
                        <p class="mt-2">No upcoming matches scheduled</p>
                        <a href="matches/add.php" class="btn btn-primary btn-sm">Schedule a Match</a>
                    </div>
                <?php else: ?>
                    <div class="p-3 d-flex flex-column gap-3">
                    <?php while ($match = $upcoming->fetch_assoc()): ?>
                        <div class="match-card">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="match-vs">vs <?= htmlspecialchars($match['opponent']) ?></div>
                                    <div class="text-muted small mt-1">
                                        <i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y', strtotime($match['match_date'])) ?>
                                        <?php if ($match['match_time']): ?>
                                            &nbsp;·&nbsp;<i class="bi bi-clock me-1"></i><?= date('H:i', strtotime($match['match_time'])) ?>
                                        <?php endif; ?>
                                        <?php if ($match['location']): ?>
                                            &nbsp;·&nbsp;<i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($match['location']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge badge-position <?= $match['home_away'] === 'Home' ? 'pos-mid' : 'pos-def' ?>">
                                        <?= $match['home_away'] ?>
                                    </span>
                                    <div class="text-muted small mt-1">
                                        <i class="bi bi-check-circle text-success me-1"></i><?= $match['available_count'] ?> available
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2 d-flex gap-2">
                                <a href="matches/view.php?id=<?= $match['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye me-1"></i>View
                                </a>
                                <a href="availability/index.php?match_id=<?= $match['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-person-check me-1"></i>Availability
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right column -->
    <div class="col-lg-4 d-flex flex-column gap-4">
        <!-- Record -->
        <div class="card">
            <div class="card-header"><i class="bi bi-trophy text-warning me-2"></i>Season Record</div>
            <div class="card-body">
                <div class="d-flex justify-content-around text-center">
                    <div>
                        <div class="stat-number text-success"><?= $wins ?></div>
                        <div class="stat-label">Wins</div>
                    </div>
                    <div>
                        <div class="stat-number text-warning"><?= $draws ?></div>
                        <div class="stat-label">Draws</div>
                    </div>
                    <div>
                        <div class="stat-number text-danger"><?= $losses ?></div>
                        <div class="stat-label">Losses</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Next Training -->
        <div class="card">
            <div class="card-header"><i class="bi bi-activity text-warning me-2"></i>Next Training</div>
            <div class="card-body">
                <?php if ($nextTraining): ?>
                    <div class="fw-semibold"><?= htmlspecialchars($nextTraining['topic'] ?? 'Training Session') ?></div>
                    <div class="text-muted small mt-1">
                        <i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y', strtotime($nextTraining['training_date'])) ?><br>
                        <?php if ($nextTraining['training_time']): ?>
                            <i class="bi bi-clock me-1"></i><?= date('H:i', strtotime($nextTraining['training_time'])) ?><br>
                        <?php endif; ?>
                        <?php if ($nextTraining['location']): ?>
                            <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($nextTraining['location']) ?>
                        <?php endif; ?>
                    </div>
                    <a href="training/view.php?id=<?= $nextTraining['id'] ?>" class="btn btn-sm btn-outline-primary mt-3">
                        <i class="bi bi-person-check me-1"></i>Mark Attendance
                    </a>
                <?php else: ?>
                    <p class="text-muted mb-2">No sessions scheduled.</p>
                    <a href="training/add.php" class="btn btn-sm btn-primary">Schedule Training</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Top Scorers -->
        <div class="card">
            <div class="card-header"><i class="bi bi-bar-chart text-success me-2"></i>Top Scorers</div>
            <div class="card-body p-0">
                <?php if ($topScorers->num_rows === 0): ?>
                    <div class="text-center text-muted py-3 small">No match stats logged yet</div>
                <?php else: ?>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Player</th><th class="text-center">G</th><th class="text-center">A</th></tr></thead>
                        <tbody>
                        <?php while ($s = $topScorers->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="player-avatar" style="width:28px;height:28px;font-size:0.7rem">
                                            <?= strtoupper(substr($s['name'], 0, 2)) ?>
                                        </div>
                                        <?= htmlspecialchars($s['name']) ?>
                                    </div>
                                </td>
                                <td class="text-center fw-bold text-success"><?= $s['total_goals'] ?></td>
                                <td class="text-center text-muted"><?= $s['total_assists'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
