<?php
$halfWorkflow = $workflowByForm[$printCode] ?? [];
?>
<article class="leave-half-print-document generic-half-print-document" data-print-document data-print-document-half-letter>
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
        <h1><?= htmlspecialchars((string) ($printForm['title'] ?? 'Employee Form')) ?></h1>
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

    <section class="leave-half-block generic-half-request-block">
        <h2><?= htmlspecialchars($requestTitleByForm[$printCode] ?? 'Request Details') ?></h2>
        <dl class="generic-half-fields">
            <?php foreach ($printFields as $field): ?>
                <?php
                $name = (string) ($field['name'] ?? '');
                $label = (string) ($field['label'] ?? str_replace('_', ' ', $name));
                $value = $printPayload[$name] ?? null;
                $type = (string) ($field['type'] ?? 'text');
                ?>
                <?php if ($type === 'repeater' && is_array($value)): ?>
                    <div class="wide generic-half-table">
                        <dt><?= htmlspecialchars($label) ?></dt>
                        <dd><table><thead><tr>
                            <?php foreach ((array) ($field['fields'] ?? []) as $column): ?>
                                <th><?= htmlspecialchars((string) ($column['label'] ?? $column['name'] ?? '')) ?></th>
                            <?php endforeach; ?>
                        </tr></thead><tbody>
                            <?php foreach ($value as $row): ?><tr>
                                <?php foreach ((array) ($field['fields'] ?? []) as $column): ?>
                                    <?php $columnName = (string) ($column['name'] ?? ''); ?>
                                    <td><?= htmlspecialchars($formatPrintValue(is_array($row) ? ($row[$columnName] ?? null) : null)) ?></td>
                                <?php endforeach; ?>
                            </tr><?php endforeach; ?>
                        </tbody></table></dd>
                    </div>
                <?php else: ?>
                    <div class="<?= in_array($type, ['textarea', 'checkbox-group'], true) ? 'wide' : '' ?>">
                        <dt><?= htmlspecialchars($label) ?></dt>
                        <dd><?= nl2br(htmlspecialchars($formatPrintFieldValue($value, $type))) ?></dd>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </dl>
    </section>

    <section class="leave-half-requested-card">
        <strong>Requested By:</strong>
        <div class="leave-half-signature">
            <div>
                <strong><?= htmlspecialchars($formatPrintValue($printEmployee['name'] ?? $printPayload['requested_by'] ?? $printPayload['name'] ?? null)) ?></strong>
                <span><?= htmlspecialchars($formatPrintValue($printEmployee['position'] ?? $printPayload['requested_by_position'] ?? null)) ?></span>
            </div>
            <small>Employee's Printed Name and Signature</small>
        </div>
    </section>

    <?php foreach ($halfWorkflow as $index => $step): ?>
        <?php
        $approval = $approvalValue((array) ($printSubmission[$step['key']] ?? []));
        $isFirstApproval = $index === 0;
        $isHrApproval = $step['key'] === 'human_resources';
        ?>
        <section class="leave-half-block generic-half-approval <?= $isFirstApproval ? 'first-approval' : '' ?>">
            <h2><?= htmlspecialchars($step['title']) ?></h2>
            <?php if ($isFirstApproval): ?>
                <div class="leave-half-head-layout">
                    <div class="leave-half-decision-list">
                        <span><i><?= $approval['decision'] === 'approved' ? '✓' : '' ?></i> Approved</span>
                        <span><i><?= in_array($approval['decision'], ['disapproved', 'rejected'], true) ? '✓' : '' ?></i> Disapproved</span>
                    </div>
                    <div class="leave-half-signature">
                        <div><strong><?= htmlspecialchars((string) $approval['name']) ?>&nbsp;</strong><span><?= htmlspecialchars((string) $approval['position']) ?>&nbsp;</span></div>
                        <small><?= htmlspecialchars($step['caption']) ?></small>
                    </div>
                </div>
            <?php else: ?>
                <div class="leave-half-final-decisions">
                    <span><i><?= $approval['decision'] === 'approved' ? '✓' : '' ?></i> Approved</span>
                    <span><i><?= in_array($approval['decision'], ['disapproved', 'rejected'], true) ? '✓' : '' ?></i> Disapproved</span>
                </div>
                <div class="leave-half-final-signature">
                    <strong><?= $isHrApproval ? 'Final Decision By:' : 'Approved By:' ?></strong>
                    <div class="leave-half-signature">
                        <div><strong><?= htmlspecialchars((string) $approval['name']) ?>&nbsp;</strong><span><?= htmlspecialchars((string) $approval['position']) ?>&nbsp;</span></div>
                        <small><?= htmlspecialchars($step['caption']) ?></small>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</article>
