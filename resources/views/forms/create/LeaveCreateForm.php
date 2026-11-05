<?php

use FormsPublic\Core\Session;

$basePath = rtrim((string) $config['base_path'], '/');
$employee = (array) ($formSession['employee'] ?? []);
$formSettings = (array) ($formSession['form'] ?? []);
$fieldSettings = (array) ($formSettings['field_settings'] ?? []);
$payStatusEnabled = (bool) ($fieldSettings['pay_status_enabled'] ?? true);
$dateFiled = (string) ($old['date_filled'] ?? date('Y-m-d'));
$configuredLeaveTypes = array_filter((array) ($formSettings['leave_type_settings'] ?? []), 'is_array');
$defaultLeaveTypes = [
    'Service Incentive Leave',
    'Leave',
    'Emergency Leave',
    'Maternity Leave',
    'Paternity Leave',
    'Solo Parent Leave',
    'SSS Leave',
    'Sick Leave',
    'Vacation Leave',
];
$normalizePayStatus = static function (mixed $value): string {
    $normalized = strtolower(trim(str_replace([' ', '-'], '_', (string) $value)));

    return match ($normalized) {
        'with_pay', 'withpay', 'paid', '1', 'true', 'yes' => 'with_pay',
        'without_pay', 'withoutpay', 'unpaid', '0', 'false', 'no' => 'without_pay',
        default => '',
    };
};
$normalizeInteger = static function (mixed $value): int {
    if ($value === null || $value === '') {
        return 0;
    }

    return max(0, (int) $value);
};
$normalizeExcludedDays = static function (mixed $value): array {
    $days = is_array($value) ? $value : [];
    $dayMap = [
        '0' => 'sunday',
        '1' => 'monday',
        '2' => 'tuesday',
        '3' => 'wednesday',
        '4' => 'thursday',
        '5' => 'friday',
        '6' => 'saturday',
        'sun' => 'sunday',
        'mon' => 'monday',
        'tue' => 'tuesday',
        'wed' => 'wednesday',
        'thu' => 'thursday',
        'fri' => 'friday',
        'sat' => 'saturday',
    ];

    $normalized = [];
    foreach ($days as $day => $enabled) {
        $key = is_string($day) ? strtolower(trim($day)) : strtolower(trim((string) $enabled));
        if (is_string($day) && filter_var($enabled, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) === false) {
            continue;
        }

        $key = $dayMap[$key] ?? $key;
        if (in_array($key, ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'], true)) {
            $normalized[] = $key;
        }
    }

    $normalized = array_values(array_unique($normalized));

    return count($normalized) >= 7 ? [] : $normalized;
};
$excludedDaysForSetting = static function (array $setting) use ($normalizeExcludedDays): array {
    return $normalizeExcludedDays(
        $setting['auto_fill_excluded_days']
            ?? $setting['exclude_days']
            ?? $setting['excluded_days']
            ?? $setting['skip_days']
            ?? [],
    );
};
$leaveTypeSettings = [];
foreach ($configuredLeaveTypes as $setting) {
    $type = trim((string) ($setting['type'] ?? $setting['name'] ?? $setting['label'] ?? ''));
    if ($type === '') {
        continue;
    }

    $isEnabled = !array_key_exists('enabled', $setting)
        || filter_var($setting['enabled'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) !== false;
    if (!$isEnabled) {
        continue;
    }

    $payStatus = $normalizePayStatus(
        $setting['pay_status']
            ?? $setting['default_pay_status']
            ?? $setting['payment_status']
            ?? $setting['is_with_pay']
            ?? null,
    );

    $leaveTypeSettings[] = [
        'type' => $type,
        'pay_status' => $payStatus,
        'maximum_days' => $normalizeInteger($setting['maximum_days'] ?? $setting['max_days'] ?? null),
        'advance_filing_days' => $normalizeInteger(
            $setting['advance_filing_days']
                ?? $setting['advance_notice_days']
                ?? $setting['advance_days']
                ?? null,
        ),
        'auto_fill_days' => $normalizeInteger(
            $setting['auto_fill_days']
                ?? $setting['autofill_days']
                ?? $setting['default_days']
                ?? null,
        ),
        'exclude_days' => $excludedDaysForSetting($setting),
        'auto_fill_excluded_days' => $excludedDaysForSetting($setting),
    ];
}
if ($leaveTypeSettings === []) {
    $leaveTypeSettings = array_map(
        static fn (string $type): array => [
            'type' => $type,
            'pay_status' => '',
            'maximum_days' => 0,
            'advance_filing_days' => 0,
            'auto_fill_days' => 0,
            'exclude_days' => [],
            'auto_fill_excluded_days' => [],
        ],
        $defaultLeaveTypes,
    );
}
$leaveTypes = array_values(array_map(static fn (array $setting): string => $setting['type'], $leaveTypeSettings));
$leaveTypeAutomationJson = json_encode($leaveTypeSettings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$selectedLeaveType = array_map('strval', (array) ($old['leave_types'] ?? []))[0] ?? '';
$selectedPayStatus = (string) ($old['pay_status'] ?? '');
$payloadError = static fn (string $name): string => (string) ($errors[$name][0] ?? '');
$lockedAttribute = empty($isEmployeeVerified) ? ' disabled' : '';
$leaveDays = '';
$dateFrom = (string) ($old['date_from'] ?? '');
$dateTo = (string) ($old['date_to'] ?? '');
$selectedLeaveTypeSetting = null;
foreach ($leaveTypeSettings as $setting) {
    if ((string) ($setting['type'] ?? '') === $selectedLeaveType) {
        $selectedLeaveTypeSetting = $setting;
        break;
    }
}
$selectedExcludedDays = (array) ($selectedLeaveTypeSetting['exclude_days'] ?? []);
if (
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1
    && $dateTo >= $dateFrom
) {
    $fromDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFrom);
    $toDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateTo);
    if ($fromDate !== false && $toDate !== false) {
        $countedDays = 0;
        for ($cursor = $fromDate; $cursor <= $toDate; $cursor = $cursor->modify('+1 day')) {
            $weekday = strtolower($cursor->format('l'));
            if (!in_array($weekday, $selectedExcludedDays, true)) {
                $countedDays++;
            }
        }
        $leaveDays = (string) $countedDays;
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
                    <select
                        name="payload[leave_types][]"
                        required
                        class="<?= $payloadError('leave_types') !== '' ? 'invalid' : '' ?>"
                        data-leave-type
                        data-leave-type-settings="<?= htmlspecialchars((string) $leaveTypeAutomationJson) ?>"
                        data-has-pay-status="<?= $selectedPayStatus !== '' ? 'true' : 'false' ?>"
                        <?= $lockedAttribute ?>
                    >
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
                    <small data-leave-automation-note></small>
                </label>
                <?php if ($payStatusEnabled): ?>
                    <div class="pay-status-field">
                        <span>Pay Status</span>
                        <div class="pay-options" role="group" aria-label="Pay status" data-exclusive-checkboxes>
                            <label class="pay-option <?= $selectedPayStatus === 'with_pay' ? 'selected' : '' ?>">
                                <input type="checkbox" name="payload[pay_status]" value="with_pay" <?= $selectedPayStatus === 'with_pay' ? 'checked' : '' ?><?= $lockedAttribute ?>>
                                <span class="pay-check" aria-hidden="true"></span>
                                <span>With Pay</span>
                            </label>
                            <label class="pay-option <?= $selectedPayStatus === 'without_pay' ? 'selected' : '' ?>">
                                <input type="checkbox" name="payload[pay_status]" value="without_pay" <?= $selectedPayStatus === 'without_pay' ? 'checked' : '' ?><?= $lockedAttribute ?>>
                                <span class="pay-check" aria-hidden="true"></span>
                                <span>Without Pay</span>
                            </label>
                        </div>
                        <div class="field-support">
                            <?php if ($payloadError('pay_status') !== ''): ?><small><?= htmlspecialchars($payloadError('pay_status')) ?></small><?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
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

<script src="<?= htmlspecialchars(rtrim((string) ($config['asset_path'] ?? $basePath), '/')) ?>/assets/js/forms.js?v=<?= urlencode((string) (@filemtime(dirname(__DIR__, 3).'/public/assets/js/forms.js') ?: time())) ?>" defer></script>
<script>
document.querySelectorAll('[data-exclusive-checkboxes]').forEach((group) => {
    const syncSelected = () => {
        group.querySelectorAll('.pay-option').forEach((option) => {
            const checkbox = option.querySelector('input[type="checkbox"]')
            option.classList.toggle('selected', Boolean(checkbox?.checked))
        })
    }

    group.addEventListener('change', (event) => {
        const input = event.target
        if (!(input instanceof HTMLInputElement) || input.type !== 'checkbox') return

        if (input.checked) {
            group.querySelectorAll('input[type="checkbox"]').forEach((other) => {
                if (other !== input) other.checked = false
            })
        }

        syncSelected()
    })
    syncSelected()
})
</script>
