<?php
$pageTitle = 'Players';
$rootPath = '../';
require_once '../includes/db.php';
require_once '../includes/header.php';

$db = getDB();

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->query("DELETE FROM players WHERE id = $id");
    header('Location: index.php?msg=deleted');
    exit;
}

$msg = $_GET['msg'] ?? '';
$players = $db->query("SELECT * FROM players ORDER BY status ASC, position ASC, name ASC");

function posClass($pos) {
    return match($pos) {
        'Goalkeeper' => 'pos-gk',
        'Defender'   => 'pos-def',
        'Midfielder' => 'pos-mid',
        'Forward'    => 'pos-fwd',
        default      => ''
    };
}
?>

<div class="page-header">
    <h1><i class="bi bi-people-fill"></i>Players</h1>
    <a href="add.php" class="btn btn-primary"><i class="bi bi-person-plus-fill me-2"></i>Add Player</a>
</div>

<?php if ($msg === 'saved'): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Player saved successfully.</div>
<?php elseif ($msg === 'deleted'): ?>
    <div class="alert alert-danger"><i class="bi bi-trash me-2"></i>Player deleted.</div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Player</th>
                        <th>Position</th>
                        <th>Jersey</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($players->num_rows === 0): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No players added yet. <a href="add.php">Add your first player →</a></td></tr>
                <?php else: ?>
                    <?php while ($p = $players->fetch_assoc()): ?>
                    <tr>
                        <td class="text-muted small"><?= $p['id'] ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="player-avatar"><?= strtoupper(substr($p['name'], 0, 2)) ?></div>
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($p['name']) ?></div>
                                    <?php if ($p['email']): ?>
                                        <div class="text-muted small"><?= htmlspecialchars($p['email']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge-position <?= posClass($p['position']) ?>">
                                <?= htmlspecialchars($p['position']) ?>
                            </span>
                        </td>
                        <td><?= $p['jersey_number'] ? '#' . $p['jersey_number'] : '—' ?></td>
                        <td class="text-muted small"><?= htmlspecialchars($p['contact'] ?? '—') ?></td>
                        <td>
                            <span class="badge badge-position status-<?= strtolower($p['status']) ?>">
                                <?= $p['status'] ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="view.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="index.php?delete=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete"
                                   onclick="return confirm('Delete <?= htmlspecialchars(addslashes($p['name'])) ?>?')">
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
