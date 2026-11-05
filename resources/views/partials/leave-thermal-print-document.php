<?php
$thermalLeaveTypes = array_values(array_filter(array_map(
    static fn (mixed $value): string => trim((string) $value),
    (array) ($printPayload['leave_types'] ?? []),
)));
$thermalLeaveType = $thermalLeaveTypes !== [] ? implode(', ', $thermalLeaveTypes) : '-';
$thermalHeadApproval = $approvalValue((array) ($printSubmission['immediate_head_approval'] ?? []));
$thermalDirectedToApproval = $approvalValue((array) ($printSubmission['directed_to_approval'] ?? []));
$thermalHasDirectedToApproval = $hasPrintValue($thermalDirectedToApproval['name'] ?? '');
$thermalEmployeeName = $formatPrintValue($printEmployee['name'] ?? $printPayload['name'] ?? null);
$thermalEmployeePosition = $formatPrintValue($printEmployee['position'] ?? $printPayload['position'] ?? null);
$thermalDays = $printPayload['number_of_days'] ?? null;

if (($thermalDays === null || $thermalDays === '') && !empty($printPayload['date_from']) && !empty($printPayload['date_to'])) {
    try {
        $thermalFrom = new DateTimeImmutable(substr((string) $printPayload['date_from'], 0, 10));
        $thermalTo = new DateTimeImmutable(substr((string) $printPayload['date_to'], 0, 10));
        if ($thermalTo >= $thermalFrom) {
            $thermalDays = $thermalFrom->diff($thermalTo)->days + 1;
        }
    } catch (Throwable) {
        $thermalDays = null;
    }
}
?>
<article class="submitted-print-document leave-thermal-print-document" data-print-document data-print-document-thermal>
    <header class="leave-thermal-header">
        <h1>Leave Form</h1>
        <dl>
            <div>
                <dt>Form No.:</dt>
                <dd><?= htmlspecialchars((string) ($printSubmission['form_number'] ?? '-')) ?></dd>
            </div>
            <div>
                <dt>Date Filed:</dt>
                <dd><?= htmlspecialchars($formatPrintDate($printSubmission['submitted_at'] ?? $printPayload['date_filled'] ?? null)) ?></dd>
            </div>
        </dl>
    </header>

    <section class="leave-thermal-details">
        <h2>Leave Availment</h2>
        <div class="leave-thermal-type">
            <span>Leave Type</span>
            <strong><?= htmlspecialchars($thermalLeaveType) ?></strong>
        </div>
        <dl class="leave-thermal-date-row">
            <div><dt>From</dt><dd><?= htmlspecialchars($formatPrintDate($printPayload['date_from'] ?? null)) ?></dd></div>
            <div><dt>End</dt><dd><?= htmlspecialchars($formatPrintDate($printPayload['date_to'] ?? null)) ?></dd></div>
        </dl>
        <dl class="leave-thermal-fields">
            <div><dt>No. of Days of Leave</dt><dd><?= htmlspecialchars($formatPrintValue($thermalDays)) ?></dd></div>
            <div><dt>Reason for Leave Availment</dt><dd><?= nl2br(htmlspecialchars($formatPrintValue($printPayload['reason'] ?? null))) ?></dd></div>
        </dl>
    </section>

    <section class="leave-thermal-requested">
        <h2>Requested By:</h2>
        <div class="leave-thermal-signature">
            <div>
                <strong><?= htmlspecialchars($thermalEmployeeName) ?></strong>
                <span><?= htmlspecialchars($thermalEmployeePosition) ?></span>
            </div>
            <small>Employee's Printed Name and Signature</small>
        </div>
    </section>

    <section class="leave-thermal-approval">
        <h2>Immediate Head's Approval</h2>
        <div class="leave-thermal-approval-grid">
            <div class="leave-thermal-decisions">
                <span>(<?= $thermalHeadApproval['decision'] === 'approved' ? '&#10003;' : '&nbsp;' ?>) <strong>Approved</strong></span>
                <span>(<?= in_array($thermalHeadApproval['decision'], ['disapproved', 'rejected'], true) ? '&#10003;' : '&nbsp;' ?>) <strong>Disapproved</strong></span>
            </div>
            <div class="leave-thermal-head-signature">
                <div>
                    <strong><?= htmlspecialchars((string) $thermalHeadApproval['name']) ?>&nbsp;</strong>
                    <span><?= htmlspecialchars((string) $thermalHeadApproval['position']) ?>&nbsp;</span>
                </div>
                <small>Immediate Head's Signature Over<br>Printed Name</small>
            </div>
        </div>
    </section>

    <?php if ($thermalHasDirectedToApproval): ?>
        <section class="leave-thermal-approval">
            <h2>Directed To Approval</h2>
            <div class="leave-thermal-approval-grid">
                <div class="leave-thermal-decisions">
                    <span>(<?= $thermalDirectedToApproval['decision'] === 'approved' ? '&#10003;' : '&nbsp;' ?>) <strong>Approved</strong></span>
                    <span>(<?= in_array($thermalDirectedToApproval['decision'], ['disapproved', 'rejected'], true) ? '&#10003;' : '&nbsp;' ?>) <strong>Disapproved</strong></span>
                </div>
                <div class="leave-thermal-head-signature">
                    <div>
                        <strong><?= htmlspecialchars((string) $thermalDirectedToApproval['name']) ?>&nbsp;</strong>
                        <span><?= htmlspecialchars((string) $thermalDirectedToApproval['position']) ?>&nbsp;</span>
                    </div>
                    <small>Signature Over<br>Printed Name</small>
                </div>
            </div>
        </section>
    <?php endif; ?>
</article>
