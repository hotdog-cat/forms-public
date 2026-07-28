<?php

use FormsPublic\Core\Session;

$basePath = rtrim((string) $config['base_path'], '/');
?>
<section class="access-layout">
    <form class="access-panel" method="post">
        <input type="hidden" name="_token" value="<?= htmlspecialchars(Session::token()) ?>">

        <?php if ($error && !$fieldError): ?>
            <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <label for="employee_id">Employee ID</label>
        <input id="employee_id" name="employee_id" type="text"
               value="<?= htmlspecialchars($employeeId) ?>"
               placeholder="Enter your employee ID" maxlength="50" required autofocus>
        <small>Use the employee ID issued by your company.</small>

        <?php if ($fieldError): ?>
            <p class="field-error"><?= htmlspecialchars($fieldError) ?></p>
        <?php endif; ?>

        <button class="button button-primary" type="submit">Continue to form</button>
        <button class="button button-success access-back" type="button"
                onclick="window.location.href = <?= htmlspecialchars(json_encode($basePath.'/', JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES) ?>">
            Back to Form Library
        </button>
        <p class="privacy-note">This link expires after five minutes and can only be used once.</p>
    </form>
</section>
