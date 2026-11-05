<?php

$lookupEmployeeId = (string) ($employeeId ?? '');
$lookupError = (string) ($fieldError ?? '');
$verified = ! empty($isEmployeeVerified);
$confirmationForm = (array) ($form ?? $formSession['form'] ?? []);
$confirmationEmployee = (array) ($employee ?? $formSession['employee'] ?? []);
$lookupBasePath = rtrim((string) ($config['base_path'] ?? ''), '/');
$lookupFormCode = rawurlencode((string) ($confirmationForm['code'] ?? ''));
?>
<section class="panel employee-lookup-panel">
    <div class="employee-lookup-row">
        <label class="employee-lookup-field">
            <span>Employee ID or Name</span>
            <?php if (! $verified): ?>
                <input type="hidden" name="employee_company_code" value="" data-employee-lookup-company>
            <?php endif; ?>
            <input
                name="employee_id"
                value="<?= htmlspecialchars($lookupEmployeeId) ?>"
                type="text"
                inputmode="search"
                autocomplete="off"
                placeholder="Search by employee ID or name"
                maxlength="100"
                aria-autocomplete="list"
                aria-controls="employee-lookup-results"
                aria-expanded="false"
                data-employee-lookup-input
                data-employee-lookup-url="<?= htmlspecialchars($lookupBasePath.'/forms/'.$lookupFormCode.'/employees') ?>"
                <?= $verified ? 'readonly' : 'required autofocus' ?>
                class="<?= $lookupError !== '' ? 'invalid' : '' ?>"
            >
            <?php if ($lookupError !== ''): ?>
                <small class="field-error"><?= htmlspecialchars($lookupError) ?></small>
            <?php endif; ?>
            <?php if (! $verified): ?>
                <div
                    id="employee-lookup-results"
                    class="employee-lookup-results"
                    role="listbox"
                    aria-label="Matching employees"
                    data-employee-lookup-results
                    hidden
                ></div>
            <?php endif; ?>
        </label>
        <?php if (! $verified): ?>
            <button
                type="submit"
                data-employee-lookup-submit
                data-loading-text="Fetching..."
                hidden
            ></button>
        <?php else: ?>
            <div class="employee-lookup-status" role="status">Employee information loaded.</div>
        <?php endif; ?>
    </div>
</section>
<?php if ($verified): ?>
    <div class="submit-confirm-modal" data-submit-confirm-modal hidden>
        <div
            class="submit-confirm-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="submit-confirm-title"
            aria-describedby="submit-confirm-description"
        >
            <h2 id="submit-confirm-title">Submit this form?</h2>
            <p id="submit-confirm-description">Please confirm these details before sending your request.</p>
            <dl class="submit-confirm-summary">
                <div>
                    <dt>Name</dt>
                    <dd><?= htmlspecialchars((string) ($confirmationEmployee['name'] ?? 'Not set')) ?></dd>
                </div>
                <div>
                    <dt>Form</dt>
                    <dd><?= htmlspecialchars((string) ($confirmationForm['title'] ?? 'Employee Form')) ?></dd>
                </div>
            </dl>
            <div class="submit-confirm-details">
                <h3>Brief details</h3>
                <dl data-submit-confirm-details></dl>
            </div>
            <div class="submit-confirm-actions">
                <button class="button button-secondary" type="button" data-submit-confirm-cancel>Go back</button>
                <button class="button button-primary" type="button" data-submit-confirm-accept>Confirm &amp; submit</button>
            </div>
        </div>
    </div>
<?php endif; ?>
