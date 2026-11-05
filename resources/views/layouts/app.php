<?php
$basePath = rtrim((string) $config['base_path'], '/');
$assetPath = rtrim((string) ($config['asset_path'] ?? $config['base_path']), '/');
$cssVersion = (string) (@filemtime(dirname(__DIR__, 3).'/public/assets/css/app.css') ?: time());
$themeScriptVersion = (string) (@filemtime(dirname(__DIR__, 3).'/public/assets/js/theme.js') ?: time());
$showInquiry = !empty($showInquiry);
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
    <script>
        (() => {
            try {
                const savedTheme = localStorage.getItem('forms-theme');
                const theme = savedTheme === 'light' || savedTheme === 'dark'
                    ? savedTheme
                    : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.dataset.theme = theme;
            } catch (error) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>
    <link rel="stylesheet" href="<?= htmlspecialchars($assetPath) ?>/assets/css/app.css?v=<?= urlencode($cssVersion) ?>">
    <script src="<?= htmlspecialchars($assetPath) ?>/assets/js/theme.js?v=<?= urlencode($themeScriptVersion) ?>" defer></script>
</head>
<body<?= isset($pageShellClass) ? ' class="'.htmlspecialchars((string) $pageShellClass).'-body"' : '' ?>>
    <header class="site-header">
        <div class="site-header-inner">
            <a class="brand" href="<?= htmlspecialchars($basePath) ?>/">
                <strong data-page-heading><?= htmlspecialchars($pageTitle ?? 'Choose a form to submit') ?></strong>
            </a>
            <div class="site-header-actions">
            <?php if ($showInquiry): ?>
                <button class="header-inquiry-button" type="button" data-open-inquiry aria-haspopup="dialog" aria-controls="inquiry-dialog">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v12H8l-4 4V4Zm4 5h8M8 12h5"/></svg>
                    <span data-inquiry-button-label>Inquiry</span>
                </button>
            <?php endif; ?>
            <button class="theme-toggle" type="button" role="switch" data-theme-toggle aria-label="Dark mode" aria-checked="false" title="Turn on dark mode">
                <svg class="theme-toggle-moon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M20.25 15.48A8.5 8.5 0 0 1 8.52 3.75 8.5 8.5 0 1 0 20.25 15.48Z"/>
                </svg>
                <svg class="theme-toggle-sun" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 4V2m0 20v-2m8-8h2M2 12h2m13.66-5.66 1.42-1.42M4.92 19.08l1.42-1.42m11.32 0 1.42 1.42M4.92 4.92l1.42 1.42M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z"/>
                </svg>
                <span class="theme-toggle-label" data-theme-label>Dark mode</span>
            </button>
            </div>
        </div>
    </header>
    <main class="page-shell<?= isset($pageShellClass) ? ' '.htmlspecialchars((string) $pageShellClass) : '' ?>">
        <?= $content ?>
    </main>
    <footer class="site-footer">
        <p>&copy; <?= date('Y') ?> HR Loop. Employee form requests are securely stored in HRIS.</p>
    </footer>
</body>
</html>
