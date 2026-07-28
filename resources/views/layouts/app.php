<?php
$basePath = rtrim((string) $config['base_path'], '/');
$assetPath = rtrim((string) ($config['asset_path'] ?? $config['base_path']), '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Employee Forms') ?> &middot; HR Loop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,100..1000&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($assetPath) ?>/assets/css/app.css">
</head>
<body>
    <header class="site-header">
        <div class="site-header-inner">
            <a class="brand" href="<?= htmlspecialchars($basePath) ?>/">
                <strong><?= htmlspecialchars($pageTitle ?? 'Choose a form to submit') ?></strong>
            </a>
        </div>
    </header>
    <main class="page-shell">
        <?= $content ?>
    </main>
    <footer class="site-footer">
        <p>&copy; <?= date('Y') ?> HR Loop. Employee form requests are securely stored in HRIS.</p>
    </footer>
</body>
</html>
