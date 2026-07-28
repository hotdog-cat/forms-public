<?php

use FormsPublic\Core\Session;

$basePath = rtrim((string) $config['base_path'], '/');
$currentPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$onHistory = str_ends_with(rtrim($currentPath, '/'), '/history');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Employee Forms') ?> · HR Loop</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath) ?>/assets/css/app.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="<?= htmlspecialchars($basePath) ?>/">
            <span class="brand-mark">HR</span>
            <span><strong>HR Loop</strong><small>Employee Forms</small></span>
        </a>
        <nav aria-label="Main navigation">
            <a class="<?= !$onHistory ? 'active' : '' ?>" href="<?= htmlspecialchars($basePath) ?>/">Form Library</a>
            <a class="<?= $onHistory ? 'active' : '' ?>" href="<?= htmlspecialchars($basePath) ?>/history">My History</a>
        </nav>
    </header>
    <main class="page-shell">
        <?= $content ?>
    </main>
    <footer class="site-footer">
        <p>&copy; <?= date('Y') ?> HR Loop. Employee form requests are securely stored in HRIS.</p>
    </footer>
</body>
</html>
