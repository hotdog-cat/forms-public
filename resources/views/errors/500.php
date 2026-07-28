<?php $basePath = rtrim((string) $config['base_path'], '/'); ?>
<div class="empty-state">
    <span class="eyebrow">Portal unavailable</span>
    <h1>Something went wrong</h1>
    <p>The employee forms portal could not complete your request. Please try again shortly.</p>
    <a class="button button-primary" href="<?= htmlspecialchars($basePath) ?>/">Try again</a>
</div>
