<?php

$name = (string) ($field['name'] ?? '');
$label = (string) ($field['label'] ?? $name);
$type = (string) ($field['type'] ?? 'text');
$required = (bool) ($field['required'] ?? false);
$value = $old[$name] ?? '';
$fieldErrors = $errors[$name] ?? [];
$inputName = 'payload['.$name.']';
$inputId = 'field-'.preg_replace('/[^a-zA-Z0-9_-]/', '-', $name);
$fieldClassName = 'field-'.preg_replace('/[^a-zA-Z0-9_-]/', '-', $name);
$typeClassName = 'field-type-'.preg_replace('/[^a-zA-Z0-9_-]/', '-', $type);
$errorClass = $fieldErrors ? ' invalid' : '';
$disabledAttribute = empty($isEmployeeVerified) ? ' disabled' : '';
$attributes = '';
foreach (['min', 'max', 'step'] as $attribute) {
    if (isset($field[$attribute])) {
        $attributes .= ' '.$attribute.'="'.htmlspecialchars((string) $field[$attribute]).'"';
    }
}
if (! empty($field['readonly'])) {
    $attributes .= ' readonly';
}
?>
<div class="native-field <?= htmlspecialchars($fieldClassName) ?> <?= htmlspecialchars($typeClassName) ?> <?= in_array($type, ['repeater', 'textarea', 'checkbox-group'], true) ? 'field-wide' : '' ?>">
    <label class="field-label" for="<?= htmlspecialchars($inputId) ?>">
        <?= htmlspecialchars($label) ?><?= $required ? ' *' : '' ?>
    </label>

    <?php if ($type === 'textarea'): ?>
        <textarea id="<?= htmlspecialchars($inputId) ?>" name="<?= htmlspecialchars($inputName) ?>"
                  rows="4" class="<?= trim($errorClass) ?>" <?= $required ? 'required' : '' ?><?= $disabledAttribute ?>><?= htmlspecialchars((string) $value) ?></textarea>

    <?php elseif ($type === 'select'): ?>
        <?php
        $multipleValue = ! empty($field['multiple']);
        $selectedValues = is_array($value) ? array_map('strval', $value) : [(string) $value];
        ?>
        <select id="<?= htmlspecialchars($inputId) ?>"
                name="<?= htmlspecialchars($inputName.($multipleValue ? '[]' : '')) ?>"
                class="<?= trim($errorClass) ?>"
                <?= $multipleValue ? 'multiple' : '' ?>
                <?= $required ? 'required' : '' ?><?= $disabledAttribute ?>>
            <option value="">Select an option</option>
            <?php foreach ((array) ($field['options'] ?? []) as $option): ?>
                <?php
                $optionValue = (string) ($option['value'] ?? '');
                $optionLabel = (string) ($option['label'] ?? $optionValue);
                ?>
                <option value="<?= htmlspecialchars($optionValue) ?>"
                    <?= in_array($optionValue, $selectedValues, true) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($optionLabel) ?>
                </option>
            <?php endforeach; ?>
        </select>

    <?php elseif ($type === 'checkbox-group'): ?>
        <?php $selectedValues = is_array($value) ? array_map('strval', $value) : []; ?>
        <div class="choice-group<?= $fieldErrors ? ' invalid-group' : '' ?>">
            <?php foreach ((array) ($field['options'] ?? []) as $option): ?>
                <?php
                $optionValue = (string) ($option['value'] ?? '');
                $optionLabel = (string) ($option['label'] ?? $optionValue);
                ?>
                <label>
                    <input type="checkbox" name="<?= htmlspecialchars($inputName) ?>[]"
                           value="<?= htmlspecialchars($optionValue) ?>"
                           <?= in_array($optionValue, $selectedValues, true) ? 'checked' : '' ?><?= $disabledAttribute ?>>
                    <?= htmlspecialchars($optionLabel) ?>
                </label>
            <?php endforeach; ?>
        </div>

    <?php elseif ($type === 'checkbox'): ?>
        <input type="hidden" name="<?= htmlspecialchars($inputName) ?>" value="0"<?= $disabledAttribute ?>>
        <label class="toggle-field">
            <input id="<?= htmlspecialchars($inputId) ?>" type="checkbox"
                   name="<?= htmlspecialchars($inputName) ?>" value="1"
                   <?= in_array($value, [true, 1, '1', 'true', 'on'], true) ? 'checked' : '' ?><?= $disabledAttribute ?>>
            <span>Yes</span>
        </label>

    <?php elseif ($type === 'repeater'): ?>
        <?php
        $rows = is_array($value) && $value !== [] ? array_values($value) : [[]];
        $columns = (array) ($field['fields'] ?? []);
        ?>
        <div class="repeater" data-repeater data-name="<?= htmlspecialchars($name) ?>">
            <div class="repeater-rows" data-repeater-rows>
                <?php foreach ($rows as $rowIndex => $row): ?>
                    <div class="repeater-row" data-repeater-row>
                        <?php foreach ($columns as $column): ?>
                            <?php
                            $columnName = (string) $column['name'];
                            $columnType = (string) ($column['type'] ?? 'text');
                            $errorKey = $name.'.'.$rowIndex.'.'.$columnName;
                            $columnError = $errors[$errorKey][0] ?? null;
                            ?>
                            <label>
                                <span><?= htmlspecialchars((string) $column['label']) ?><?= ! empty($column['required']) ? ' *' : '' ?></span>
                                <?php if ($columnType === 'textarea'): ?>
                                    <textarea name="payload[<?= htmlspecialchars($name) ?>][<?= $rowIndex ?>][<?= htmlspecialchars($columnName) ?>]"
                                              rows="3" class="<?= $columnError ? 'invalid' : '' ?>"
                                              <?= ! empty($column['required']) ? 'required' : '' ?><?= $disabledAttribute ?>><?= htmlspecialchars((string) ($row[$columnName] ?? '')) ?></textarea>
                                <?php else: ?>
                                    <input type="<?= htmlspecialchars($columnType) ?>"
                                           name="payload[<?= htmlspecialchars($name) ?>][<?= $rowIndex ?>][<?= htmlspecialchars($columnName) ?>]"
                                           value="<?= htmlspecialchars((string) ($row[$columnName] ?? '')) ?>"
                                           class="<?= $columnError ? 'invalid' : '' ?>"
                                           min="<?= htmlspecialchars((string) ($column['min'] ?? '')) ?>"
                                           max="<?= htmlspecialchars((string) ($column['max'] ?? '')) ?>"
                                           step="<?= htmlspecialchars((string) ($column['step'] ?? ($columnType === 'number' ? 'any' : ''))) ?>"
                                           <?= ! empty($column['required']) ? 'required' : '' ?><?= $disabledAttribute ?>>
                                <?php endif; ?>
                                <?php if ($columnError): ?>
                                    <small class="field-error"><?= htmlspecialchars((string) $columnError) ?></small>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                        <button class="remove-row" type="button" data-remove-row<?= $disabledAttribute ?>>Remove</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="button button-secondary add-row" type="button" data-add-row<?= $disabledAttribute ?>>+ Add row</button>
        </div>

    <?php else: ?>
        <?php
        if ($value === '' && in_array($name, ['request_date', 'date_requested'], true)) {
            $value = date('Y-m-d');
        }
        ?>
        <input id="<?= htmlspecialchars($inputId) ?>" type="<?= htmlspecialchars($type) ?>"
               name="<?= htmlspecialchars($inputName) ?>" value="<?= htmlspecialchars((string) $value) ?>"
               class="<?= trim($errorClass) ?>" <?= $required ? 'required' : '' ?><?= $attributes ?><?= $disabledAttribute ?>>
    <?php endif; ?>

    <?php if ($fieldErrors): ?>
        <small class="field-error"><?= htmlspecialchars((string) $fieldErrors[0]) ?></small>
    <?php endif; ?>
</div>
