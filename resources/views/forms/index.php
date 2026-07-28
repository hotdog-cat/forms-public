<?php $basePath = rtrim((string) $config['base_path'], '/'); ?>
<section class="hero">
    <div>
        <span class="eyebrow">Employee self-service</span>
        <h1>What would you like to submit?</h1>
        <p>Select a form, enter your employee ID, and complete your request in HRIS.</p>
    </div>
    <a class="button button-secondary" href="<?= htmlspecialchars($basePath) ?>/history">View my history</a>
</section>

<?php if ($loadError): ?>
    <div class="alert alert-error" role="alert">
        <strong>Form Library is temporarily unavailable.</strong>
        <span><?= htmlspecialchars($loadError) ?></span>
    </div>
<?php elseif ($forms === []): ?>
    <div class="empty-state">
        <h2>No forms are available</h2>
        <p>Please check again later or contact Human Resources.</p>
    </div>
<?php else: ?>
    <section class="form-grid" aria-label="Available employee forms">
        <?php foreach ($forms as $form): ?>
            <?php
            $title = (string) ($form['title'] ?? 'Employee Form');
            $code = (string) ($form['code'] ?? '');
            $description = (string) ($form['description'] ?? '');
            $words = preg_split('/\s+/', $title) ?: [];
            $initials = implode('', array_map(
                static fn (string $word): string => strtoupper(substr($word, 0, 1)),
                array_slice($words, 0, 2),
            ));
            ?>
            <a class="form-card" href="<?= htmlspecialchars($basePath) ?>/forms/<?= urlencode($code) ?>">
                <span class="form-icon" aria-hidden="true"><?= htmlspecialchars($initials) ?></span>
                <span class="form-card-copy">
                    <strong><?= htmlspecialchars($title) ?></strong>
                    <span><?= htmlspecialchars($description) ?></span>
                </span>
                <span class="card-action" aria-hidden="true">&rarr;</span>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
