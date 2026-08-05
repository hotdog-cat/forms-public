<?php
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
$selectedLeaveTypes = array_map(
    static fn (mixed $value): string => strtolower(trim((string) $value)),
    (array) ($printPayload['leave_types'] ?? []),
);
$isSelectedLeave = static fn (string $type): bool => in_array(strtolower($type), $selectedLeaveTypes, true);
$headApproval = $approvalValue((array) ($printSubmission['immediate_head_approval'] ?? []));
$hrApproval = $approvalValue((array) ($printSubmission['human_resources'] ?? []));
$hrDetails = (array) ($printSubmission['human_resources'] ?? []);
$normalizePrintChoice = static fn (mixed $value): string => strtolower(str_replace(['_', '-'], ' ', trim((string) $value)));
$hrPayStatus = $normalizePrintChoice($hrDetails['pay_status'] ?? '');
?>
<article class="leave-half-print-document" data-print-document data-print-document-half-letter>
    <header class="leave-half-header">
        <div class="leave-half-company">
            <?php if (!empty($printCompany['logo_url'])): ?>
                <img src="<?= htmlspecialchars((string) $printCompany['logo_url']) ?>" alt="">
            <?php endif; ?>
            <div>
                <strong><?= htmlspecialchars((string) ($printCompany['code'] ?? 'BLWTC')) ?></strong>
                <span><?= htmlspecialchars((string) ($printCompany['name'] ?? $printEmployee['company'] ?? '')) ?></span>
            </div>
        </div>
        <h1>Leave Form</h1>
        <dl class="leave-half-document-details">
            <div><dt>Form No.:</dt><dd><?= htmlspecialchars((string) ($printSubmission['form_number'] ?? '-')) ?></dd></div>
            <div><dt>Date Filed:</dt><dd><?= htmlspecialchars($formatPrintDate($printSubmission['submitted_at'] ?? $printPayload['date_filled'] ?? null)) ?></dd></div>
        </dl>
    </header>

    <section class="leave-half-block employee">
        <h2>Employee Information</h2>
        <dl class="leave-half-employee-grid">
            <?php foreach ([
                'Name' => $printEmployee['name'] ?? $printPayload['name'] ?? null,
                'Company' => $printEmployee['company'] ?? $printPayload['company'] ?? null,
                'Position' => $printEmployee['position'] ?? $printPayload['position'] ?? null,
                'Department' => $printEmployee['department'] ?? $printPayload['department'] ?? null,
            ] as $label => $value): ?>
                <div><dt><?= htmlspecialchars($label) ?></dt><dd><?= htmlspecialchars($formatPrintValue($value)) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>

    <section class="leave-half-block leave-details-block">
        <h2>Type of Leave to be Availed</h2>
        <div class="leave-half-type-grid">
            <?php foreach ($leaveTypes as $leaveType): ?>
                <div>
                    <span class="leave-half-checkbox"><?= $isSelectedLeave($leaveType) ? '✓' : '' ?></span>
                    <strong><?= htmlspecialchars($leaveType) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
        <dl class="leave-half-date-grid">
            <div><dt>From</dt><dd><?= htmlspecialchars($formatPrintDate($printPayload['date_from'] ?? null)) ?></dd></div>
            <div><dt>End</dt><dd><?= htmlspecialchars($formatPrintDate($printPayload['date_to'] ?? null)) ?></dd></div>
            <div><dt>No. of Days of Leave</dt><dd><?= htmlspecialchars($formatPrintValue($printPayload['number_of_days'] ?? null)) ?></dd></div>
            <div><dt>Reason for Leave Availment</dt><dd><?= htmlspecialchars($formatPrintValue($printPayload['reason'] ?? null)) ?></dd></div>
        </dl>
        <div class="leave-half-requested-by">
            <strong>Requested By:</strong>
            <div class="leave-half-signature">
                <div>
                    <strong><?= htmlspecialchars($formatPrintValue($printEmployee['name'] ?? $printPayload['name'] ?? null)) ?></strong>
                    <span><?= htmlspecialchars($formatPrintValue($printEmployee['position'] ?? $printPayload['position'] ?? null)) ?></span>
                </div>
                <small>Employee's Printed Name and Signature</small>
            </div>
        </div>
    </section>

    <section class="leave-half-block head-approval">
        <h2>Immediate Head's Approval</h2>
        <div class="leave-half-head-layout">
            <div class="leave-half-decision-list">
                <span><i><?= $headApproval['decision'] === 'approved' ? '✓' : '' ?></i> Approved</span>
                <span><i><?= in_array($headApproval['decision'], ['disapproved', 'rejected'], true) ? '✓' : '' ?></i> Disapproved</span>
            </div>
            <div class="leave-half-signature">
                <div>
                    <strong><?= htmlspecialchars((string) $headApproval['name']) ?>&nbsp;</strong>
                    <span><?= htmlspecialchars((string) $headApproval['position']) ?>&nbsp;</span>
                </div>
                <small>Immediate Head's Signature Over Printed Name</small>
            </div>
        </div>
    </section>

    <section class="leave-half-block hr-approval">
        <h2>Final HR Approval</h2>
        <div class="leave-half-pay-grid">
            <span><i><?= $hrPayStatus === 'with pay' ? '✓' : '' ?></i> With Pay</span>
            <span><i><?= $hrPayStatus === 'without pay' ? '✓' : '' ?></i> Without Pay</span>
        </div>
        <dl class="leave-half-balance-grid">
            <div><dt>Beginning Balance</dt><dd><?= htmlspecialchars($formatPrintValue($hrDetails['service_incentive_leave_beginning_balance'] ?? $hrDetails['beginning_balance'] ?? null)) ?></dd></div>
            <div><dt>Leave Used</dt><dd><?= htmlspecialchars($formatPrintValue($hrDetails['leave_used'] ?? null)) ?></dd></div>
            <div><dt>Ending Balance</dt><dd><?= htmlspecialchars($formatPrintValue($hrDetails['ending_balance'] ?? null)) ?></dd></div>
            <div class="wide"><dt>Remarks</dt><dd><?= htmlspecialchars($formatPrintValue($hrApproval['remarks'] ?? null)) ?></dd></div>
        </dl>
        <div class="leave-half-final-decisions">
            <span><i><?= $hrApproval['decision'] === 'approved' ? '✓' : '' ?></i> Approved</span>
            <span><i><?= in_array($hrApproval['decision'], ['disapproved', 'rejected'], true) ? '✓' : '' ?></i> Disapproved</span>
        </div>
        <div class="leave-half-final-signature">
            <strong>Final Decision By:</strong>
            <div class="leave-half-signature">
                <div>
                    <strong><?= htmlspecialchars((string) $hrApproval['name']) ?>&nbsp;</strong>
                    <span><?= htmlspecialchars((string) $hrApproval['position']) ?>&nbsp;</span>
                </div>
                <small>Human Resource Department</small>
            </div>
        </div>
    </section>
</article>
