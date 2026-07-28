<?php

use FormsPublic\Core\Session;

$basePath = rtrim((string) $config['base_path'], '/');
?>
<section class="access-layout">
    <div class="access-copy">
        <a class="back-link" href="<?= htmlspecialchars($basePath) ?>/">&larr; Back to Form Library</a>
        <span class="eyebrow">Identity check</span>
        <h1><?= htmlspecialchars((string) $form['title']) ?></h1>
        <p>Enter your employee ID. After verification, you will continue to the secure HRIS form.</p>
    </div>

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
        <p class="privacy-note">This link expires after five minutes and can only be used once.</p>
    </form>
</section>
