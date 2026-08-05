<?php

$employeeDateFiled = (string) ($old['date_filled'] ?? date('Y-m-d'));
$employeeInfoAttribute = empty($isEmployeeVerified) ? 'disabled' : 'readonly';
?>
<label>
    <span>Name</span>
    <input value="<?= htmlspecialchars((string) ($employee['name'] ?? '')) ?>" type="text" disabled>
</label>
<label>
    <span>Company</span>
    <input
        name="payload[company]"
        value="<?= htmlspecialchars((string) ($old['company'] ?? $employee['company'] ?? '')) ?>"
        type="text"
        placeholder="Not yet set"
        <?= $employeeInfoAttribute ?>
    >
</label>
<label>
    <span>Position</span>
    <input
        name="payload[position]"
        value="<?= htmlspecialchars((string) ($old['position'] ?? $employee['position'] ?? '')) ?>"
        type="text"
        <?= $employeeInfoAttribute ?>
    >
</label>
<label>
    <span>Department</span>
    <input
        name="payload[department]"
        value="<?= htmlspecialchars((string) ($old['department'] ?? $employee['department'] ?? '')) ?>"
        type="text"
        placeholder="Not yet set"
        <?= $employeeInfoAttribute ?>
    >
</label>
<label>
    <span>Date Filed</span>
    <input
        name="payload[date_filled]"
        value="<?= htmlspecialchars($employeeDateFiled) ?>"
        type="date"
        <?= $employeeInfoAttribute ?>
    >
</label>
