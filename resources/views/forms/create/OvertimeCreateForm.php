<?php

use FormsPublic\Core\Session;

$basePath = rtrim((string) $config['base_path'], '/');
$form = (array) ($formSession['form'] ?? []);
$employee = (array) ($formSession['employee'] ?? []);
$fields = (array) ($form['fields'] ?? []);
?>
<div class="create-form-page overtime-create-form">
    <form class="form-shell" method="post" action="<?= htmlspecialchars($basePath.$formPostPath) ?>" data-dynamic-form data-overtime-form>
        <input type="hidden" name="_token" value="<?= htmlspecialchars(Session::token()) ?>">
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <?php require __DIR__.'/../../partials/employee-lookup-panel.php'; ?>

        <section class="panel employee-information-section">
            <div class="fields-grid employee-grid">
                <?php require __DIR__.'/../../partials/employee-information-fields.php'; ?>
            </div>
        </section>

        <section class="panel overtime-details-section">
            <div class="form-fields fields-grid">
                <?php foreach ($fields as $field): ?>
                    <?php require __DIR__.'/../../partials/field.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="form-actions">
            <a class="button button-secondary" href="<?= htmlspecialchars($basePath) ?>/">Cancel</a>
            <button class="button button-primary" type="submit" data-loading-text="Submitting..." <?= empty($isEmployeeVerified) ? 'disabled' : '' ?>>Submit</button>
        </div>
    </form>
</div>
<script src="<?= htmlspecialchars(rtrim((string) ($config['asset_path'] ?? $basePath), '/')) ?>/assets/js/forms.js?v=<?= urlencode((string) (@filemtime(dirname(__DIR__, 3).'/public/assets/js/forms.js') ?: time())) ?>" defer></script>
