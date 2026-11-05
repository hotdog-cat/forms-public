<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class PayliteReport
{
    public const LEAVE_TYPES = [
        'Emergency Leave' => 0, 'Leave' => 2, 'Maternity Leave' => 4,
        'Paternity Leave' => 6, 'Service Incentive Leave' => 8,
        'Sick Leave' => 10, 'Solo Parent Leave' => 12, 'SSS Leave' => 14,
        'Vacation Leave' => 16,
    ];

    public static function columns(string $type): array
    {
        $fields = match ($type) {
            'Leave Form' => ['leave_code' => 'Leave Type', 'detail_date_from' => 'From Date', 'detail_date_to' => 'End Date', 'detail_number_of_days' => 'No. of Days of Leave', 'date_filed' => 'Date Filed'],
            'Overtime Form' => ['detail_date_rendered' => 'Date Rendered', 'detail_time_from' => 'From Time', 'detail_time_to' => 'From To', 'detail_total_hours' => 'Total Hours'],
            'Undertime Form' => ['detail_out_time' => 'Out Time', 'detail_inclusive_date' => 'Inclusive Date'],
            'Tardiness Form' => ['detail_in_time' => 'Out Time', 'detail_inclusive_date' => 'Inclusive Date'],
            default => array_column(array_values(array_filter(FormsReportColumns::forType($type), fn ($column) => str_starts_with($column['key'], 'detail_'))), 'label', 'key') + ['date_filed' => 'Date Filed'],
        };
        $columns = [];
        foreach (['employee_number' => 'Employee No.'] + $fields as $key => $label) {
            $columns[] = compact('key', 'label');
        }
        return $columns;
    }

    public static function row(array $row, array $payload): array
    {
        if (trim((string) ($row['employee_number'] ?? '')) === '') {
            throw ValidationException::withMessages(['export' => 'Paylite export: employee number is missing for form '.($row['form_number'] ?? '').'.']);
        }
        $row['date_filed'] = substr((string) ($payload['date_filed'] ?? $payload['date_filled'] ?? $row['submitted_at'] ?? ''), 0, 10);
        if ($row['form_type'] === 'Leave Form') {
            $types = $payload['leave_types'] ?? [];
            $types = array_values(array_unique(array_map('trim', is_array($types) ? $types : [$types])));
            if (count($types) !== 1 || !array_key_exists($types[0], self::LEAVE_TYPES)) {
                throw ValidationException::withMessages(['export' => 'Paylite export: form '.($row['form_number'] ?? '').' must have one mapped leave type. Current value: '.implode(', ', $types).'.']);
            }
            $payStatus = $payload['pay_status'] ?? $payload['human_resources']['pay_status'] ?? '';
            $payStatus = strtolower(str_replace(' ', '_', trim((string) $payStatus)));
            // Only an explicit paid status uses the even code; unset statuses are unpaid.
            $row['leave_code'] = self::LEAVE_TYPES[$types[0]] + ($payStatus === 'with_pay' ? 0 : 1);
        }
        return $row;
    }
}
