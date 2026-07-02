<?php
/**
 * fees_action.php — AJAX endpoint for creating fee structures and recording payments.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create_structure':
        Csrf::verifyRequest();
        handleCreateStructure($db);
        break;
    case 'record_payment':
        Csrf::verifyRequest();
        handleRecordPayment($db);
        break;
    default:
        Response::error('Unknown action.', 400);
}

function handleCreateStructure(PDO $db): void
{
    $data = [
        'title'         => Validator::sanitizeString($_POST['title'] ?? ''),
        'amount'        => $_POST['amount'] ?? '',
        'due_date'      => Validator::sanitizeString($_POST['due_date'] ?? ''),
        'class_id'      => (int) ($_POST['class_id'] ?? 0) ?: null,
        'academic_year' => Validator::sanitizeString($_POST['academic_year'] ?? ''),
    ];

    $validator = Validator::make($data)
        ->required('title', 'Title')->max('title', 100, 'Title')
        ->required('amount', 'Amount')->numeric('amount', 'Amount')
        ->required('academic_year', 'Academic year');

    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }
    if ((float) $data['amount'] <= 0) {
        Response::error('Amount must be greater than zero.', 422, ['amount' => 'Must be greater than zero.']);
    }

    try {
        $db->prepare(
            'INSERT INTO fee_structures (class_id, title, amount, due_date, academic_year) VALUES (:class_id, :title, :amount, :due, :year)'
        )->execute([
            ':class_id' => $data['class_id'], ':title' => $data['title'], ':amount' => $data['amount'],
            ':due' => $data['due_date'] ?: null, ':year' => $data['academic_year'],
        ]);
    } catch (PDOException $e) {
        error_log('[fees_action create_structure] ' . $e->getMessage());
        Response::error('Could not create fee structure.', 500);
    }

    ActivityLog::record(Auth::id(), 'create', 'fees', "Created fee structure: {$data['title']}");
    Response::success('Fee structure created successfully.');
}

function handleRecordPayment(PDO $db): void
{
    $data = [
        'student_id'        => (int) ($_POST['student_id'] ?? 0),
        'fee_structure_id'  => (int) ($_POST['fee_structure_id'] ?? 0),
        'amount_paid'       => $_POST['amount_paid'] ?? '',
        'payment_date'      => Validator::sanitizeString($_POST['payment_date'] ?? ''),
        'payment_method'    => Validator::sanitizeString($_POST['payment_method'] ?? 'cash'),
        'status'            => Validator::sanitizeString($_POST['status'] ?? 'paid'),
        'transaction_ref'   => Validator::sanitizeString($_POST['transaction_ref'] ?? ''),
    ];

    $validator = Validator::make($data)
        ->required('student_id', 'Student')
        ->required('fee_structure_id', 'Fee structure')
        ->required('amount_paid', 'Amount paid')->numeric('amount_paid', 'Amount paid')
        ->in('payment_method', ['cash', 'card', 'bank_transfer', 'online', 'cheque'], 'Payment method')
        ->in('status', ['pending', 'paid', 'partial', 'overdue'], 'Status');

    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }
    if ((float) $data['amount_paid'] <= 0) {
        Response::error('Amount paid must be greater than zero.', 422, ['amount_paid' => 'Must be greater than zero.']);
    }

    // Verify the student and fee structure both exist (FK constraints will also catch this,
    // but a friendly validation message is better UX than a raw DB error).
    $studentCheck = $db->prepare('SELECT id FROM students WHERE id = :id');
    $studentCheck->execute([':id' => $data['student_id']]);
    if (!$studentCheck->fetch()) {
        Response::error('Selected student not found.', 422, ['student_id' => 'Invalid student.']);
    }
    $feeCheck = $db->prepare('SELECT id FROM fee_structures WHERE id = :id');
    $feeCheck->execute([':id' => $data['fee_structure_id']]);
    if (!$feeCheck->fetch()) {
        Response::error('Selected fee structure not found.', 422, ['fee_structure_id' => 'Invalid fee structure.']);
    }

    try {
        $db->prepare(
            'INSERT INTO fee_payments (student_id, fee_structure_id, amount_paid, payment_date, payment_method, status, transaction_ref, recorded_by)
             VALUES (:student_id, :fee_id, :amount, :date, :method, :status, :ref, :recorded_by)'
        )->execute([
            ':student_id' => $data['student_id'], ':fee_id' => $data['fee_structure_id'], ':amount' => $data['amount_paid'],
            ':date' => $data['payment_date'] ?: date('Y-m-d'), ':method' => $data['payment_method'],
            ':status' => $data['status'], ':ref' => $data['transaction_ref'] ?: null, ':recorded_by' => Auth::id(),
        ]);
    } catch (PDOException $e) {
        error_log('[fees_action record_payment] ' . $e->getMessage());
        Response::error('Could not record payment.', 500);
    }

    ActivityLog::record(Auth::id(), 'create', 'fees', "Recorded payment of {$data['amount_paid']} for student {$data['student_id']}");
    Response::success('Payment recorded successfully.');
}
