<?php

declare(strict_types=1);

namespace FormsPublic\Controllers;

use FormsPublic\Core\Session;
use FormsPublic\Core\View;
use FormsPublic\Http\FormsApiClient;
use FormsPublic\Http\FormsApiException;

final class FormController
{
    public function __construct(
        private readonly FormsApiClient $api,
        private readonly View $view,
        private readonly array $config,
    ) {
    }

    public function index(): void
    {
        $forms = array_values((array) ($this->config['forms'] ?? []));
        $loadError = null;
        $success = Session::pullFlash('success');

        $this->view->render('forms/index', compact('forms', 'loadError', 'success') + [
            'pageTitle' => 'Choose a form to submit',
        ]);
    }

    public function show(string $code): void
    {
        $form = $this->findForm($code);
        if ($form === null) {
            $this->notFound();

            return;
        }

        Session::forget($this->formSessionKey($code));
        $this->renderAccess($form);
    }

    public function verifyEmployee(string $code): void
    {
        $form = $this->findForm($code);
        if ($form === null) {
            $this->notFound();

            return;
        }

        $employeeId = trim((string) ($_POST['employee_id'] ?? ''));
        $error = null;
        $fieldError = null;

        if (!Session::validateToken($_POST['_token'] ?? null)) {
            $error = 'Your portal session expired. Please refresh the page and try again.';
        } elseif ($employeeId === '') {
            $fieldError = 'Employee ID is required.';
        } else {
            try {
                $formSession = $this->api->createSession($employeeId, $code);
                $formSession['form'] = $form;
                Session::put($this->formSessionKey($code), $formSession);
                $this->redirectToPortal('/forms/'.rawurlencode($code).'/fill');
            } catch (FormsApiException $exception) {
                $error = $exception->getMessage();
                $fieldError = $exception->errors['employee_id'][0] ?? null;
            }
        }

        $this->renderAccess($form, $employeeId, $error, $fieldError);
    }

    public function fill(string $code): void
    {
        $formSession = Session::get($this->formSessionKey($code));
        if (!is_array($formSession)) {
            $this->redirectToPortal('/forms/'.rawurlencode($code));
        }

        $this->renderFill($formSession);
    }

    public function submit(string $code): void
    {
        $formSession = Session::get($this->formSessionKey($code));
        if (!is_array($formSession)) {
            $this->redirectToPortal('/forms/'.rawurlencode($code));
        }

        $payload = $this->normalizePayload((array) ($_POST['payload'] ?? []));
        $errors = [];
        $error = null;

        if (!Session::validateToken($_POST['_token'] ?? null)) {
            $error = 'Your portal session expired. Please refresh the page and try again.';
        } else {
            try {
                $result = $this->api->submit((string) $formSession['session_token'], $payload);
                Session::forget($this->formSessionKey($code));
                Session::flash('success', (string) ($result['message'] ?? 'Form submitted successfully.'));
                $this->redirectToPortal('/');
            } catch (FormsApiException $exception) {
                $error = $exception->getMessage();
                $errors = $this->payloadErrors($exception->errors);
            }
        }

        $this->renderFill($formSession, $payload, $errors, $error);
    }

    public function redirectHome(): never
    {
        $this->redirectToPortal('/');
    }

    public function redirectLegacyAccess(): never
    {
        $code = trim((string) ($_GET['form'] ?? ''));
        $this->redirectToPortal($code !== '' ? '/forms/'.rawurlencode($code) : '/');
    }

    private function findForm(string $code): ?array
    {
        $form = $this->config['forms'][$code] ?? null;

        return is_array($form) ? $form : null;
    }

    private function renderAccess(
        array $form,
        string $employeeId = '',
        ?string $error = null,
        ?string $fieldError = null,
    ): void {
        $this->view->render('forms/access', compact('form', 'employeeId', 'error', 'fieldError') + [
            'pageTitle' => (string) $form['title'],
        ]);
    }

    private function renderFill(
        array $formSession,
        array $old = [],
        array $errors = [],
        ?string $error = null,
    ): void {
        $code = (string) ($formSession['form']['code'] ?? '');
        $createViews = [
            'leave' => 'LeaveCreateForm',
            'overtime' => 'OvertimeCreateForm',
            'undertime' => 'UndertimeCreateForm',
            'tardiness' => 'TardinessCreateForm',
            'official-business' => 'OfficialBusinessCreateForm',
            'civilian-pass' => 'CivilianPassCreateForm',
            'gate-pass' => 'GatePassCreateForm',
            'access-pass' => 'AccessPassCreateForm',
            'temporary-entry-pass' => 'TemporaryEntryPassCreateForm',
            'vehicle-use' => 'VehicleUseCreateForm',
            'work-permit' => 'WorkPermitCreateForm',
            'manpower-request' => 'ManpowerRequestCreateForm',
            'cash-loan' => 'CashLoanCreateForm',
            'cash-advance' => 'CashAdvanceCreateForm',
            'medical-assistance' => 'MedicalAssistanceCreateForm',
            'coe-requisition' => 'CoeRequisitionCreateForm',
            'supply-requisition' => 'SupplyRequisitionCreateForm',
            'manhours-adjustment' => 'ManhoursAdjustmentCreateForm',
            'materials-pull-out' => 'MaterialsPullOutCreateForm',
        ];
        $view = isset($createViews[$code])
            ? 'forms/create/'.$createViews[$code]
            : 'forms/fill';

        $this->view->render($view, compact('formSession', 'old', 'errors', 'error') + [
            'pageTitle' => (string) ($formSession['form']['title'] ?? 'Employee Form'),
        ]);
    }

    private function normalizePayload(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $payload[$key] = array_values(array_map(
                    fn ($item) => is_array($item) ? $this->normalizePayload($item) : $item,
                    $value,
                ));
            }
        }

        return $payload;
    }

    private function payloadErrors(array $errors): array
    {
        $normalized = [];
        foreach ($errors as $key => $messages) {
            $normalized[preg_replace('/^payload\./', '', (string) $key)] = $messages;
        }

        return $normalized;
    }

    private function formSessionKey(string $code): string
    {
        return 'form_session_'.preg_replace('/[^a-z0-9_-]/i', '', $code);
    }

    private function notFound(): void
    {
        $this->view->render('errors/404', ['pageTitle' => 'Form not found'], 404);
    }

    private function redirectToPortal(string $path): never
    {
        $basePath = rtrim((string) ($this->config['base_path'] ?? ''), '/');
        header('Location: '.$basePath.'/'.ltrim($path, '/'), true, 303);
        exit;
    }
}
