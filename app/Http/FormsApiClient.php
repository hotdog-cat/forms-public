<?php

declare(strict_types=1);

namespace FormsPublic\Http;

use JsonException;

final class FormsApiClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
    ) {
    }

    public function createSession(string $employeeId, string $formCode): array
    {
        return $this->request('POST', '/api/v1/public-forms/sessions', [
            'employee_id' => $employeeId,
            'form_code' => $formCode,
        ]);
    }

    public function searchEmployees(string $query): array
    {
        return $this->request(
            'GET',
            '/api/v1/public-forms/employees?'.http_build_query(['q' => $query]),
        );
    }

    public function submit(string $sessionToken, array $payload): array
    {
        return $this->request('POST', '/api/v1/public-forms/submissions', [
            'session_token' => $sessionToken,
            'payload' => $payload,
        ]);
    }

    public function history(string $sessionToken): array
    {
        return $this->request('POST', '/api/v1/public-forms/history', [
            'session_token' => $sessionToken,
        ]);
    }

    private function request(string $method, string $path, ?array $payload = null): array
    {
        if ($this->apiKey === '') {
            throw new FormsApiException('The HRIS API key is not configured.');
        }

        if (!function_exists('curl_init')) {
            throw new FormsApiException('The PHP cURL extension is required.');
        }

        $handle = curl_init($this->baseUrl.'/'.ltrim($path, '/'));
        $headers = [
            'Accept: application/json',
            'X-Forms-Public-Key: '.$this->apiKey,
        ];

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CUSTOMREQUEST => $method,
        ]);

        if ($payload !== null) {
            try {
                $encoded = json_encode($payload, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw new FormsApiException('The portal could not prepare the HRIS request.');
            }

            $headers[] = 'Content-Type: application/json';
            curl_setopt($handle, CURLOPT_POSTFIELDS, $encoded);
        }

        curl_setopt($handle, CURLOPT_HTTPHEADER, $headers);
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);

        if ($body === false) {
            throw new FormsApiException(
                $curlError !== '' ? 'Could not contact HRIS: '.$curlError : 'Could not contact HRIS.'
            );
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new FormsApiException('HRIS returned an invalid response.', status: $status);
        }

        if ($status < 200 || $status >= 300) {
            throw new FormsApiException(
                (string) ($decoded['message'] ?? 'The HRIS request was not accepted.'),
                (array) ($decoded['errors'] ?? []),
                $status,
            );
        }

        return $decoded;
    }
}
