<?php use FormsPublic\Core\Session; ?>
<section class="access-layout">
    <div class="access-copy">
        <span class="eyebrow">Employee self-service</span>
        <h1>My submission history</h1>
        <p>Enter your employee ID to view submitted forms and their current approval status.</p>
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

        <button class="button button-primary" type="submit">View my history</button>
    </form>
</section>
