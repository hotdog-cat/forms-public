<?php

use FormsPublic\Core\Session;

$basePath = rtrim((string) $config['base_path'], '/');
$form = (array) ($formSession['form'] ?? []);
$employee = (array) ($formSession['employee'] ?? []);
$fields = (array) ($form['fields'] ?? []);
$employmentStatus = (string) ($old['employment_status'] ?? $employee['employment_status'] ?? '');
$dateHired = (string) ($old['date_hired'] ?? $employee['date_hired'] ?? '');
$employmentStatusErrors = (array) ($errors['employment_status'] ?? []);
$dateHiredErrors = (array) ($errors['date_hired'] ?? []);
$cashLoanFieldAttribute = empty($isEmployeeVerified) ? 'disabled' : 'readonly';
?>
<div class="create-form-page cash-loan-create-form">
    <form class="form-shell" method="post" action="<?= htmlspecialchars($basePath.$formPostPath) ?>" data-dynamic-form>
        <input type="hidden" name="_token" value="<?= htmlspecialchars(Session::token()) ?>">
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php require __DIR__.'/../../partials/employee-lookup-panel.php'; ?>

        <section class="panel employee-information-section">
            <div class="fields-grid employee-grid">
                <?php require __DIR__.'/../../partials/employee-information-fields.php'; ?>
            </div>
        </section>
        <section class="panel cash-loan-details-section">
            <div class="form-fields fields-grid">
                <div class="native-field field-employment-status field-type-text">
                    <label class="field-label" for="field-employment-status">Employee Status</label>
                    <input
                        id="field-employment-status"
                        name="payload[employment_status]"
                        value="<?= htmlspecialchars($employmentStatus) ?>"
                        type="text"
                        placeholder="Not yet set"
                        class="<?= $employmentStatusErrors ? 'invalid' : '' ?>"
                        <?= $cashLoanFieldAttribute ?>
                    >
                    <?php if ($employmentStatusErrors): ?>
                        <small class="field-error"><?= htmlspecialchars((string) $employmentStatusErrors[0]) ?></small>
                    <?php endif; ?>
                </div>
                <div class="native-field field-date-hired field-type-date">
                    <label class="field-label" for="field-date-hired">Date Hired</label>
                    <input
                        id="field-date-hired"
                        name="payload[date_hired]"
                        value="<?= htmlspecialchars($dateHired) ?>"
                        type="date"
                        class="<?= $dateHiredErrors ? 'invalid' : '' ?>"
                        <?= $cashLoanFieldAttribute ?>
                    >
                    <?php if ($dateHiredErrors): ?>
                        <small class="field-error"><?= htmlspecialchars((string) $dateHiredErrors[0]) ?></small>
                    <?php endif; ?>
                </div>
                <?php foreach ($fields as $field): ?><?php require __DIR__.'/../../partials/field.php'; ?><?php endforeach; ?>
            </div>
        </section>
        <div class="form-actions"><a class="button button-secondary" href="<?= htmlspecialchars($basePath) ?>/">Cancel</a><button class="button button-primary" type="submit" data-loading-text="Submitting..." <?= empty($isEmployeeVerified) ? 'disabled' : '' ?>>Submit</button></div>
    </form>
</div>
<script src="<?= htmlspecialchars(rtrim((string) ($config['asset_path'] ?? $basePath), '/')) ?>/assets/js/forms.js?v=<?= urlencode((string) (@filemtime(dirname(__DIR__, 3).'/public/assets/js/forms.js') ?: time())) ?>" defer></script>
