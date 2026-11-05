<?php

$printForm = (array) ($submittedForm['form'] ?? []);
$printEmployee = (array) ($submittedForm['employee'] ?? []);
$printPayload = (array) ($submittedForm['payload'] ?? []);
$printSubmission = (array) ($submittedForm['submission'] ?? []);
$printCompany = (array) ($printSubmission['print_company'] ?? []);
$printFields = (array) ($printForm['fields'] ?? []);
$printCode = (string) ($printForm['code'] ?? '');

$formatPrintValue = static function (mixed $value): string {
    if (is_bool($value)) {
        return $value ? 'Yes' : 'No';
    }

    if ($value === null || $value === '') {
        return '-';
    }

    if (is_array($value)) {
        return implode(', ', array_filter(array_map(
            static fn (mixed $item): string => is_scalar($item) ? (string) $item : '',
            $value,
        ))) ?: '-';
    }

    return (string) $value;
};

$workflowByForm = [
    'leave' => [
        ['key' => 'immediate_head_approval', 'title' => "Immediate Head's Approval", 'caption' => "Immediate Head's Signature Over Printed Name"],
        ['key' => 'human_resources', 'title' => 'Final HR Approval', 'caption' => 'Human Resource Department'],
    ],
    'overtime' => [
        ['key' => 'immediate_head_approval', 'title' => "Immediate Head's Approval", 'caption' => "Immediate Head's Signature Over Printed Name"],
        ['key' => 'human_resources', 'title' => 'Final HR Approval', 'caption' => 'Human Resource Department'],
    ],
    'undertime' => [
        ['key' => 'immediate_head_approval', 'title' => "Immediate Head's Approval", 'caption' => "Immediate Head's Signature Over Printed Name"],
        ['key' => 'human_resources', 'title' => 'Final HR Approval', 'caption' => 'Human Resource Department'],
    ],
    'tardiness' => [
        ['key' => 'immediate_head_approval', 'title' => "Immediate Head's Approval", 'caption' => "Immediate Head's Signature Over Printed Name"],
        ['key' => 'human_resources', 'title' => 'Final HR Approval', 'caption' => 'Human Resource Department'],
    ],
    'official-business' => [
        ['key' => 'immediate_head_approval', 'title' => 'Head/Supervisor Approval', 'caption' => "Immediate Head's Signature Over Printed Name"],
        ['key' => 'management_approval', 'title' => 'Management Approval', 'caption' => 'Management'],
    ],
    'civilian-pass' => [
        ['key' => 'immediate_head_approval', 'title' => 'Head/Supervisor Approval', 'caption' => "Immediate Head's Signature Over Printed Name"],
        ['key' => 'management_approval', 'title' => 'Management Approval', 'caption' => 'Management'],
    ],
    'gate-pass' => [
        ['key' => 'immediate_head_approval', 'title' => 'Head/Supervisor Approval', 'caption' => "Immediate Head's Signature Over Printed Name"],
        ['key' => 'management_approval', 'title' => 'Management Approval', 'caption' => 'Management'],
    ],
    'access-pass' => [
        ['key' => 'management_approval', 'title' => 'Approved By (Management)', 'caption' => 'Management'],
    ],
    'temporary-entry-pass' => [
        ['key' => 'immediate_head_approval', 'title' => 'Requested By (Oil Warehouse Supervisor)', 'caption' => 'Signature Over Printed Name'],
        ['key' => 'management_approval', 'title' => 'Requested By (HR Division Manager)', 'caption' => 'Signature Over Printed Name'],
    ],
    'vehicle-use' => [
        ['key' => 'immediate_head_approval', 'title' => 'Noted By (Head)', 'caption' => 'Head / Supervisor'],
        ['key' => 'human_resources', 'title' => 'Verified By (HR)', 'caption' => 'Human Resource Department'],
        ['key' => 'management_approval', 'title' => 'Approved By (Management)', 'caption' => 'Management'],
    ],
    'work-permit' => [
        ['key' => 'management_approval', 'title' => 'Approved By (Management)', 'caption' => 'Management'],
    ],
    'manpower-request' => [
        ['key' => 'immediate_head_approval', 'title' => 'HR Manager/Staff Noted By', 'caption' => 'HR Manager / Staff'],
        ['key' => 'management_approval', 'title' => 'Management Approval', 'caption' => 'Management'],
    ],
    'cash-loan' => [
        ['key' => 'immediate_head_approval', 'title' => 'Endorsed By', 'caption' => 'Immediate Head'],
        ['key' => 'accounting_certification', 'title' => 'Certified By', 'caption' => 'Accounting Staff'],
        ['key' => 'management_approval', 'title' => 'Approved By', 'caption' => 'Management'],
    ],
    'cash-advance' => [
        ['key' => 'immediate_head_approval', 'title' => 'Endorsed By', 'caption' => 'Immediate Head'],
        ['key' => 'accounting_certification', 'title' => 'Certified By', 'caption' => 'Accounting Staff'],
        ['key' => 'management_approval', 'title' => 'Approved By', 'caption' => 'Management'],
    ],
    'medical-assistance' => [
        ['key' => 'immediate_head_approval', 'title' => 'Endorsed By', 'caption' => 'Immediate Head'],
        ['key' => 'accounting_certification', 'title' => 'Certified By', 'caption' => 'Accounting Staff'],
        ['key' => 'management_approval', 'title' => 'Approved By', 'caption' => 'Management'],
    ],
    'coe-requisition' => [
        ['key' => 'immediate_head_approval', 'title' => 'Immediate Head', 'caption' => 'Signature Over Printed Name'],
        ['key' => 'human_resources', 'title' => 'COE Request Received By (HR)', 'caption' => 'Human Resource Department'],
    ],
    'supply-requisition' => [
        ['key' => 'human_resources', 'title' => 'Verified By (HR)', 'caption' => 'Human Resource Department'],
        ['key' => 'management_approval', 'title' => 'Approved By (Management)', 'caption' => 'Management'],
    ],
    'manhours-adjustment' => [
        ['key' => 'immediate_head_approval', 'title' => 'Certified and Approved by (Head)', 'caption' => 'Head / Supervisor'],
        ['key' => 'human_resources', 'title' => 'Received by (HR)', 'caption' => 'Human Resource Department'],
    ],
    'materials-pull-out' => [
        ['key' => 'immediate_head_approval', 'title' => 'Noted by', 'caption' => 'Signature Over Printed Name'],
        ['key' => 'human_resources', 'title' => 'Released by', 'caption' => 'Signature Over Printed Name'],
    ],
];

$requestTitleByForm = [
    'leave' => 'Leave Details',
    'overtime' => 'Overtime Schedule',
    'undertime' => 'Undertime Details',
    'tardiness' => 'Tardiness Details',
    'official-business' => 'Official Business Details',
    'civilian-pass' => 'Civilian Pass Details',
    'gate-pass' => 'Gate Pass Details',
    'access-pass' => 'CCTV Room Pass Details',
    'temporary-entry-pass' => 'Temporary Entry Details',
    'vehicle-use' => 'Vehicle Request',
    'work-permit' => 'Permit Details',
    'manpower-request' => 'Manpower Requirement',
    'cash-loan' => 'Cash Loan Details',
    'cash-advance' => 'Cash Advance Details',
    'medical-assistance' => 'Medical Assistance Details',
    'coe-requisition' => 'Certificate Request',
    'supply-requisition' => 'Supply Requisition',
    'manhours-adjustment' => 'Manhours Adjustment',
    'materials-pull-out' => 'Pull-Out Details',
];

$approvalValue = static function (array $source): array {
    return [
        'name' => $source['name'] ?? $source['acknowledged_by'] ?? $source['certified_by'] ?? $source['approved_by'] ?? '',
        'position' => $source['position'] ?? '',
        'decision' => strtolower((string) ($source['decision'] ?? '')),
        'remarks' => trim((string) ($source['remarks'] ?? '')),
    ];
};

$hasPrintValue = static fn (mixed $value): bool => trim((string) $value) !== '';

$formatPrintDate = static function (mixed $value): string {
    if (!$value) {
        return '-';
    }

    try {
        return (new DateTimeImmutable(substr((string) $value, 0, 10)))->format('M j, Y');
    } catch (Throwable) {
        return (string) $value;
    }
};

$formatPrintFieldValue = static function (mixed $value, string $type) use ($formatPrintValue, $formatPrintDate): string {
    if ($type === 'date') {
        return $formatPrintDate($value);
    }

    if ($type === 'time' && $value) {
        try {
            return (new DateTimeImmutable('2000-01-01 '.(string) $value))->format('g:i A');
        } catch (Throwable) {
            return (string) $value;
        }
    }

    if ($type === 'datetime-local' && $value) {
        try {
            return (new DateTimeImmutable((string) $value))->format('M j, Y g:i A');
        } catch (Throwable) {
            return (string) $value;
        }
    }

    return $formatPrintValue($value);
};

$thermalWorkflow = array_values(array_filter(
    $workflowByForm[$printCode] ?? [],
    static fn (array $step): bool => ($step['title'] ?? '') !== 'Final HR Approval',
));
$printDirectedToApproval = $approvalValue((array) ($printSubmission['directed_to_approval'] ?? []));

if ($hasPrintValue($printDirectedToApproval['name'])) {
    $directedToStep = [
        'key' => 'directed_to_approval',
        'title' => 'Directed To Approval',
        'caption' => 'Signature Over Printed Name',
    ];
    $immediateHeadIndex = array_search(
        'immediate_head_approval',
        array_column($thermalWorkflow, 'key'),
        true,
    );

    array_splice(
        $thermalWorkflow,
        $immediateHeadIndex === false ? count($thermalWorkflow) : $immediateHeadIndex + 1,
        0,
        [$directedToStep],
    );
}
?>
<?php if ($printCode === 'leave'): ?>
    <?php require __DIR__.'/leave-half-print-document.php'; ?>
<?php else: ?>
    <?php require __DIR__.'/generic-half-print-document.php'; ?>
<?php endif; ?>

<?php if ($printCode === 'leave'): ?>
    <?php require __DIR__.'/leave-thermal-print-document.php'; ?>
<?php else: ?>
<article class="submitted-print-document submitted-generic-print-document" data-print-document data-print-document-thermal>
    <header class="submitted-print-header <?= !empty($printCompany['logo_url']) ? 'has-logo' : '' ?>">
        <?php if (!empty($printCompany['logo_url'])): ?>
            <img class="submitted-print-company-logo" src="<?= htmlspecialchars((string) $printCompany['logo_url']) ?>" alt="">
        <?php endif; ?>
        <div class="submitted-print-brand">
            <span><?= htmlspecialchars((string) ($printCompany['name'] ?? $printEmployee['company'] ?? 'HR Loop')) ?></span>
            <h1><?= htmlspecialchars((string) ($printForm['title'] ?? 'Employee Form')) ?></h1>
        </div>
        <dl class="submitted-print-header-details">
            <div><dt>Form No.:</dt><dd><?= htmlspecialchars((string) ($printSubmission['form_number'] ?? '')) ?>&nbsp;</dd></div>
            <div><dt>Date Filed:</dt><dd><?= htmlspecialchars($formatPrintDate($printSubmission['submitted_at'] ?? $printPayload['date_filled'] ?? null)) ?></dd></div>
        </dl>
    </header>

    <section class="submitted-print-section">
        <h2><?= htmlspecialchars($requestTitleByForm[$printCode] ?? 'Request Details') ?></h2>
        <dl class="submitted-print-grid">
            <?php foreach ($printFields as $field): ?>
                <?php
                $name = (string) ($field['name'] ?? '');
                $label = (string) ($field['label'] ?? str_replace('_', ' ', $name));
                $value = $printPayload[$name] ?? null;
                $type = (string) ($field['type'] ?? 'text');
                ?>
                <?php if ($type === 'repeater' && is_array($value)): ?>
                    <div class="submitted-print-wide submitted-print-table-wrap">
                        <dt><?= htmlspecialchars($label) ?></dt>
                        <dd>
                            <table>
                                <thead><tr>
                                    <?php foreach ((array) ($field['fields'] ?? []) as $column): ?>
                                        <th><?= htmlspecialchars((string) ($column['label'] ?? $column['name'] ?? '')) ?></th>
                                    <?php endforeach; ?>
                                </tr></thead>
                                <tbody>
                                    <?php foreach ($value as $row): ?><tr>
                                        <?php foreach ((array) ($field['fields'] ?? []) as $column): ?>
                                            <?php $columnName = (string) ($column['name'] ?? ''); ?>
                                            <td><?= htmlspecialchars($formatPrintValue(is_array($row) ? ($row[$columnName] ?? null) : null)) ?></td>
                                        <?php endforeach; ?>
                                    </tr><?php endforeach; ?>
                                </tbody>
                            </table>
                        </dd>
                    </div>
                <?php else: ?>
                    <div class="<?= in_array($type, ['textarea', 'checkbox-group'], true) ? 'submitted-print-wide' : '' ?>">
                        <dt><?= htmlspecialchars($label) ?></dt>
                        <dd><?= nl2br(htmlspecialchars($formatPrintValue($value))) ?></dd>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </dl>
    </section>

    <section class="submitted-print-section submitted-requested-by">
        <h2>Requested By</h2>
        <div class="submitted-print-signature">
            <div class="submitted-print-signature-line">
                <strong><?= htmlspecialchars($formatPrintValue($printEmployee['name'] ?? $printPayload['requested_by'] ?? $printPayload['name'] ?? null)) ?></strong>
                <span><?= htmlspecialchars($formatPrintValue($printEmployee['position'] ?? $printPayload['requested_by_position'] ?? null)) ?></span>
            </div>
            <small>Employee's Printed Name and Signature</small>
        </div>
    </section>

    <?php foreach ($thermalWorkflow as $step): ?>
        <?php $approval = $approvalValue((array) ($printSubmission[$step['key']] ?? [])); ?>
        <section class="submitted-print-section submitted-approval-section">
            <h2><?= htmlspecialchars($step['title']) ?></h2>
            <div class="submitted-print-decisions">
                <span>(<?= $approval['decision'] === 'approved' ? '&#10003;' : '&nbsp;' ?>) Approved</span>
                <span>(<?= in_array($approval['decision'], ['disapproved', 'rejected'], true) ? '&#10003;' : '&nbsp;' ?>) Disapproved</span>
            </div>
            <dl class="submitted-print-approval-remarks">
                <div>
                    <dt>Remarks</dt>
                    <dd><?= $approval['remarks'] !== '' ? nl2br(htmlspecialchars($approval['remarks'])) : '&nbsp;' ?></dd>
                </div>
            </dl>
            <div class="submitted-print-signature">
                <div class="submitted-print-signature-line">
                    <strong><?= htmlspecialchars((string) $approval['name']) ?>&nbsp;</strong>
                    <span><?= htmlspecialchars((string) $approval['position']) ?>&nbsp;</span>
                </div>
                <small><?= htmlspecialchars($step['caption']) ?></small>
            </div>
        </section>
    <?php endforeach; ?>
</article>
<?php endif; ?>
