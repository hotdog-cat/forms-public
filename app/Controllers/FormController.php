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
        $forms = [];
        $loadError = null;

        try {
            $forms = $this->api->forms();
        } catch (FormsApiException $exception) {
            $loadError = $exception->getMessage();
        }

        $this->view->render('forms/index', compact('forms', 'loadError') + [
            'pageTitle' => 'Form Library',
        ]);
    }

    public function show(string $code): void
    {
        $form = $this->findForm($code);
        if ($form === null) {
            $this->view->render('errors/404', ['pageTitle' => 'Form not found'], 404);

            return;
        }

        $this->renderAccess($form);
    }

    public function enter(string $code): void
    {
        $form = $this->findForm($code);
        if ($form === null) {
            $this->view->render('errors/404', ['pageTitle' => 'Form not found'], 404);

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
                $ticket = $this->api->ticket($employeeId, $code);
                $this->redirectToHris((string) $ticket['form_url']);
            } catch (FormsApiException $exception) {
                $error = $exception->getMessage();
                $fieldError = $exception->errors['employee_id'][0] ?? null;
            }
        }

        $this->renderAccess($form, $employeeId, $error, $fieldError);
    }

    public function history(): void
    {
        $this->renderHistory();
    }

    public function openHistory(): void
    {
        $employeeId = trim((string) ($_POST['employee_id'] ?? ''));
        $error = null;
        $fieldError = null;

        if (!Session::validateToken($_POST['_token'] ?? null)) {
            $error = 'Your portal session expired. Please refresh the page and try again.';
        } elseif ($employeeId === '') {
            $fieldError = 'Employee ID is required.';
        } else {
            try {
                $ticket = $this->api->ticket($employeeId, 'history');
                $this->redirectToHris((string) $ticket['form_url']);
            } catch (FormsApiException $exception) {
                $error = $exception->getMessage();
                $fieldError = $exception->errors['employee_id'][0] ?? null;
            }
        }

        $this->renderHistory($employeeId, $error, $fieldError);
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

    public function redirectLegacyHistory(): never
    {
        $this->redirectToPortal('/history');
    }

    private function findForm(string $code): ?array
    {
        try {
            foreach ($this->api->forms() as $form) {
                if (($form['code'] ?? null) === $code) {
                    return $form;
                }
            }
        } catch (FormsApiException) {
            return null;
        }

        return null;
    }

    private function renderAccess(
        array $form,
        string $employeeId = '',
        ?string $error = null,
        ?string $fieldError = null,
    ): void {
        $this->view->render('forms/access', compact(
            'form',
            'employeeId',
            'error',
            'fieldError',
        ) + ['pageTitle' => (string) $form['title']]);
    }

    private function renderHistory(
        string $employeeId = '',
        ?string $error = null,
        ?string $fieldError = null,
    ): void {
        $this->view->render('forms/history', compact(
            'employeeId',
            'error',
            'fieldError',
        ) + ['pageTitle' => 'My Submission History']);
    }

    private function redirectToHris(string $url): never
    {
        $publicUrl = (string) ($this->config['hris_public_url'] ?? '');
        $internalUrl = (string) ($this->config['hris_url'] ?? '');

        if ($publicUrl !== '' && $internalUrl !== '' && str_starts_with($url, $internalUrl)) {
            $url = $publicUrl.substr($url, strlen($internalUrl));
        }

        header('Location: '.$url, true, 303);
        exit;
    }

    private function redirectToPortal(string $path): never
    {
        $basePath = rtrim((string) ($this->config['base_path'] ?? ''), '/');
        header('Location: '.$basePath.'/'.ltrim($path, '/'), true, 302);
        exit;
    }
}
