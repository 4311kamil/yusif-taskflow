<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl = rtrim((string)preg_replace('#/(pages|actions)$#', '', $scriptDir), '/');
if ($baseUrl === '.') {
    $baseUrl = '';
}

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' - TaskFlow' : 'TaskFlow';
$navCounts = isset($navCounts) && is_array($navCounts) ? $navCounts : [];
$flash = pop_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#145348">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e($baseUrl) ?>/assets/css/style.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= e($baseUrl) ?>/pages/tasks.php">TaskFlow</a>
        <nav class="nav" aria-label="Main navigation">
            <a href="<?= e($baseUrl) ?>/pages/tasks.php" class="<?= $currentPage === 'tasks.php' ? 'is-active' : '' ?>">
                Tasks<?php if (isset($navCounts['total_active'])): ?><span class="nav-count"><?= (int)$navCounts['total_active'] ?></span><?php endif; ?>
            </a>
            <a href="<?= e($baseUrl) ?>/pages/create_task.php" class="<?= $currentPage === 'create_task.php' ? 'is-active' : '' ?>">
                Add task
            </a>
            <a href="<?= e($baseUrl) ?>/pages/analytics.php" class="<?= $currentPage === 'analytics.php' ? 'is-active' : '' ?>">
                Analytics
            </a>
            <a href="<?= e($baseUrl) ?>/pages/archive.php" class="<?= $currentPage === 'archive.php' ? 'is-active' : '' ?>">
                Archive<?php if (!empty($navCounts['archived'])): ?><span class="nav-count"><?= (int)$navCounts['archived'] ?></span><?php endif; ?>
            </a>
        </nav>
    </div>
</header>

<main class="page">
    <?php if ($flash !== null): ?>
        <div class="notice <?= $flash['type'] === 'error' ? 'notice-error' : 'notice-ok' ?>" role="status" aria-live="polite">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>
