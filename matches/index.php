<?php
$pageTitle = 'Matches';
$rootPath = '../';
require_once '../includes/db.php';
require_once '../includes/header.php';

$db = getDB();

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->query("DELETE FROM matches WHERE id=" . (int)$_GET['delete']);
    header('Location: index.php?msg=deleted'); exit;
}

$msg = $_GET['msg'] ?? '';
$matches = $db->query("SELECT * FROM matches ORDER BY match_date DESC");
?>

<div class="page-header">
    <h1><i class="bi bi-calendar-event-fill"></i>Matches</h1>
    <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Schedule Match</a>
</div>

<?php if ($msg === 'saved'): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Match saved.</div>
<?php elseif ($msg === 'deleted'): ?>
    <div class="alert alert-danger"><i class="bi bi-trash me-2"></i>Match deleted.</div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Opponent</th>
                        <th>Date & Time</th>
                        <th>Location</th>
                        <th>H/A</th>
                        <th>Result</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($matches->num_rows === 0): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No matches yet. <a href="add.php">Schedule your first match →</a></td></tr>
                <?php else: ?>
                    <?php while ($m = $matches->fetch_assoc()): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($m['opponent']) ?></td>
                        <td>
                            <div><?= date('D, d M Y', strtotime($m['match_date'])) ?></div>
                            <?php if ($m['match_time']): ?>
                                <div class="text-muted small"><?= date('H:i', strtotime($m['match_time'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted small"><?= htmlspecialchars($m['location'] ?? '—') ?></td>
                        <td>
                            <span class="badge-position <?= $m['home_away']==='Home'?'pos-mid':($m['home_away']==='Away'?'pos-def':'pos-gk') ?>">
                                <?= $m['home_away'] ?>
                            </span>
                        </td>
                        <td>
                            <?= $m['status']==='Completed' 
                                ? "<span class='fw-bold'>{$m['goals_for']} – {$m['goals_against']}</span>"
                                : '<span class="text-muted">—</span>' ?>
                        </td>
                        <td>
                            <span class="badge-position status-<?= strtolower($m['status']) ?>"><?= $m['status'] ?></span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="view.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                <a href="edit.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                <a href="index.php?delete=<?= $m['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete"
                                   onclick="return confirm('Delete this match?')"><i class="bi bi-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
