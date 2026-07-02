<?php
/**
 * reports_export.php — Streams a CSV download for the requested report type.
 * Uses php://output with fputcsv for correct CSV escaping (handles commas,
 * quotes, and newlines in data safely - never hand-roll CSV with string concat).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();
$type = $_GET['type'] ?? '';

$allowedTypes = ['students', 'attendance', 'fees'];
if (!in_array($type, $allowedTypes, true)) {
    http_response_code(400);
    die('Invalid report type.');
}

ActivityLog::record(Auth::id(), 'export', 'reports', "Exported {$type} report as CSV");

$filename = $type . '_report_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');

// UTF-8 BOM so Excel correctly detects encoding for special characters (₹, etc.)
fwrite($out, "\xEF\xBB\xBF");

switch ($type) {
    case 'students':
        fputcsv($out, ['Admission No', 'Full Name', 'Email', 'Phone', 'Class', 'Section', 'Guardian Name', 'Guardian Phone', 'Status']);
        $stmt = $db->query(
            "SELECT s.admission_no, u.full_name, u.email, u.phone, c.name AS class_name, c.section,
                    s.guardian_name, s.guardian_phone, u.status
             FROM students s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN classes c ON c.id = s.class_id
             ORDER BY s.admission_no"
        );
        foreach ($stmt as $row) {
            fputcsv($out, [
                $row['admission_no'], $row['full_name'], $row['email'], $row['phone'],
                $row['class_name'], $row['section'], $row['guardian_name'], $row['guardian_phone'], $row['status'],
            ]);
        }
        break;

    case 'attendance':
        fputcsv($out, ['Date', 'Student', 'Admission No', 'Class', 'Status', 'Remarks']);
        $stmt = $db->query(
            "SELECT a.attendance_date, u.full_name, s.admission_no, c.name AS class_name, c.section, a.status, a.remarks
             FROM attendance a
             JOIN students s ON s.id = a.student_id
             JOIN users u ON u.id = s.user_id
             LEFT JOIN classes c ON c.id = a.class_id
             WHERE a.attendance_date >= CURDATE() - INTERVAL 30 DAY
             ORDER BY a.attendance_date DESC"
        );
        foreach ($stmt as $row) {
            fputcsv($out, [
                $row['attendance_date'], $row['full_name'], $row['admission_no'],
                $row['class_name'] . ($row['section'] ? ' - ' . $row['section'] : ''), $row['status'], $row['remarks'],
            ]);
        }
        break;

    case 'fees':
        fputcsv($out, ['Student', 'Admission No', 'Fee Title', 'Fee Amount', 'Amount Paid', 'Payment Date', 'Method', 'Status']);
        $stmt = $db->query(
            "SELECT u.full_name, s.admission_no, fs.title, fs.amount, fp.amount_paid, fp.payment_date, fp.payment_method, fp.status
             FROM fee_payments fp
             JOIN students s ON s.id = fp.student_id
             JOIN users u ON u.id = s.user_id
             JOIN fee_structures fs ON fs.id = fp.fee_structure_id
             ORDER BY fp.payment_date DESC"
        );
        foreach ($stmt as $row) {
            fputcsv($out, [
                $row['full_name'], $row['admission_no'], $row['title'], $row['amount'],
                $row['amount_paid'], $row['payment_date'], $row['payment_method'], $row['status'],
            ]);
        }
        break;
}

fclose($out);
exit;
