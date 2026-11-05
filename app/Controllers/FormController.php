<?php

declare(strict_types=1);

namespace FormsPublic\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use FormsPublic\Core\Session;
use FormsPublic\Core\View;
use FormsPublic\Http\FormsApiClient;
use FormsPublic\Http\FormsApiException;

final class FormController
{
    private array $companySettings = [];

    public function __construct(
        private readonly FormsApiClient $api,
        private readonly View $view,
        private readonly array $config,
    ) {
    }

    public function index(): void
    {
        $forms = $this->formsForLibrary();
        $loadError = null;
        $success = Session::pullFlash('success');
        $submittedForm = Session::pullFlash('submitted_form');

        $this->view->render('forms/index', compact('forms', 'loadError', 'success', 'submittedForm') + [
            'pageTitle' => 'Choose a form to submit',
            'pageShellClass' => 'request-library-page',
            'showInquiry' => true,
        ] + $this->viewData());
    }

    public function show(string $code): void
    {
        $form = $this->findForm($code);
        if ($form === null) {
            $this->notFound();

            return;
        }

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
        $selectedCompany = $this->normalizeCompanyCode((string) ($_POST['employee_company_code'] ?? ''));
        $error = null;
        $fieldError = null;

        if (!Session::validateToken($_POST['_token'] ?? null)) {
            $error = 'Your portal session expired. Please refresh the page and try again.';
        } elseif ($employeeId === '') {
            $fieldError = 'Employee ID is required.';
        } else {
            try {
                $employeeCompany = $selectedCompany ?? $this->resolveEmployeeCompanyCode($employeeId);
                if ($employeeCompany === null) {
                    throw new FormsApiException('Employee company is not set in HRIS.', [
                        'employee_id' => ['Employee company is not set in HRIS.'],
                    ], 422);
                }

                $formSession = $this->api->createSession($employeeId, $code, $employeeCompany);
                $employee = (array) ($formSession['employee'] ?? []);
                $employeeForm = $this->findFormForCompany($employeeCompany, $code);
                if ($employeeForm === null) {
                    throw new FormsApiException('This form is not available for the employee company.', [
                        'employee_id' => ['This form is not available for the employee company.'],
                    ], 404);
                }

                $formSession['form'] = array_replace_recursive($employeeForm, (array) ($formSession['form'] ?? []));
                $formSession['company_code'] = $employeeCompany;
                Session::put($this->formSessionKey($code), $formSession);
                $this->redirectToPortal('/forms/'.rawurlencode($code).'/fill');
            } catch (FormsApiException $exception) {
                $error = $exception->getMessage();
                $fieldError = $exception->errors['employee_id'][0] ?? null;
            }
        }

        $this->renderAccess($form, $employeeId, $error, $fieldError);
    }

    public function searchEmployees(string $code): void
    {
        if ($this->findForm($code) === null) {
            $this->json(['message' => 'Form not found.'], 404);
        }

        $query = trim((string) ($_GET['q'] ?? ''));
        if ($query === '') {
            $this->json(['data' => []]);
        }

        try {
            $this->json(['data' => $this->searchEmployeesAcrossCompanies($query)]);
        } catch (FormsApiException $exception) {
            $this->json(['message' => $exception->getMessage()], $exception->status >= 400 ? $exception->status : 502);
        }
    }

    public function searchInquiryEmployees(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        if (strlen($query) < 2) {
            $this->json(['data' => []]);
        }

        try {
            $this->json(['data' => $this->searchEmployeesAcrossCompanies($query)]);
        } catch (FormsApiException $exception) {
            $this->json(['message' => $exception->getMessage()], $exception->status >= 400 ? $exception->status : 502);
        }
    }

    public function recentInquiryRequests(): void
    {
        $employeeId = trim((string) ($_GET['employee_id'] ?? ''));
        $selectedCompany = $this->normalizeCompanyCode((string) ($_GET['company_code'] ?? ''));
        if ($employeeId === '') {
            $this->json(['message' => 'Please select a valid employee.'], 422);
        }

        try {
            $employeeCompany = $selectedCompany ?? $this->resolveEmployeeCompanyCode($employeeId);
            if ($employeeCompany === null) {
                $this->json(['message' => 'Employee company is not set in HRIS.'], 422);
            }

            $session = $this->api->createSession($employeeId, 'history', $employeeCompany);
            $employee = (array) ($session['employee'] ?? []);
            $result = $this->api->history((string) ($session['session_token'] ?? ''), $employeeCompany);
            $payrollSchedule = $this->payrollScheduleForEmployee($employee);
            [$cutoffStart, $cutoffEnd] = $this->currentPayrollCutoff(
                firstPeriodStart: $payrollSchedule['first_start'],
                firstPeriodEnd: $payrollSchedule['first_end'],
            );
            $requests = [];

            foreach ((array) ($result['data'] ?? []) as $request) {
                if (!is_array($request)) {
                    continue;
                }

                $filedAt = $this->parseFiledDate($request['submitted_at'] ?? null);
                if ($filedAt === null || $filedAt < $cutoffStart || $filedAt > $cutoffEnd) {
                    continue;
                }

                $request['submitted_at'] = $filedAt->format('M j, Y');
                $request['_filed_timestamp'] = $filedAt->getTimestamp();
                $requests[] = $request;
            }

            usort($requests, static fn (array $a, array $b): int =>
                ((int) ($b['_filed_timestamp'] ?? 0)) <=> ((int) ($a['_filed_timestamp'] ?? 0))
            );
            $requests = array_map(static function (array $request): array {
                unset($request['_filed_timestamp']);

                return $request;
            }, $requests);

            $this->json([
                'data' => $requests,
                'employee' => $employee,
                'cutoff' => [
                    'start' => $cutoffStart->format('M j, Y'),
                    'end' => $cutoffEnd->format('M j, Y'),
                    'company' => $payrollSchedule['company'],
                ],
            ]);
        } catch (FormsApiException $exception) {
            $this->json(['message' => $exception->getMessage()], $exception->status >= 400 ? $exception->status : 502);
        }
    }

    public function inquiryRequests(string $code): void
    {
        $form = $this->findForm($code);
        if ($form === null) {
            $this->json(['message' => 'Form not found.'], 404);
        }

        $employeeId = trim((string) ($_GET['employee_id'] ?? ''));
        $selectedCompany = $this->normalizeCompanyCode((string) ($_GET['company_code'] ?? ''));
        if ($employeeId === '') {
            $this->json(['message' => 'Please select a valid employee.'], 422);
        }

        try {
            $employeeCompany = $selectedCompany ?? $this->resolveEmployeeCompanyCode($employeeId);
            if ($employeeCompany === null) {
                $this->json(['message' => 'Employee company is not set in HRIS.'], 422);
            }

            $session = $this->api->createSession($employeeId, 'history', $employeeCompany);
            $employee = (array) ($session['employee'] ?? []);
            $form = $this->findFormForCompany($employeeCompany, $code);
            if ($form === null) {
                $this->json(['message' => 'This form is not available for the employee company.'], 404);
            }

            $result = $this->api->history((string) ($session['session_token'] ?? ''), $employeeCompany);
            $formTitle = (string) ($form['title'] ?? '');
            $requests = array_values(array_filter(
                (array) ($result['data'] ?? []),
                static fn ($request): bool => is_array($request)
                    && strcasecmp(trim((string) ($request['form_type'] ?? '')), trim($formTitle)) === 0,
            ));

            $this->json([
                'data' => $requests,
                'employee' => $employee,
            ]);
        } catch (FormsApiException $exception) {
            $this->json(['message' => $exception->getMessage()], $exception->status >= 400 ? $exception->status : 502);
        }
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
                $employeeCompany = $this->normalizeCompanyCode((string) ($formSession['company_code'] ?? ''));
                $result = $this->api->submit((string) $formSession['session_token'], $payload, $employeeCompany);
                Session::forget($this->formSessionKey($code));
                Session::flash('success', (string) ($result['message'] ?? 'Form submitted successfully.'));
                Session::flash('submitted_form', [
                    'form' => (array) ($formSession['form'] ?? []),
                    'employee' => (array) ($formSession['employee'] ?? []),
                    'payload' => $payload,
                    'submission' => (array) ($result['submission'] ?? []),
                ]);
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

    private function findFormForCompany(string $company, string $code): ?array
    {
        foreach ($this->formsForCompany($company) as $form) {
            if (is_array($form) && (string) ($form['code'] ?? '') === $code) {
                return $form;
            }
        }

        return null;
    }

    private function formsForLibrary(): array
    {
        return array_values(array_filter(
            (array) ($this->config['forms'] ?? []),
            static fn ($form): bool => is_array($form),
        ));
    }

    private function formsForCompany(string $company): array
    {
        $localForms = (array) ($this->config['forms'] ?? []);
        $settings = $this->companySettingsFor($company);
        if ($settings === null) {
            return [];
        }

        $forms = (array) ($settings['forms'] ?? $settings['data'] ?? []);
        if ($forms === []) {
            return [];
        }

        $merged = [];
        foreach ($forms as $key => $form) {
            if (!is_array($form)) {
                continue;
            }

            $code = (string) ($form['code'] ?? (is_string($key) ? $key : ''));
            if ($code === '') {
                continue;
            }

            $local = (array) ($localForms[$code] ?? []);
            $merged[$code] = array_replace_recursive($local, $form, ['code' => $code]);
        }

        return array_values($merged);
    }

    private function renderAccess(
        array $form,
        string $employeeId = '',
        ?string $error = null,
        ?string $fieldError = null,
    ): void {
        Session::forget($this->formSessionKey((string) $form['code']));
        $this->renderFill(
            ['form' => $form, 'employee' => []],
            [],
            [],
            $error,
            false,
            $employeeId,
            $fieldError,
        );
    }

    private function renderFill(
        array $formSession,
        array $old = [],
        array $errors = [],
        ?string $error = null,
        ?bool $isEmployeeVerified = null,
        string $employeeId = '',
        ?string $fieldError = null,
    ): void {
        $code = (string) ($formSession['form']['code'] ?? '');
        $employee = (array) ($formSession['employee'] ?? []);
        $isEmployeeVerified ??= (string) ($formSession['session_token'] ?? '') !== '';
        if ($employeeId === '') {
            $employeeId = (string) ($employee['employee_id'] ?? '');
        }
        $formPostPath = '/forms/'.rawurlencode($code).($isEmployeeVerified ? '/fill' : '');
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
            'pageShellClass' => 'form-entry-page',
            'isEmployeeVerified' => $isEmployeeVerified,
            'employeeId' => $employeeId,
            'fieldError' => $fieldError,
            'formPostPath' => $formPostPath,
        ] + $this->viewData());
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

    /** @return array{DateTimeImmutable, DateTimeImmutable} */
    private function currentPayrollCutoff(
        ?DateTimeImmutable $today = null,
        int $firstPeriodStart = 6,
        int $firstPeriodEnd = 20,
    ): array
    {
        $timezone = new DateTimeZone((string) ($this->config['timezone'] ?? 'Asia/Manila'));
        $today = ($today ?? new DateTimeImmutable('today', $timezone))->setTimezone($timezone)->setTime(0, 0);
        $day = (int) $today->format('j');
        $secondPeriodStart = $firstPeriodEnd + 1;
        $secondPeriodEnd = $firstPeriodStart - 1;

        if ($day >= $firstPeriodStart && $day <= $firstPeriodEnd) {
            return [$today->setDate((int) $today->format('Y'), (int) $today->format('n'), $firstPeriodStart),
                $today->setDate((int) $today->format('Y'), (int) $today->format('n'), $firstPeriodEnd)->setTime(23, 59, 59)];
        }

        if ($day >= $secondPeriodStart) {
            return [$today->setDate((int) $today->format('Y'), (int) $today->format('n'), $secondPeriodStart),
                $today->modify('first day of next month')->setDate(
                    (int) $today->modify('first day of next month')->format('Y'),
                    (int) $today->modify('first day of next month')->format('n'),
                    $secondPeriodEnd,
                )->setTime(23, 59, 59)];
        }

        $previousMonth = $today->modify('first day of previous month');

        return [$previousMonth->setDate((int) $previousMonth->format('Y'), (int) $previousMonth->format('n'), $secondPeriodStart),
            $today->setDate((int) $today->format('Y'), (int) $today->format('n'), $secondPeriodEnd)->setTime(23, 59, 59)];
    }

    /** @return array{company: string, first_start: int, first_end: int} */
    private function payrollScheduleForEmployee(array $employee): array
    {
        $company = $employee['company'] ?? '';
        $companyText = is_array($company)
            ? implode(' ', array_map('strval', array_filter($company, static fn ($value): bool => is_scalar($value))))
            : (string) $company;
        $companyText .= ' '.(string) ($employee['company_code'] ?? '');

        $normalizedCompany = strtoupper($companyText);
        if (str_contains($normalizedCompany, 'BLWTC') || str_contains($normalizedCompany, 'BACOLOD LA WYNONA')) {
            return ['company' => 'BLWTC', 'first_start' => 11, 'first_end' => 25];
        }

        return ['company' => 'FGOC', 'first_start' => 6, 'first_end' => 20];
    }

    private function parseFiledDate(mixed $value): ?DateTimeImmutable
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        try {
            $timezone = new DateTimeZone((string) ($this->config['timezone'] ?? 'Asia/Manila'));

            return (new DateTimeImmutable($raw, $timezone))->setTimezone($timezone);
        } catch (\Exception) {
            return null;
        }
    }

    private function employeeCompanyCode(array $employee): ?string
    {
        $company = $employee['company'] ?? [];
        $companyData = is_array($company) ? $company : [];
        $candidateCodes = [
            $employee['_company_code'] ?? null,
            $employee['company_code'] ?? null,
            $employee['company_slug'] ?? null,
            $companyData['code'] ?? null,
            $companyData['slug'] ?? null,
        ];

        foreach ($candidateCodes as $candidateCode) {
            if (!is_scalar($candidateCode)) {
                continue;
            }

            $normalized = $this->normalizeCompanyCode((string) $candidateCode);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        foreach ($this->employeeCompanyNames($employee) as $companyName) {
            if ($this->companyNameMatchesCode($companyName, 'BLWTC')) {
                return 'blwtc';
            }

            if ($this->companyNameMatchesCode($companyName, 'FGOC')) {
                return 'fgoc';
            }
        }

        return null;
    }

    private function resolveEmployeeCompanyCode(string $employeeId): ?string
    {
        $employees = $this->searchEmployeesAcrossCompanies($employeeId);

        foreach ($employees as $employee) {
            if (strcasecmp(trim((string) ($employee['employee_id'] ?? '')), $employeeId) === 0) {
                return $this->employeeCompanyCode($employee);
            }
        }

        if (count($employees) === 1) {
            return $this->employeeCompanyCode($employees[0]);
        }

        return null;
    }

    private function searchEmployeesAcrossCompanies(string $query): array
    {
        $employeesById = [];
        $lastException = null;

        try {
            $result = $this->api->searchEmployees($query);
            $this->mergeEmployeeSearchResults($employeesById, $result, null);
        } catch (FormsApiException $exception) {
            $lastException = $exception;
        }

        if ($employeesById !== [] || $lastException === null || $lastException->status === 429) {
            return array_values($employeesById);
        }

        foreach ($this->publicCompanyCodes() as $companyCode) {
            try {
                $result = $this->api->searchEmployees($query, $companyCode);
                $this->mergeEmployeeSearchResults($employeesById, $result, $companyCode);
            } catch (FormsApiException $exception) {
                $lastException = $exception;
            }
        }

        if ($employeesById === []) {
            throw $lastException;
        }

        return array_values($employeesById);
    }

    private function mergeEmployeeSearchResults(array &$employeesById, array $result, ?string $companyCode): void
    {
        foreach ((array) ($result['data'] ?? []) as $employee) {
            if (!is_array($employee)) {
                continue;
            }

            if ($companyCode !== null) {
                $employee['_company_code'] ??= $companyCode;
            }

            $employeeId = trim((string) ($employee['employee_id'] ?? ''));
            $employeeCompany = $this->employeeCompanyCode($employee) ?? $companyCode ?? 'all';
            $key = $employeeId !== ''
                ? strtolower($employeeCompany.'|'.$employeeId)
                : strtolower($employeeCompany.'|'.(string) ($employee['name'] ?? spl_object_id((object) $employee)));
            $employeesById[$key] = $employee;
        }
    }

    private function publicCompanyCodes(): array
    {
        $configuredCodes = array_values(array_unique(array_filter(array_map(
            fn ($code): ?string => $this->normalizeCompanyCode((string) $code),
            (array) ($this->config['public_company_codes'] ?? []),
        ))));

        try {
            $companies = $this->api->companies();
            $apiCodes = array_map(
                fn ($company): ?string => is_array($company)
                    ? $this->normalizeCompanyCode((string) ($company['code'] ?? ''))
                    : null,
                (array) ($companies['data'] ?? $companies['companies'] ?? []),
            );
        } catch (FormsApiException) {
            $apiCodes = [];
        }

        $codes = array_values(array_unique(array_filter([...$apiCodes, ...$configuredCodes])));

        return $codes !== [] ? $codes : ['blwtc', 'fgoc'];
    }

    private function companyCodeFromSession(array $session): ?string
    {
        foreach ([$session['company_code'] ?? null, $session['company_slug'] ?? null] as $candidateCode) {
            if (!is_scalar($candidateCode)) {
                continue;
            }

            $normalized = $this->normalizeCompanyCode((string) $candidateCode);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return null;
    }

    private function employeeCompanyNames(array $employee): array
    {
        $company = $employee['company'] ?? null;
        $companyData = is_array($company) ? $company : [];
        $names = [
            is_scalar($company) ? $company : null,
            $employee['company_name'] ?? null,
            $employee['company_full_name'] ?? null,
            $companyData['name'] ?? null,
            $companyData['full_name'] ?? null,
        ];

        return array_values(array_filter(array_map(
            static fn ($name): string => trim((string) $name),
            $names,
        ), static fn (string $name): bool => $name !== ''));
    }

    private function companyNameMatchesCode(string $companyName, string $companyCode): bool
    {
        $companyCode = $this->normalizeCompanyCode($companyCode) ?? '';
        if ($companyCode === '') {
            return false;
        }

        $words = preg_split('/[^a-z0-9]+/i', strtolower($companyName), -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($words) || $words === []) {
            return false;
        }

        $normalizedName = implode('', $words);
        $initials = implode('', array_map(
            static fn (string $word): string => $word[0] ?? '',
            $words,
        ));

        return $normalizedName === $companyCode || $initials === $companyCode;
    }

    private function normalizeCompanyCode(string $company): ?string
    {
        $company = strtolower(trim($company));
        if ($company === '' || preg_match('/^[a-z0-9][a-z0-9-]{0,49}$/', $company) !== 1) {
            return null;
        }

        return $company;
    }

    private function companySettingsFor(string $company): ?array
    {
        $company = $this->normalizeCompanyCode($company) ?? '';
        if ($company === '') {
            return null;
        }

        if (array_key_exists($company, $this->companySettings)) {
            return $this->companySettings[$company];
        }

        try {
            $settings = $this->api->companySettings($company);
        } catch (FormsApiException) {
            $settings = null;
        }

        $this->companySettings[$company] = is_array($settings) ? $settings : null;

        return $this->companySettings[$company];
    }

    private function viewData(): array
    {
        return [
            '_config' => [
                'base_path' => $this->basePath(),
            ],
        ];
    }

    private function basePath(): string
    {
        return rtrim((string) ($this->config['base_path'] ?? ''), '/');
    }

    private function notFound(): void
    {
        $this->view->render('errors/404', [
            'pageTitle' => 'Form not found',
        ], 404);
    }

    private function redirectToPortal(string $path): never
    {
        $basePath = $this->basePath();
        header('Location: '.$basePath.'/'.ltrim($path, '/'), true, 303);
        exit;
    }

    private function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
