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

$hiddenFormCodes = [
    'manpower-request',
    'supply-requisition',
];
$inquiryScriptVersion = (string) (@filemtime(dirname(__DIR__, 3).'/public/assets/js/inquiry.js') ?: time());
?>

<div
    class="inquiry-dialog"
    data-inquiry-dialog
    data-base-path="<?= htmlspecialchars($basePath) ?>"
    hidden
>
    <div class="inquiry-dialog-backdrop" data-close-inquiry></div>
    <section
        id="inquiry-dialog"
        class="inquiry-dialog-panel"
        role="dialog"
        aria-modal="true"
        aria-labelledby="inquiry-dialog-title"
    >
        <header class="inquiry-dialog-header">
            <div>
                <span class="eyebrow">Track a request</span>
                <h2 id="inquiry-dialog-title" data-inquiry-dialog-title>Request Inquiry</h2>
                <p data-inquiry-dialog-description>Find the employee whose requests you want to view.</p>
            </div>
            <button class="inquiry-close-button" type="button" data-close-inquiry aria-label="Close inquiry">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </header>

        <div class="inquiry-dialog-content">
            <div class="inquiry-fields">
                <select data-inquiry-form hidden aria-hidden="true" tabindex="-1">
                    <option value="">Select a form</option>
                    <?php foreach ($forms as $form): ?>
                        <?php $inquiryCode = (string) ($form['code'] ?? ''); ?>
                        <?php if ($inquiryCode === '' || in_array($inquiryCode, $hiddenFormCodes, true)) continue; ?>
                        <option value="<?= htmlspecialchars($inquiryCode) ?>">
                            <?= htmlspecialchars((string) ($form['title'] ?? 'Employee Form')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="inquiry-field inquiry-employee-field">
                    <label for="inquiry-employee-search">Find employee</label>
                    <input
                        id="inquiry-employee-search"
                        type="search"
                        data-inquiry-employee
                        placeholder="Search by employee ID or name"
                        autocomplete="off"
                        maxlength="100"
                        aria-autocomplete="list"
                        aria-controls="inquiry-employee-results"
                        aria-expanded="false"
                        disabled
                    >
                    <div
                        id="inquiry-employee-results"
                        class="inquiry-employee-results"
                        data-inquiry-employee-results
                        role="listbox"
                        aria-label="Matching employees"
                        hidden
                    ></div>
                </div>
            </div>

            <div class="inquiry-feedback" data-inquiry-feedback role="status" aria-live="polite">
                Select a form to begin your inquiry.
            </div>

            <section class="inquiry-request-results" data-inquiry-requests hidden>
                <div class="inquiry-results-heading">
                    <div>
                        <span>Request history</span>
                    </div>
                    <span class="inquiry-result-count" data-inquiry-result-count></span>
                </div>
                <div class="inquiry-table-wrap">
                    <table class="inquiry-table">
                        <thead>
                            <tr>
                                <th scope="col">Request No.</th>
                                <th scope="col">Date Filed</th>
                                <th scope="col">Request Details</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody data-inquiry-request-rows></tbody>
                    </table>
                </div>
            </section>
        </div>
    </section>
</div>

<?php if ($success && is_array($submittedForm)): ?>
    <?php
    $submission = (array) ($submittedForm['submission'] ?? []);
    $submittedEmployee = (array) ($submittedForm['employee'] ?? []);
    $submittedPayload = (array) ($submittedForm['payload'] ?? []);
    $submittedFormDefinition = (array) ($submittedForm['form'] ?? []);
    $submittedFields = (array) ($submittedFormDefinition['fields'] ?? []);
    $modalFormatValue = static function (mixed $value, string $type = 'text'): string {
        if ($value === null || $value === '') {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_array($value)) {
            return implode(', ', array_map('strval', array_filter($value, 'is_scalar'))) ?: '-';
        }

        try {
            if ($type === 'date') {
                return (new DateTimeImmutable((string) $value))->format('M j, Y');
            }
            if ($type === 'time') {
                return (new DateTimeImmutable('2000-01-01 '.(string) $value))->format('g:i A');
            }
            if ($type === 'datetime-local') {
                return (new DateTimeImmutable((string) $value))->format('M j, Y g:i A');
            }
        } catch (Throwable) {
            // Display the submitted value unchanged when it cannot be parsed.
        }

        return (string) $value;
    };
    ?>
    <div class="submission-print-dialog" data-submission-print-modal>
        <div class="submission-print-backdrop" data-close-print-modal></div>
        <div class="submission-print-shell">
            <section
                class="submission-print-panel is-counting"
                role="dialog"
                aria-modal="true"
                aria-label="Submission print options"
            >
            <dl class="submission-filing-summary" role="status" aria-live="polite">
                <div>
                    <dt>Form No:</dt>
                    <dd><?= htmlspecialchars((string) ($submission['form_number'] ?? '-')) ?></dd>
                </div>
                <div>
                    <dt>Date Filed:</dt>
                    <dd><?= htmlspecialchars($modalFormatValue($submission['submitted_at'] ?? $submittedPayload['date_filled'] ?? null, 'date')) ?></dd>
                </div>
            </dl>

            <div class="submission-preview">
                <section class="submission-preview-section">
                    <div class="submission-preview-heading">
                        <span>Employee information</span>
                        <strong><?= htmlspecialchars((string) ($submittedFormDefinition['title'] ?? 'Employee Form')) ?></strong>
                    </div>
                    <dl class="submission-employee-grid">
                        <?php foreach ([
                            'Employee' => $submittedEmployee['name'] ?? $submittedPayload['name'] ?? '-',
                            'Employee ID' => $submittedEmployee['employee_id'] ?? '-',
                            'Company' => $submittedEmployee['company'] ?? $submittedPayload['company'] ?? '-',
                            'Department' => $submittedEmployee['department'] ?? $submittedPayload['department'] ?? '-',
                            'Position' => $submittedEmployee['position'] ?? $submittedPayload['position'] ?? '-',
                        ] as $label => $value): ?>
                            <div><dt><?= htmlspecialchars($label) ?></dt><dd><?= htmlspecialchars((string) $value) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                </section>

                <section class="submission-preview-section">
                    <div class="submission-preview-heading">
                        <span>Form details</span>
                    </div>
                    <dl class="submission-detail-grid">
                        <?php foreach ($submittedFields as $field): ?>
                            <?php
                            $fieldName = (string) ($field['name'] ?? '');
                            $fieldLabel = (string) ($field['label'] ?? str_replace('_', ' ', $fieldName));
                            $fieldType = (string) ($field['type'] ?? 'text');
                            $fieldValue = $submittedPayload[$fieldName] ?? null;
                            ?>
                            <div class="<?= in_array($fieldType, ['textarea', 'checkbox-group', 'repeater'], true) ? 'is-wide' : '' ?>">
                                <dt><?= htmlspecialchars($fieldLabel) ?></dt>
                                <?php if ($fieldType === 'repeater' && is_array($fieldValue)): ?>
                                    <dd><ul>
                                        <?php foreach ($fieldValue as $row): ?>
                                            <?php
                                            $rowDetails = [];
                                            foreach ((array) ($field['fields'] ?? []) as $column) {
                                                $columnName = (string) ($column['name'] ?? '');
                                                $columnLabel = (string) ($column['label'] ?? $columnName);
                                                $rowDetails[] = $columnLabel.': '.$modalFormatValue(is_array($row) ? ($row[$columnName] ?? null) : null, (string) ($column['type'] ?? 'text'));
                                            }
                                            ?>
                                            <li><?= htmlspecialchars(implode(' · ', $rowDetails)) ?></li>
                                        <?php endforeach; ?>
                                    </ul></dd>
                                <?php else: ?>
                                    <dd><?= nl2br(htmlspecialchars($modalFormatValue($fieldValue, $fieldType))) ?></dd>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </section>
            </div>

            <button type="button" class="submission-print-later" data-close-print-modal data-countdown-close>Close(10)</button>
            </section>
            <div class="submission-countdown-outline" aria-hidden="true"></div>
        </div>
    </div>

    <div class="submission-print-host" data-submission-print-host>
        <?php require __DIR__.'/../partials/submission-print-document.php'; ?>
    </div>
<?php endif; ?>
<script src="<?= htmlspecialchars(rtrim((string) ($config['asset_path'] ?? $basePath), '/')) ?>/assets/js/inquiry.js?v=<?= urlencode($inquiryScriptVersion) ?>" defer></script>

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

            if (in_array($code, $hiddenFormCodes, true)) {
                continue;
            }

            $description = (string) ($form['description'] ?? '');
            $accent = $formAccents[$code] ?? '#2563eb';
            ?>
            <a class="form-card is-clickable"
               style="--accent: <?= htmlspecialchars($accent) ?>"
                data-inquiry-form-card
                data-form-code="<?= htmlspecialchars($code) ?>"
                data-form-title="<?= htmlspecialchars($title) ?>"
                href="<?= htmlspecialchars($basePath) ?>/forms/<?= urlencode($code) ?>">
                <div class="form-card-top">
                    <div class="form-card-title">
                        <h2><?= htmlspecialchars($title) ?></h2>
                        <?php if (!empty($form['restricted'])): ?>
                            <span class="restricted-badge">Restricted</span>
                        <?php endif; ?>
                    </div>
                    <span class="form-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M6 2h9l5 5v15H6V2Zm8 1.5V8h4.5L14 3.5ZM8 12h8v2H8v-2Zm0 4h8v2H8v-2Z"/>
                        </svg>
                    </span>
                </div>
                <p><?= htmlspecialchars($description) ?></p>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php if ($success && is_array($submittedForm)): ?>
    <?php $formsScriptVersion = (string) (@filemtime(dirname(__DIR__, 3).'/public/assets/js/forms.js') ?: time()); ?>
    <script src="<?= htmlspecialchars(rtrim((string) ($config['asset_path'] ?? $basePath), '/')) ?>/assets/js/forms.js?v=<?= urlencode($formsScriptVersion) ?>" defer></script>
<?php endif; ?>
