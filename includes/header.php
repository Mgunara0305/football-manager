<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : '' ?>FC Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= $rootPath ?? '' ?>assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="<?= $rootPath ?? '' ?>index.php">
            <i class="bi bi-shield-fill-check me-2"></i>FC Manager
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav ms-auto gap-1">
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], 'index.php') !== false && !strpos($_SERVER['PHP_SELF'], '/players') && !strpos($_SERVER['PHP_SELF'], '/matches') && !strpos($_SERVER['PHP_SELF'], '/training') && !strpos($_SERVER['PHP_SELF'], '/stats')) ? 'active' : '' ?>" 
                       href="<?= $rootPath ?? '' ?>index.php">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], '/players') !== false ? 'active' : '' ?>" 
                       href="<?= $rootPath ?? '' ?>players/index.php">
                        <i class="bi bi-people-fill me-1"></i>Players
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], '/matches') !== false ? 'active' : '' ?>" 
                       href="<?= $rootPath ?? '' ?>matches/index.php">
                        <i class="bi bi-calendar-event-fill me-1"></i>Matches
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], '/training') !== false ? 'active' : '' ?>" 
                       href="<?= $rootPath ?? '' ?>training/index.php">
                        <i class="bi bi-activity me-1"></i>Training
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], '/stats') !== false ? 'active' : '' ?>" 
                       href="<?= $rootPath ?? '' ?>stats/index.php">
                        <i class="bi bi-bar-chart-fill me-1"></i>Stats
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="main-content">
