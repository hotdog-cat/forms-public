<?php

use FormsPublic\Core\Session;

$basePath = rtrim((string) $config['base_path'], '/');
$employee = (array) ($formSession['employee'] ?? []);
$dateFiled = (string) ($old['date_filled'] ?? date('Y-m-d'));
$leaveTypes = [
    'Service Incentive Leave',
    'Leave w/o Pay',
    'Emergency Leave',
    'Maternity/Paternity Leave',
    'Solo Parent Leave',
    'SSS Leave',
    'Sick Leave w/o pay',
    'Vacation leave w/o pay',
];
$selectedLeaveType = array_map('strval', (array) ($old['leave_types'] ?? []))[0] ?? '';
$fieldError = static fn (string $name): string => (string) ($errors[$name][0] ?? '');
?>
<div class="leave-page leave-form-design">
    <form class="form-shell" method="post" data-dynamic-form data-leave-form>
        <input type="hidden" name="_token" value="<?= htmlspecialchars(Session::token()) ?>">

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <section class="panel employee-panel employee-information-section">
            <div class="panel-header">
                <div>
                    <span class="section-label">Employee Information</span>
                    <h2>Request Details</h2>
                </div>
            </div>
            <div class="fields-grid">
                <label>
                    <span>Name</span>
                    <input value="<?= htmlspecialchars((string) ($employee['name'] ?? '')) ?>" type="text" disabled>
                </label>
                <label>
                    <span>Company</span>
                    <input name="payload[company]" value="<?= htmlspecialchars((string) ($old['company'] ?? $employee['company'] ?? '')) ?>" type="text" placeholder="Not yet set">
                </label>
                <label>
                    <span>Position</span>
                    <input name="payload[position]" value="<?= htmlspecialchars((string) ($old['position'] ?? $employee['position'] ?? '')) ?>" type="text" readonly>
                </label>
                <label>
                    <span>Department</span>
                    <input name="payload[department]" value="<?= htmlspecialchars((string) ($old['department'] ?? $employee['department'] ?? '')) ?>" type="text" placeholder="Not yet set">
                </label>
                <label>
                    <span>Date Filed</span>
                    <input name="payload[date_filled]" value="<?= htmlspecialchars($dateFiled) ?>" type="date" readonly class="<?= $fieldError('date_filled') !== '' ? 'invalid' : '' ?>">
                    <?php if ($fieldError('date_filled') !== ''): ?><small><?= htmlspecialchars($fieldError('date_filled')) ?></small><?php endif; ?>
                </label>
            </div>
        </section>

        <section class="panel">
            <div class="panel-header">
                <div>
                    <span class="section-label">Leave Availment</span>
                    <h2>Leave Type</h2>
                </div>
            </div>
            <div class="fields-grid leave-details">
                <label>
                    <span>Leave Type</span>
                    <select name="payload[leave_types][]" required class="<?= $fieldError('leave_types') !== '' ? 'invalid' : '' ?>">
                        <option value="" disabled <?= $selectedLeaveType === '' ? 'selected' : '' ?>>Select leave type</option>
                        <?php foreach ($leaveTypes as $leaveType): ?>
                            <option value="<?= htmlspecialchars($leaveType) ?>" <?= $selectedLeaveType === $leaveType ? 'selected' : '' ?>><?= htmlspecialchars($leaveType) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($fieldError('leave_types') !== ''): ?><small><?= htmlspecialchars($fieldError('leave_types')) ?></small><?php endif; ?>
                </label>
                <label>
                    <span>From</span>
                    <input name="payload[date_from]" value="<?= htmlspecialchars((string) ($old['date_from'] ?? '')) ?>" type="date" required data-leave-from class="<?= $fieldError('date_from') !== '' ? 'invalid' : '' ?>">
                    <?php if ($fieldError('date_from') !== ''): ?><small><?= htmlspecialchars($fieldError('date_from')) ?></small><?php endif; ?>
                </label>
                <label>
                    <span>End</span>
                    <input name="payload[date_to]" value="<?= htmlspecialchars((string) ($old['date_to'] ?? '')) ?>" type="date" required data-leave-to class="<?= $fieldError('date_to') !== '' ? 'invalid' : '' ?>">
                    <?php if ($fieldError('date_to') !== ''): ?><small><?= htmlspecialchars($fieldError('date_to')) ?></small><?php endif; ?>
                </label>
                <label>
                    <span>No. of Days of Leave</span>
                    <input type="number" readonly data-leave-days aria-live="polite">
                </label>
            </div>
            <label class="full-field reason-field">
                <span>Reason For Leave Availment</span>
                <textarea name="payload[reason]" rows="3" required class="<?= $fieldError('reason') !== '' ? 'invalid' : '' ?>"><?= htmlspecialchars((string) ($old['reason'] ?? '')) ?></textarea>
                <?php if ($fieldError('reason') !== ''): ?><small><?= htmlspecialchars($fieldError('reason')) ?></small><?php endif; ?>
            </label>
        </section>

        <div class="approval-grid" aria-label="Approval workflow preview">
            <section class="panel template-panel">
                <div class="panel-header">
                    <div><span class="section-label">Approval Template</span><h2>Immediate Head's Approval</h2></div>
                </div>
                <div class="fields-grid">
                    <label><span>Name &amp; Position</span><input type="text" disabled></label>
                    <div class="decision-box">
                        <span>Decision</span>
                        <label><input type="checkbox" disabled> Approved</label>
                        <label><input type="checkbox" disabled> Disapproved</label>
                    </div>
                    <label class="wide"><span>Remarks</span><textarea rows="2" disabled></textarea></label>
                </div>
            </section>

            <section class="panel template-panel hr-panel">
                <div class="panel-header">
                    <div><span class="section-label">Approval Template</span><h2>Final HR Approval</h2></div>
                </div>
                <div class="fields-grid">
                    <div class="decision-box">
                        <span>Pay Status</span>
                        <label><input type="checkbox" disabled> With Pay</label>
                        <label><input type="checkbox" disabled> Without Pay</label>
                    </div>
                    <label><span>Beginning Balance</span><input type="text" disabled></label>
                    <label><span>Leave Used</span><input type="text" disabled></label>
                    <label><span>Ending Balance</span><input type="text" disabled></label>
                    <div class="decision-box">
                        <span>Final Decision</span>
                        <label><input type="checkbox" disabled> Approved</label>
                        <label><input type="checkbox" disabled> Disapproved</label>
                    </div>
                    <label><span>Approved / Disapproved By</span><input type="text" disabled></label>
                    <label class="wide"><span>Remarks</span><textarea rows="2" disabled></textarea></label>
                </div>
            </section>
        </div>

        <div class="form-actions">
            <a class="secondary-link" href="<?= htmlspecialchars($basePath) ?>/">Cancel</a>
            <button type="submit">Submit</button>
        </div>
    </form>
</div>

<script src="<?= htmlspecialchars(rtrim((string) ($config['asset_path'] ?? $basePath), '/')) ?>/assets/js/forms.js" defer></script>
