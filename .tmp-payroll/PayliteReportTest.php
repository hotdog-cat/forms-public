<?php

namespace Tests\Feature;

use App\Services\FormsReportExporter;
use App\Services\PayliteReport;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PayliteReportTest extends TestCase
{
    public function test_leave_codes_and_import_headers_in_every_format(): void
    {
        $rows = [];
        foreach (PayliteReport::LEAVE_TYPES as $name => $code) {
            $row = PayliteReport::row([
                'employee_number' => '000123', 'form_type' => 'Leave Form',
                'detail_date_from' => '2026-09-15', 'detail_date_to' => '2026-09-16',
                'detail_number_of_days' => 2,
            ], ['leave_types' => [$name], 'pay_status' => 'with_pay', 'date_filled' => '2026-09-14']);
            $this->assertSame($code, $row['leave_code']);
            $rows[] = $row;
        }
        $columns = PayliteReport::columns('Leave Form');
        $this->assertSame(['Employee No.', 'Leave Type', 'From Date', 'End Date', 'No. of Days of Leave', 'Date Filed'], array_column($columns, 'label'));
        foreach (FormsReportExporter::FORMATS as $format) {
            $response = app(FormsReportExporter::class)->download($rows, ['Status' => 'Approved'], $format, $columns, true);
            ob_start();
            $response->sendContent();
            $content = ob_get_clean();
            if (in_array($format, ['xls', 'xlsx'], true)) {
                $path = tempnam(sys_get_temp_dir(), 'paylite-');
                try {
                    file_put_contents($path, $content);
                    $book = IOFactory::load($path);
                    $sheet = $book->getActiveSheet();
                    $this->assertSame('Employee No.', $sheet->getCell('A1')->getValue());
                    $this->assertSame('000123', $sheet->getCell('A2')->getValue());
                    $this->assertSame('0', $sheet->getCell('B2')->getValue());
                    $this->assertSame('2026-09-14', $sheet->getCell('F2')->getValue());
                    $book->disconnectWorksheets();
                } finally {
                    unlink($path);
                }
            } elseif ($format === 'txt') {
                $lines = explode("\r\n", trim($content));
                $this->assertCount(10, $lines);
                $this->assertSame(array_column($columns, 'label'), preg_split('/ {4,}/', $lines[0]));
                $this->assertSame(['000123', '0', '2026-09-15', '2026-09-16', '2', '2026-09-14'], preg_split('/ {4,}/', $lines[1]));
                foreach ($lines as $line) {
                    $this->assertCount(6, preg_split('/ {4,}/', $line));
                }
            } elseif ($format === 'csv') {
                $lines = explode("\n", trim($content));
                $this->assertCount(10, $lines);
                $this->assertSame(array_column($columns, 'label'), str_getcsv($lines[0], $format === 'csv' ? ',' : "\t", '"', ''));
                $this->assertSame('0', str_getcsv($lines[1], $format === 'csv' ? ',' : "\t", '"', '')[1]);
            } elseif ($format === 'pdf') {
                $this->assertStringStartsWith('%PDF-', $content);
            } else {
                $this->assertStringContainsString('Employee No.', $content);
            }
        }
    }

    public function test_leave_pay_status_mapping_and_unset_defaults(): void
    {
        $types = ['Emergency Leave', 'Leave', 'Maternity Leave', 'Paternity Leave',
            'Service Incentive Leave', 'Sick Leave', 'Solo Parent Leave', 'SSS Leave', 'Vacation Leave'];
        foreach ($types as $index => $name) {
            foreach ([
                [['pay_status' => 'with_pay'], 0],
                [['pay_status' => 'without_pay'], 1],
                [['pay_status' => ''], 1],
                [['pay_status' => null], 1],
                [[], 1],
                [['pay_status' => false], 1],
                [['human_resources' => ['pay_status' => 'With Pay']], 0],
                [['human_resources' => ['pay_status' => 'Without Pay']], 1],
                [['pay_status' => 'without_pay', 'human_resources' => ['pay_status' => 'with_pay']], 1],
                [['pay_status' => '', 'human_resources' => ['pay_status' => 'with_pay']], 1],
            ] as [$payload, $offset]) {
                $row = PayliteReport::row(
                    ['employee_number' => '000123', 'form_type' => 'Leave Form'],
                    ['leave_types' => [$name]] + $payload,
                );
                $this->assertSame($index * 2 + $offset, $row['leave_code'], $name.' '.json_encode($payload));
            }
        }
    }

    public function test_txt_aligns_short_and_long_employee_numbers(): void
    {
        $rows = array_map(fn ($number) => [
            'employee_number' => $number, 'leave_code' => 1,
            'detail_date_from' => '2026-08-26', 'detail_date_to' => '2026-08-27',
            'detail_number_of_days' => 2, 'date_filed' => '2026-08-25',
        ], ['20240513-203', '100499', '000014']);
        $response = app(FormsReportExporter::class)->download($rows, [], 'txt', PayliteReport::columns('Leave Form'), true);
        ob_start();
        $response->sendContent();
        $content = ob_get_clean();
        $lines = explode("\r\n", rtrim($content, "\r\n"));
        $this->assertCount(4, $lines);
        $this->assertStringNotContainsString("\t", $content);
        $header = array_shift($lines);
        $this->assertSame(16, strpos($header, 'Leave Type'));
        $this->assertSame(30, strpos($header, 'From Date'));
        foreach ($lines as $index => $line) {
            $this->assertSame($rows[$index]['employee_number'], trim(substr($line, 0, 16)));
            $this->assertSame('1', substr($line, 16, 1));
            $this->assertSame('2026-08-26', substr($line, 30, 10));
            $this->assertSame(strlen($lines[0]), strlen($line));
        }
    }

    public function test_ambiguous_leave_types_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        PayliteReport::row(['employee_number' => '0001', 'form_type' => 'Leave Form'], ['leave_types' => ['Maternity/Paternity Leave']]);
    }

    public function test_missing_employee_numbers_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        PayliteReport::row(['employee_number' => '', 'form_type' => 'Overtime Form'], []);
    }

    public function test_time_and_other_forms_have_their_own_columns(): void
    {
        $this->assertSame(['Employee No.', 'Date Rendered', 'From Time', 'From To', 'Total Hours'], array_column(PayliteReport::columns('Overtime Form'), 'label'));
        $this->assertSame(['employee_number', 'detail_out_time', 'detail_inclusive_date'], array_column(PayliteReport::columns('Undertime Form'), 'key'));
        $this->assertSame(['employee_number', 'detail_in_time', 'detail_inclusive_date'], array_column(PayliteReport::columns('Tardiness Form'), 'key'));
        $this->assertSame(['employee_number', 'detail_loan_amount', 'detail_purpose', 'detail_employee_remarks', 'date_filed'], array_column(PayliteReport::columns('Cash Loan'), 'key'));
    }
}
