<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_role(['admin', 'super_admin', 'school_admin']);

$export = $_GET['export'] ?? '';
$type = $_GET['type'] ?? '';
$classId = $_GET['class_id'] ?? '';
$termId = $_GET['term_id'] ?? '';
$status = $_GET['status'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$headers = [
    'students' => ['Admission No', 'Name', 'Gender', 'DOB', 'Phone', 'Email', 'Class', 'Guardian Name', 'Guardian Phone', 'Status', 'Enrollment Date'],
    'teachers' => ['Name', 'Email', 'Phone', 'Address', 'Qualification', 'Joining Date'],
    'classes' => ['Name', 'Section', 'Academic Year', 'Teacher'],
    'subjects' => ['Name', 'Code', 'Class', 'Teacher'],
    'fees' => ['Student', 'Title', 'Amount', 'Paid Amount', 'Due Date', 'Payment Date', 'Payment Method', 'Status'],
    'attendance' => ['Student', 'Class', 'Date', 'Status', 'Remarks'],
    'assessments' => ['Student', 'Subject', 'Term', 'CA Score', 'Exam Score', 'Total', 'Grade', 'Remarks'],
];

$baseQueries = [
    'students' => 'SELECT s.admission_no, s.name, s.gender, s.dob, s.phone, s.email, c.name AS class_name, s.guardian_name, s.guardian_phone, s.status, s.enrollment_date FROM students s LEFT JOIN classes c ON c.id = s.class_id',
    'teachers' => 'SELECT name, email, phone, address, qualification, joining_date FROM teachers',
    'classes' => 'SELECT c.name, c.section, c.academic_year, t.name AS teacher_name FROM classes c LEFT JOIN teachers t ON t.id = c.class_teacher_id',
    'subjects' => 'SELECT s.name, s.code, c.name AS class_name, t.name AS teacher_name FROM subjects s LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN teachers t ON t.id = s.teacher_id',
    'fees' => 'SELECT st.name AS student_name, f.title, f.amount, f.paid_amount, f.due_date, f.payment_date, f.payment_method, f.status FROM fees f JOIN students st ON st.id = f.student_id',
    'attendance' => 'SELECT st.name AS student_name, c.name AS class_name, a.attendance_date, a.status, a.remarks FROM attendance a JOIN students st ON st.id = a.student_id LEFT JOIN classes c ON c.id = a.class_id',
    'assessments' => 'SELECT st.name AS student_name, s.name AS subject_name, at.name AS term_name, a.ca_score, a.exam_score, (a.ca_score + a.exam_score) AS total, a.grade, a.remarks FROM assessments a JOIN students st ON st.id = a.student_id JOIN subjects s ON s.id = a.subject_id JOIN assessment_terms at ON at.id = a.term_id',
];

if ($export === 'csv' && in_array($type, ['students', 'teachers', 'classes', 'subjects', 'fees', 'attendance', 'assessments'], true)) {
    $query = $baseQueries[$type];
    $hasWhere = false;
    $params = [];
    
    if (in_array($type, ['students', 'fees', 'attendance', 'assessments']) && $classId !== '') {
        $query .= ' WHERE ';
        if ($type === 'students') {
            $query .= 's.class_id = :class_id';
        } elseif ($type === 'fees') {
            $query .= 'st.class_id = :class_id';
        } elseif ($type === 'attendance') {
            $query .= 'a.class_id = :class_id';
        } else {
            $query .= 'st.class_id = :class_id';
        }
        $params['class_id'] = $classId;
        $hasWhere = true;
    }
    
    if ($type === 'students' && $status !== '') {
        $query .= ($hasWhere ? ' AND ' : ' WHERE ') . 's.status = :status';
        $params['status'] = $status;
        $hasWhere = true;
    }
    
    if ($type === 'fees' && $status !== '') {
        if (!$hasWhere) $query .= ' WHERE ';
        $query .= 'f.status = :status';
        $params['status'] = $status;
        $hasWhere = true;
    }
    
    if ($type === 'attendance' && $status !== '') {
        $query .= ($hasWhere ? ' AND ' : ' WHERE ') . 'a.status = :status';
        $params['status'] = $status;
        $hasWhere = true;
    }
    
    if ($type === 'attendance' && $dateFrom !== '') {
        $query .= ($hasWhere ? ' AND ' : ' WHERE ') . 'a.attendance_date >= :date_from';
        $params['date_from'] = $dateFrom;
        $hasWhere = true;
    }
    
    if ($type === 'attendance' && $dateTo !== '') {
        $query .= ($hasWhere ? ' AND ' : ' WHERE ') . 'a.attendance_date <= :date_to';
        $params['date_to'] = $dateTo;
        $hasWhere = true;
    }
    
    if ($type === 'assessments' && $termId !== '') {
        $query .= ($hasWhere ? ' AND ' : ' WHERE ') . 'a.term_id = :term_id';
        $params['term_id'] = $termId;
        $hasWhere = true;
    }
    
    switch ($type) {
        case 'attendance':
            $query .= ' ORDER BY a.attendance_date DESC LIMIT 5000';
            break;
        case 'assessments':
            $query .= ' ORDER BY at.created_at DESC LIMIT 5000';
            break;
        default:
            $query .= ' ORDER BY created_at DESC LIMIT 5000';
    }
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $type . '_filtered_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, $headers[$type]);
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    while ($row = $stmt->fetch()) {
        fputcsv($output, array_map(function($v) { return $v ?? '-'; }, array_values($row)));
    }
    fclose($output);
    exit;
}

header('Location: reports.php');