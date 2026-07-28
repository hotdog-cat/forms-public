<?php

use FormsPublic\Core\Session;

$basePath = rtrim((string) $config['base_path'], '/');
$form = (array) ($formSession['form'] ?? []);
$employee = (array) ($formSession['employee'] ?? []);
$fields = (array) ($form['fields'] ?? []);
?>
<div class="create-form-page overtime-create-form">
    <form class="form-shell" method="post" data-dynamic-form>
        <input type="hidden" name="_token" value="<?= htmlspecialchars(Session::token()) ?>">
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <section class="panel employee-information-section">
            <div class="panel-header"><div><span class="section-label">Employee Information</span><h2>Request Details</h2></div></div>
            <div class="fields-grid employee-grid">
                <?php require __DIR__.'/../../partials/employee-information-fields.php'; ?>
            </div>
        </section>

        <section class="panel overtime-details-section">
            <div class="panel-header"><div><span class="section-label">Overtime Schedule</span><h2>Rendered Hours</h2></div></div>
            <div class="form-fields fields-grid">
                <?php foreach ($fields as $field): ?>
                    <?php require __DIR__.'/../../partials/field.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>

        <?php require __DIR__.'/../../partials/approval-template.php'; ?>
        <div class="form-actions">
            <a class="button button-secondary" href="<?= htmlspecialchars($basePath) ?>/">Cancel</a>
            <button class="button button-primary" type="submit">Submit</button>
        </div>
    </form>
</div>
<script src="<?= htmlspecialchars(rtrim((string) ($config['asset_path'] ?? $basePath), '/')) ?>/assets/js/forms.js" defer></script>
