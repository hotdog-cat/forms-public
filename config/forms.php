<?php

declare(strict_types=1);

$field = static fn (
    string $name,
    string $label,
    string $type = 'text',
    bool $required = false,
    array $attributes = [],
): array => [
    'name' => $name,
    'label' => $label,
    'type' => $type,
    'required' => $required,
    ...$attributes,
];

$select = static function (
    string $name,
    string $label,
    array $options,
    bool $required = false,
    bool $arrayValue = false,
    bool $checkboxes = false,
) use ($field): array {
    return $field($name, $label, $checkboxes ? 'checkbox-group' : 'select', $required, [
        'options' => array_values(array_map(
            static fn ($value, $key): array => [
                'value' => is_int($key) ? (string) $value : (string) $key,
                'label' => (string) $value,
            ],
            $options,
            array_keys($options),
        )),
        'multiple' => $arrayValue,
    ]);
};

$repeater = static fn (string $name, string $label, array $fields): array => [
    'name' => $name,
    'label' => $label,
    'type' => 'repeater',
    'required' => true,
    'fields' => $fields,
    'min_rows' => 1,
    'max_rows' => 100,
];

$form = static fn (
    string $code,
    string $title,
    string $description,
    array $fields,
    bool $restricted = false,
): array => compact('code', 'title', 'description', 'fields', 'restricted');

return [
    'leave' => $form(
        'leave',
        'Leave Form',
        'Request service incentive leave, leave without pay, emergency leave, and other leave types.',
        [
            $select('leave_types', 'Leave Type', [
                'Service Incentive Leave',
                'Leave w/o Pay',
                'Emergency Leave',
                'Maternity/Paternity Leave',
                'Solo Parent Leave',
                'SSS Leave',
                'Sick Leave w/o pay',
                'Vacation leave w/o pay',
            ], true, true),
            $field('date_from', 'Start Date', 'date', true),
            $field('date_to', 'End Date', 'date', true),
            $field('reason', 'Reason for Leave', 'textarea', true),
        ],
    ),
    'overtime' => $form(
        'overtime',
        'Overtime Form',
        'Submit overtime requests for review and approval.',
        [
            $field('date_rendered', 'Date to Render Overtime', 'date', true),
            $field('time_from', 'Time From', 'time', true),
            $field('time_to', 'Time To', 'time', true),
            $field('total_hours', 'Total Hours', 'number', true, ['step' => '0.01', 'min' => '0.01', 'max' => '24']),
            $field('reason', 'Reason', 'textarea', true),
        ],
    ),
    'undertime' => $form(
        'undertime',
        'Undertime Form',
        'File undertime requests with date, time, and reason.',
        [
            $field('inclusive_date', 'Inclusive Date', 'date', true),
            $field('out_time', 'Time Out', 'time', true),
            $field('reason', 'Reason', 'textarea', true),
        ],
    ),
    'tardiness' => $form(
        'tardiness',
        'Tardiness Form',
        'Record and submit tardiness explanations.',
        [
            $field('inclusive_date', 'Inclusive Date', 'date', true),
            $field('in_time', 'Time In', 'time', true),
            $field('reason', 'Reason', 'textarea', true),
        ],
    ),
    'official-business' => $form(
        'official-business',
        'Official Business Form',
        'Request official business travel or off-site work for review and approval.',
        [
            $field('request_date', 'Request Date', 'date', true),
            $field('time_from', 'Time From', 'time', true),
            $field('time_to', 'Time To', 'time', true),
            $field('place', 'Place / Destination', 'text', true),
            $field('reason', 'Purpose / Reason', 'textarea', true),
        ],
    ),
    'civilian-pass' => $form(
        'civilian-pass',
        'Civilian Pass',
        'Request a civilian pass for a specified date range.',
        [
            $field('date_from', 'Valid From', 'date', true),
            $field('date_to', 'Valid To', 'date', true),
            $field('reason', 'Reason', 'textarea', true),
        ],
    ),
    'gate-pass' => $form(
        'gate-pass',
        'Gate Pass',
        'Request a gate pass for review and approval.',
        [
            $field('request_date', 'Request Date', 'date', true),
            $field('time_in', 'Time In', 'time', true),
            $field('time_out', 'Time Out', 'time', true),
            $field('reason', 'Reason', 'textarea', true),
        ],
    ),
    'access-pass' => $form(
        'access-pass',
        'Access Pass (IT Room)',
        'Request access to the SAP System or CCTV in the IT Room.',
        [
            $select('access_types', 'Request to Access', [
                'sap_system' => 'SAP System',
                'cctv' => 'CCTV',
            ], true, true, true),
            $field('request_date', 'Request Date', 'date', true),
            $field('request_time', 'Request Time', 'time', true),
            $field('reason', 'Reason', 'textarea', true),
        ],
    ),
    'temporary-entry-pass' => $form(
        'temporary-entry-pass',
        'Temporary Entry Pass',
        'Request temporary site entry for a named visitor over a specified date range.',
        [
            $field('name', 'Visitor Name', 'text', true),
            $field('date_from', 'Valid From', 'date', true),
            $field('date_to', 'Valid To', 'date', true),
            $field('reason', 'Reason for Entry', 'textarea', true),
        ],
    ),
    'vehicle-use' => $form(
        'vehicle-use',
        'Vehicle Use',
        'Request use of a company vehicle and record key release and return details.',
        [
            $field('request_date', 'Date of Use', 'date', true),
            $field('time_from', 'Time From', 'time', true),
            $field('time_to', 'Time To', 'time', true),
            $field('vehicle', 'Vehicle Requested', 'text', true),
            $field('driver', 'Driver', 'text', true),
            $field('purpose', 'Purpose', 'textarea', true),
            $field('key_released_at', 'Key Released At', 'datetime-local'),
            $field('key_returned_at', 'Key Returned At', 'datetime-local'),
        ],
    ),
    'work-permit' => $form(
        'work-permit',
        'Work Permit',
        'Request authorization for contractor work, including schedule, location, and personnel.',
        [
            $field('validity_from', 'Valid From', 'datetime-local', true),
            $field('validity_to', 'Valid To', 'datetime-local', true),
            $field('scope_of_work', 'Scope of Work', 'textarea', true),
            $field('locations', 'Location/s', 'textarea', true),
            $field('contractor_name', 'Contractor Name', 'text', true),
            $select('guard_posting_required', 'Guard Posting Required?', ['1' => 'Yes', '0' => 'No'], true),
            $repeater('personnel', 'Covered Personnel', [
                $field('name', 'Name', 'text', true),
                $field('position', 'Position / Role'),
            ]),
            $field('it_approval_applicable', 'IT Approval Applicable', 'checkbox'),
        ],
    ),
    'manpower-request' => $form(
        'manpower-request',
        'Manpower Request Form',
        'Request new, replacement, additional, or transferred manpower for review and approval.',
        [
            $field('position_title', 'Position Requested', 'text', true),
            $field('candidate_count', 'Number of Candidates', 'number', true, ['min' => '1', 'max' => '999']),
            $field('work_location', 'Work Location', 'text', true),
            $field('date_requested', 'Date Requested', 'date', true),
            $field('expected_joining_date', 'Expected Joining Date', 'date', true),
            $select('tenureship', 'Tenureship', ['Permanent', 'Project-Based', 'Contractual', 'Temporary', 'OJT'], true),
            $select('request_reason', 'Reason for Request', ['New Position', 'Replacement', 'Additional', 'Transfer', 'Others'], true),
            $field('replacement_name', 'Employee Being Replaced'),
            $field('replacement_position', 'Replacement Position'),
            $field('replacement_reason', 'Replacement Reason', 'textarea'),
            $field('other_request_reason', 'Other Request Reason', 'textarea'),
            $field('job_summary', 'Job Summary', 'textarea', true),
            $field('education', 'Education', 'textarea', true),
            $field('work_experience', 'Work Experience', 'textarea', true),
            $field('knowledge_skills', 'Knowledge and Skills', 'textarea', true),
            $field('licenses_certifications', 'Licenses / Certifications', 'textarea'),
            $field('other_qualifications', 'Other Qualifications', 'textarea'),
        ],
        true,
    ),
    'cash-loan' => $form(
        'cash-loan',
        'Cash Loan',
        'Apply for a cash loan through Head, Accounting, HR, and Management approval.',
        [
            $field('loan_amount', 'Loan Amount', 'number', true, ['min' => '0.01', 'step' => '0.01']),
            $field('purpose', 'Purpose', 'textarea', true),
            $field('employee_remarks', 'Employee Remarks', 'textarea'),
        ],
    ),
    'cash-advance' => $form(
        'cash-advance',
        'Cash Advance',
        'Request a cash advance through Head, Accounting, HR, and Management approval.',
        [
            $field('amount', 'Amount', 'number', true, ['min' => '0.01', 'step' => '0.01']),
            $field('purpose', 'Purpose', 'textarea', true),
            $field('payment_per_payroll_period', 'Payment per Payroll Period', 'number', true, ['min' => '0.01', 'step' => '0.01']),
        ],
    ),
    'medical-assistance' => $form(
        'medical-assistance',
        'Medical Assistance',
        'Request medical assistance through Head, Accounting, HR, and Management approval.',
        [
            $field('amount', 'Amount', 'number', true, ['min' => '0.01', 'step' => '0.01']),
            $field('purpose', 'Purpose', 'textarea', true),
            $field('payment_per_payroll_period', 'Payment per Payroll Period', 'number', true, ['min' => '0.01', 'step' => '0.01']),
        ],
    ),
    'coe-requisition' => $form(
        'coe-requisition',
        'COE Requisition',
        'Request a Certificate of Employment and track its approval and release.',
        [
            $field('reason', 'Purpose / Reason', 'textarea', true),
            $field('additional_request_details', 'Additional Request Details', 'textarea'),
        ],
    ),
    'supply-requisition' => $form(
        'supply-requisition',
        'Supply Requisition',
        'Request one or more supply items for HR verification and Management approval.',
        [
            $field('request_date', 'Request Date', 'date', true),
            $field('purpose', 'Purpose', 'textarea', true),
            $repeater('items', 'Requested Supplies', [
                $field('quantity', 'Quantity', 'number', true, ['min' => '0.01', 'step' => 'any']),
                $field('unit', 'Unit', 'text', true),
                $field('description', 'Description', 'text', true),
            ]),
        ],
    ),
    'manhours-adjustment' => $form(
        'manhours-adjustment',
        'Manhours Adjustment',
        'Report missing time entries for one or more employees for Head certification and HR receipt.',
        [
            $repeater('entries', 'Missing Time Entries', [
                $field('employee_name', 'Employee Name', 'text', true),
                $field('dates', 'Date/s', 'text', true),
                $field('reason_for_non_entry', 'Reason for Non-Entry', 'textarea', true),
            ]),
        ],
    ),
    'materials-pull-out' => $form(
        'materials-pull-out',
        'Materials Pull-Out Form',
        'List materials for pull-out with vehicle, driver, control, notation, and release details.',
        [
            $field('plate_number', 'Plate Number', 'text', true),
            $field('driver_name', 'Driver Name', 'text', true),
            $field('control_number', 'Control Number', 'text', true),
            $repeater('items', 'Materials', [
                $field('item_number', 'Item Number', 'text', true),
                $field('description', 'Description', 'text', true),
                $field('quantity', 'Quantity', 'number', true, ['min' => '0.01', 'step' => 'any']),
                $field('unit', 'Unit', 'text', true),
                $field('remarks', 'Remarks'),
            ]),
        ],
    ),
];
