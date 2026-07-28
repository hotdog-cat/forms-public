<?php $basePath = rtrim((string) $config['base_path'], '/'); ?>
<?php
$formAccents = [
    'leave' => '#2563eb',
    'overtime' => '#7c3aed',
    'undertime' => '#db2777',
    'tardiness' => '#ea580c',
    'official-business' => '#0891b2',
    'civilian-pass' => '#0f766e',
    'gate-pass' => '#16a34a',
    'access-pass' => '#4f46e5',
    'temporary-entry-pass' => '#0284c7',
    'vehicle-use' => '#ca8a04',
    'work-permit' => '#dc2626',
    'manpower-request' => '#9333ea',
    'cash-loan' => '#059669',
    'cash-advance' => '#0d9488',
    'medical-assistance' => '#e11d48',
    'coe-requisition' => '#2563eb',
    'supply-requisition' => '#c2410c',
    'manhours-adjustment' => '#6366f1',
    'materials-pull-out' => '#475569',
];
?>

<?php if ($success): ?>
    <div class="alert alert-success" role="status">
        <strong>Submission received.</strong>
        <span><?= htmlspecialchars((string) $success) ?></span>
    </div>
<?php endif; ?>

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
            $accent = $formAccents[$code] ?? '#2563eb';
            ?>
            <a class="form-card is-clickable"
               style="--accent: <?= htmlspecialchars($accent) ?>"
               href="<?= htmlspecialchars($basePath) ?>/forms/<?= urlencode($code) ?>">
                <div class="form-card-top">
                    <span class="form-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M6 2h9l5 5v15H6V2Zm8 1.5V8h4.5L14 3.5ZM8 12h8v2H8v-2Zm0 4h8v2H8v-2Z"/>
                        </svg>
                    </span>
                    <?php if (!empty($form['restricted'])): ?>
                        <span class="restricted-badge">Restricted</span>
                    <?php endif; ?>
                </div>
                <h2><?= htmlspecialchars($title) ?></h2>
                <p><?= htmlspecialchars($description) ?></p>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
