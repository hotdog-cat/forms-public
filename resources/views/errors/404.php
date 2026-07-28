<?php $basePath = rtrim((string) $config['base_path'], '/'); ?>
<div class="empty-state">
    <span class="eyebrow">404 error</span>
    <h1>Page not found</h1>
    <p>The page or employee form you requested is not available.</p>
    <a class="button button-primary" href="<?= htmlspecialchars($basePath) ?>/">Return to Form Library</a>
</div>
