<?php
$pageTitle = 'Training';
$rootPath = '../';
require_once '../includes/db.php';
require_once '../includes/header.php';

$db = getDB();

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->query("DELETE FROM training WHERE id=" . (int)$_GET['delete']);
    header('Location: index.php?msg=deleted'); exit;
}

$msg = $_GET['msg'] ?? '';
$sessions = $db->query("SELECT t.*, COUNT(a.id) as total_players, SUM(a.present) as attended
                         FROM training t
                         LEFT JOIN attendance a ON a.training_id = t.id
                         GROUP BY t.id
                         ORDER BY t.training_date DESC");
?>

<div class="page-header">
    <h1><i class="bi bi-activity"></i>Training Sessions</h1>
    <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Add Session</a>
</div>

<?php if ($msg === 'saved'): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Session saved.</div>
<?php elseif ($msg === 'deleted'): ?>
    <div class="alert alert-danger"><i class="bi bi-trash me-2"></i>Session deleted.</div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr><th>Date</th><th>Topic</th><th>Location</th><th>Time</th><th>Attendance</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if ($sessions->num_rows === 0): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No sessions yet. <a href="add.php">Add one →</a></td></tr>
                <?php else: ?>
                    <?php while ($s = $sessions->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= date('D, d M Y', strtotime($s['training_date'])) ?></div>
                            <?php if ($s['training_date'] >= date('Y-m-d')): ?>
                                <span class="badge-position status-scheduled small">Upcoming</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($s['topic'] ?? 'Training Session') ?></td>
                        <td class="text-muted small"><?= htmlspecialchars($s['location'] ?? '—') ?></td>
                        <td class="text-muted small"><?= $s['training_time'] ? date('H:i', strtotime($s['training_time'])) : '—' ?></td>
                        <td>
                            <?php if ($s['total_players'] > 0): ?>
                                <span class="fw-semibold text-success"><?= $s['attended'] ?></span>
                                <span class="text-muted small">/ <?= $s['total_players'] ?></span>
                            <?php else: ?>
                                <span class="text-muted small">Not marked</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="view.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary" title="Mark Attendance">
                                    <i class="bi bi-person-check"></i>
                                </a>
                                <a href="index.php?delete=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete"
                                   onclick="return confirm('Delete this session?')">
                                    <i class="bi bi-trash"></i>
                                </a>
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
