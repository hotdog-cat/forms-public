<?php

use FormsPublic\Core\Session;

$basePath = rtrim((string) $config['base_path'], '/');
$employee = (array) ($formSession['employee'] ?? []);
$dateFiled = (string) ($old['date_filled'] ?? date('Y-m-d'));
$leaveTypes = [
    'Service Incentive Leave',
    'Leave',
    'Emergency Leave',
    'Maternity/Paternity Leave',
    'Solo Parent Leave',
    'SSS Leave',
    'Sick Leave',
    'Vacation Leave',
];
$selectedLeaveType = array_map('strval', (array) ($old['leave_types'] ?? []))[0] ?? '';
$payloadError = static fn (string $name): string => (string) ($errors[$name][0] ?? '');
$lockedAttribute = empty($isEmployeeVerified) ? ' disabled' : '';
$leaveDays = '';
$dateFrom = (string) ($old['date_from'] ?? '');
$dateTo = (string) ($old['date_to'] ?? '');
if (
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1
    && $dateTo >= $dateFrom
) {
    $fromDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFrom);
    $toDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateTo);
    if ($fromDate !== false && $toDate !== false) {
        $leaveDays = (string) ($fromDate->diff($toDate)->days + 1);
    }
}
?>
<div class="leave-page leave-form-design">
    <form class="form-shell" method="post" action="<?= htmlspecialchars($basePath.$formPostPath) ?>" data-dynamic-form data-leave-form>
        <input type="hidden" name="_token" value="<?= htmlspecialchars(Session::token()) ?>">

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php require __DIR__.'/../../partials/employee-lookup-panel.php'; ?>

        <section class="panel employee-panel employee-information-section">
            <div class="fields-grid">
                <?php require __DIR__.'/../../partials/employee-information-fields.php'; ?>
            </div>
        </section>

        <section class="panel">
            <div class="fields-grid leave-details">
                <label>
                    <span>Leave Type</span>
                    <select name="payload[leave_types][]" required class="<?= $payloadError('leave_types') !== '' ? 'invalid' : '' ?>"<?= $lockedAttribute ?>>
                        <option value="" disabled <?= $selectedLeaveType === '' ? 'selected' : '' ?>>Select leave type</option>
                        <?php foreach ($leaveTypes as $leaveType): ?>
                            <option value="<?= htmlspecialchars($leaveType) ?>" <?= $selectedLeaveType === $leaveType ? 'selected' : '' ?>><?= htmlspecialchars($leaveType) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($payloadError('leave_types') !== ''): ?><small><?= htmlspecialchars($payloadError('leave_types')) ?></small><?php endif; ?>
                </label>
                <label>
                    <span>From</span>
                    <input name="payload[date_from]" value="<?= htmlspecialchars((string) ($old['date_from'] ?? '')) ?>" type="date" required data-leave-from class="<?= $payloadError('date_from') !== '' ? 'invalid' : '' ?>"<?= $lockedAttribute ?>>
                    <?php if ($payloadError('date_from') !== ''): ?><small><?= htmlspecialchars($payloadError('date_from')) ?></small><?php endif; ?>
                </label>
                <label>
                    <span>End</span>
                    <input name="payload[date_to]" value="<?= htmlspecialchars((string) ($old['date_to'] ?? '')) ?>" type="date" required data-leave-to class="<?= $payloadError('date_to') !== '' ? 'invalid' : '' ?>"<?= $lockedAttribute ?>>
                    <?php if ($payloadError('date_to') !== ''): ?><small><?= htmlspecialchars($payloadError('date_to')) ?></small><?php endif; ?>
                </label>
                <label>
                    <span>No. of Days of Leave</span>
                    <input type="number" value="<?= htmlspecialchars($leaveDays) ?>" <?= empty($isEmployeeVerified) ? 'disabled' : 'readonly' ?> data-leave-days aria-live="polite">
                </label>
            </div>
            <label class="full-field reason-field">
                <span>Reason For Leave Availment</span>
                <textarea name="payload[reason]" rows="3" required class="<?= $payloadError('reason') !== '' ? 'invalid' : '' ?>"<?= $lockedAttribute ?>><?= htmlspecialchars((string) ($old['reason'] ?? '')) ?></textarea>
                <?php if ($payloadError('reason') !== ''): ?><small><?= htmlspecialchars($payloadError('reason')) ?></small><?php endif; ?>
            </label>
        </section>

        <div class="form-actions">
            <a class="secondary-link" href="<?= htmlspecialchars($basePath) ?>/">Cancel</a>
            <button type="submit" data-loading-text="Submitting..." <?= empty($isEmployeeVerified) ? 'disabled' : '' ?>>Submit</button>
        </div>
    </form>
</div>

<script src="<?= htmlspecialchars(rtrim((string) ($config['asset_path'] ?? $basePath), '/')) ?>/assets/js/forms.js" defer></script>
