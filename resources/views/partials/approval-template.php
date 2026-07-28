<?php

$approvalCode = (string) ($form['code'] ?? '');
$employeeName = (string) ($employee['name'] ?? '');

$inputField = static fn (string $label, string $type = 'text', string $value = '', string $placeholder = ''): array => [
    'kind' => 'input',
    'label' => $label,
    'type' => $type,
    'value' => $value,
    'placeholder' => $placeholder,
];
$remarksField = static fn (string $label = 'Remarks'): array => [
    'kind' => 'textarea',
    'label' => $label,
];
$decisionField = static fn (string $label = 'Decision', array $options = ['Approved', 'Disapproved']): array => [
    'kind' => 'decision',
    'label' => $label,
    'options' => $options,
];
$decisionSection = static fn (string $title): array => [
    'title' => $title,
    'fields' => [
        $inputField('Name & Position'),
        $decisionField(),
        $remarksField(),
    ],
];
$acknowledgementSection = static fn (string $title, string $label = 'Acknowledgement'): array => [
    'title' => $title,
    'fields' => [
        $inputField($label),
        $remarksField(),
    ],
];
$accountingSection = static fn (bool $includeLastDeduction = false): array => [
    'title' => 'Certified By - Accounting Staff',
    'fields' => array_values(array_filter([
        $inputField('Name & Position'),
        $decisionField('Balance', ['With Balance', 'No Balance']),
        $inputField('Balance Amount'),
        $includeLastDeduction ? $inputField('Last Deduction') : null,
    ])),
];

$approvalTemplates = [
    'overtime' => [
        $decisionSection('Head/Supervisor Approval'),
        $decisionSection('Final HR Approval'),
    ],
    'undertime' => [
        $decisionSection('Head/Supervisor Approval'),
        $decisionSection('Final HR Approval'),
    ],
    'tardiness' => [
        $decisionSection('Head/Supervisor Approval'),
        $decisionSection('Final HR Approval'),
    ],
    'official-business' => [
        $decisionSection('Head/Supervisor Approval'),
        $acknowledgementSection('Human Resources', 'HR Acknowledgement'),
        $decisionSection('Management Approval'),
    ],
    'civilian-pass' => [
        $decisionSection('Head/Supervisor Approval'),
        $acknowledgementSection('Human Resources', 'HR Acknowledgement'),
        $decisionSection('Management Approval'),
    ],
    'gate-pass' => [
        $decisionSection('Head/Supervisor Approval'),
        $acknowledgementSection('Human Resources', 'HR Acknowledgement'),
        $decisionSection('Management Approval'),
    ],
    'access-pass' => [
        $decisionSection('Approved By - Management'),
    ],
    'temporary-entry-pass' => [
        [
            'title' => 'Requested By',
            'eyebrow' => 'Authorization',
            'fields' => [
                $inputField('Oil Warehouse Supervisor', 'text', '', 'For signature / approval'),
                $inputField('HR Division Manager', 'text', '', 'For signature / approval'),
            ],
        ],
    ],
    'vehicle-use' => [
        [
            'title' => 'Approval Workflow',
            'eyebrow' => 'Authorization',
            'fields' => [
                $inputField('Noted By (Head)', 'text', '', 'For Head approval'),
                $inputField('Verified By (HR)', 'text', '', 'For HR verification'),
                $inputField('Approved By (Management)', 'text', '', 'For Management approval'),
            ],
        ],
    ],
    'work-permit' => [
        [
            'title' => 'Request and Approvals',
            'eyebrow' => 'Authorization',
            'fields' => [
                $inputField('Requested By (Employee Name)', 'text', $employeeName),
                $inputField('Position', 'text', (string) ($employee['position'] ?? '')),
                $inputField('Approved By (Management)', 'text', '', 'For Management approval'),
                $inputField('Approved By (IT)', 'text', '', 'For IT approval, when applicable'),
            ],
        ],
    ],
    'manpower-request' => [
        $acknowledgementSection('Acknowledged By - HR Talent Acquisition/Staff'),
        $decisionSection('Noted By - HR Manager/Staff'),
        $decisionSection('Approved By - Management'),
    ],
    'cash-loan' => [
        $decisionSection('Endorsed By - Department Head'),
        $accountingSection(true),
        $decisionSection('Verified By - HR Staff'),
        $decisionSection('Approved By - Management'),
    ],
    'cash-advance' => [
        $decisionSection('Endorsed By - Department Head'),
        $accountingSection(),
        $decisionSection('Verified By - HR Staff'),
        $decisionSection('Approved By - Management'),
    ],
    'medical-assistance' => [
        $decisionSection('Endorsed By - Department Head'),
        $accountingSection(),
        $decisionSection('Verified By - HR Staff'),
        $decisionSection('Approved By - Management'),
    ],
    'coe-requisition' => [
        [
            'title' => 'Request Authorization',
            'eyebrow' => 'Authorized Signatories',
            'fields' => [
                $inputField('Requested By (Employee)', 'text', $employeeName),
                $inputField('Immediate Head', 'text', '', 'For Head approval'),
                $inputField('COE Request Received By (HR)', 'text', '', 'For HR completion'),
            ],
        ],
        [
            'title' => 'COE Releasing Details',
            'eyebrow' => 'HR Use Only',
            'fields' => [
                $inputField('COE Released By'),
                $inputField('Scheduled Date of Release', 'date'),
                $inputField('COE Received By'),
                $inputField('Receiving Date', 'date'),
            ],
        ],
    ],
    'supply-requisition' => [
        [
            'title' => 'Approval',
            'eyebrow' => 'Authorized Signatories',
            'fields' => [
                $inputField('Requested By (Employee)', 'text', $employeeName),
                $inputField('Verified By (HR)'),
                $inputField('Approved By (Management)'),
            ],
        ],
    ],
    'manhours-adjustment' => [
        [
            'title' => 'Request Certification',
            'eyebrow' => 'Authorized Signatories',
            'fields' => [
                $inputField('Requested By (Employee)', 'text', $employeeName),
                $inputField('Certified and Approved By (Head)', 'text', '', 'Completed during approval'),
                $inputField('Received By (HR)', 'text', '', 'Completed by HR'),
                $inputField('Date Received', 'date'),
            ],
        ],
    ],
    'materials-pull-out' => [
        [
            'title' => 'Release Authorization',
            'eyebrow' => 'Authorized Signatories',
            'fields' => [
                $inputField('Requested By (Employee)', 'text', $employeeName),
                $inputField('Noted By', 'text', '', 'Completed during approval'),
                $inputField('Released By', 'text', '', 'Completed during release'),
            ],
        ],
    ],
];

$approvalSections = $approvalTemplates[$approvalCode] ?? [];
$renderApprovalField = static function (array $approvalField): void {
    if ($approvalField['kind'] === 'decision') {
        ?>
        <div class="decision-box">
            <span><?= htmlspecialchars((string) $approvalField['label']) ?></span>
            <?php foreach ($approvalField['options'] as $option): ?>
                <label><input type="checkbox" disabled> <?= htmlspecialchars((string) $option) ?></label>
            <?php endforeach; ?>
        </div>
        <?php
        return;
    }

    if ($approvalField['kind'] === 'textarea') {
        ?>
        <label class="wide">
            <span><?= htmlspecialchars((string) $approvalField['label']) ?></span>
            <textarea rows="2" disabled></textarea>
        </label>
        <?php
        return;
    }
    ?>
    <label>
        <span><?= htmlspecialchars((string) $approvalField['label']) ?></span>
        <input
            type="<?= htmlspecialchars((string) $approvalField['type']) ?>"
            value="<?= htmlspecialchars((string) $approvalField['value']) ?>"
            placeholder="<?= htmlspecialchars((string) $approvalField['placeholder']) ?>"
            disabled
        >
    </label>
    <?php
};
?>
<?php if ($approvalSections !== []): ?>
    <div class="approval-grid standardized-approval-grid" aria-label="Approval workflow preview">
        <?php foreach ($approvalSections as $approvalSection): ?>
            <section class="panel template-panel approval-template-panel">
                <div class="panel-header">
                    <div>
                        <span class="section-label"><?= htmlspecialchars((string) ($approvalSection['eyebrow'] ?? 'Approval Template')) ?></span>
                        <h2><?= htmlspecialchars((string) $approvalSection['title']) ?></h2>
                    </div>
                </div>
                <?php $hasDecisionField = array_filter($approvalSection['fields'], static fn (array $field): bool => $field['kind'] === 'decision') !== []; ?>
                <?php if ($hasDecisionField): ?>
                    <div class="approval-fields-grid approval-fields-stacked">
                        <?php for ($column = 0; $column < 2; $column++): ?>
                            <div class="approval-field-column">
                                <?php foreach ($approvalSection['fields'] as $fieldIndex => $approvalField): ?>
                                    <?php if ($fieldIndex % 2 === $column): ?>
                                        <?php $renderApprovalField($approvalField); ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                <?php else: ?>
                    <div class="fields-grid approval-fields-grid">
                        <?php foreach ($approvalSection['fields'] as $approvalField): ?>
                            <?php $renderApprovalField($approvalField); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
