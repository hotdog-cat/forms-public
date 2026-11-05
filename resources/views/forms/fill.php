<?php

use FormsPublic\Core\Session;

$basePath = rtrim((string) $config['base_path'], '/');
$form = (array) ($formSession['form'] ?? []);
$employee = (array) ($formSession['employee'] ?? []);
$fields = (array) ($form['fields'] ?? []);
?>
<section class="form-heading">
    <div>
        <h1><?= htmlspecialchars((string) ($form['title'] ?? 'Employee Form')) ?></h1>
        <p>Complete the required information, then submit it to HRIS for approval.</p>
    </div>
</section>

<form class="native-form" method="post" action="<?= htmlspecialchars($basePath.$formPostPath) ?>" data-dynamic-form>
    <input type="hidden" name="_token" value="<?= htmlspecialchars(Session::token()) ?>">

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php require __DIR__.'/../partials/employee-lookup-panel.php'; ?>

    <section class="employee-summary">
        <div><span>Employee</span><strong><?= htmlspecialchars((string) ($employee['name'] ?? '')) ?></strong></div>
        <div><span>Employee ID</span><strong><?= htmlspecialchars((string) ($employee['employee_id'] ?? '')) ?></strong></div>
        <div><span>Company</span><strong><?= htmlspecialchars((string) ($employee['company'] ?? 'Not set')) ?></strong></div>
        <div><span>Department</span><strong><?= htmlspecialchars((string) ($employee['department'] ?? 'Not set')) ?></strong></div>
        <div><span>Position</span><strong><?= htmlspecialchars((string) ($employee['position'] ?? 'Not set')) ?></strong></div>
    </section>

    <section class="form-panel">
        <div class="form-fields">
            <?php foreach ($fields as $field): ?>
                <?php require __DIR__.'/../partials/field.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="form-actions">
        <a class="button button-secondary" href="<?= htmlspecialchars($basePath) ?>/">Cancel</a>
        <button class="button button-primary" type="submit" data-loading-text="Submitting..." <?= empty($isEmployeeVerified) ? 'disabled' : '' ?>>Submit form</button>
    </div>
</form>

<script src="<?= htmlspecialchars(rtrim((string) ($config['asset_path'] ?? $basePath), '/')) ?>/assets/js/forms.js?v=<?= urlencode((string) (@filemtime(dirname(__DIR__, 2).'/public/assets/js/forms.js') ?: time())) ?>" defer></script>
