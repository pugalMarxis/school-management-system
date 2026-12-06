<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

$schoolName = get_setting($db, 'school_name', 'EduManage Academy');
$type       = $_GET['type'] ?? '';
$class_id   = (int)($_GET['class_id'] ?? 0);
$dataset    = [];
$metaInfo   = '';

try {
    if ($type === 'attendance') {
        $monthToken = $_GET['month'] ?? date('Y-m');
        $metaInfo   = 'Attendance Audit Report for ' . date('F Y', strtotime($monthToken . '-01'));

        $query = "SELECT s.admission_no, s.name,
                         COUNT(a.id) AS total_sessions,
                         COALESCE(SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END), 0) AS present_days,
                         COALESCE(SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END), 0) AS late_days,
                         COALESCE(SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END), 0) AS absent_days
                  FROM students s
                  LEFT JOIN attendance a ON s.id = a.student_id AND DATE_FORMAT(a.date, '%Y-%m') = :month_token
                  WHERE s.class_id = :class_id
                  GROUP BY s.id
                  ORDER BY s.name ASC";
        $stmt = $db->prepare($query);
        $stmt->execute([':month_token' => $monthToken, ':class_id' => $class_id]);
        $dataset = $stmt->fetchAll();
    } elseif ($type === 'grades') {
        $exam_id  = (int)($_GET['exam_id'] ?? 0);
        $metaInfo = 'Academic Examination Grade Sheet';

        $query = "SELECT s.admission_no, s.name AS student_name, sub.subject_name, sub.subject_code, r.marks_obtained, r.max_marks
                  FROM students s
                  JOIN results r ON s.id = r.student_id AND r.exam_id = :exam_id
                  JOIN subjects sub ON r.subject_id = sub.id
                  WHERE s.class_id = :class_id
                  ORDER BY s.name ASC, sub.subject_code ASC";
        $stmt = $db->prepare($query);
        $stmt->execute([':exam_id' => $exam_id, ':class_id' => $class_id]);
        $dataset = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log('Report generation error: ' . $e->getMessage());
    die('Unable to compile report.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo e($schoolName); ?> - Printable Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; color: #1e293b; background: #fff; }
        .document-header { border-bottom: 3px double #0f172a; padding-bottom: 1.25rem; margin-bottom: 2rem; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="py-4">
    <div class="container">
        <div class="no-print d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded border">
            <span class="small text-muted">Printable Report Ready</span>
            <button class="btn btn-dark btn-sm px-4" onclick="window.print()">Print / Save PDF</button>
        </div>

        <div class="document-header text-center">
            <h3 class="fw-bold text-uppercase m-0"><?php echo e($schoolName); ?></h3>
            <p class="small text-muted m-0 mt-1">Official Academic Report &bull; Generated <?php echo date('M d, Y'); ?></p>
            <h6 class="fw-bold mt-3 text-secondary text-uppercase"><?php echo e($metaInfo); ?></h6>
        </div>

        <?php if ($type === 'attendance'): ?>
            <table class="table table-bordered align-middle">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>Admission ID</th>
                        <th>Student Name</th>
                        <th class="text-center">Recorded Days</th>
                        <th class="text-center text-success">Present</th>
                        <th class="text-center text-warning">Late</th>
                        <th class="text-center text-danger">Absent</th>
                        <th class="text-end">Attendance %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dataset)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No attendance records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($dataset as $row):
                            $ratio = $row['total_sessions'] > 0 ? (($row['present_days'] + $row['late_days']) / $row['total_sessions']) * 100 : 100.0;
                        ?>
                            <tr>
                                <td class="font-monospace"><?php echo e($row['admission_no']); ?></td>
                                <td class="fw-semibold"><?php echo e($row['name']); ?></td>
                                <td class="text-center"><?php echo (int)$row['total_sessions']; ?></td>
                                <td class="text-center text-success fw-bold"><?php echo (int)$row['present_days']; ?></td>
                                <td class="text-center text-warning fw-bold"><?php echo (int)$row['late_days']; ?></td>
                                <td class="text-center text-danger fw-bold"><?php echo (int)$row['absent_days']; ?></td>
                                <td class="text-end fw-bold text-primary"><?php echo number_format($ratio, 1); ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php elseif ($type === 'grades'): ?>
            <table class="table table-bordered align-middle">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>Admission ID</th>
                        <th>Student Name</th>
                        <th>Subject</th>
                        <th class="text-end">Score</th>
                        <th class="text-end">Max</th>
                        <th class="text-end">Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dataset)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No marks recorded for this exam and class.</td></tr>
                    <?php else: ?>
                        <?php foreach ($dataset as $row):
                            $g = calculate_grade((float)$row['marks_obtained'], (float)$row['max_marks']);
                        ?>
                            <tr>
                                <td class="font-monospace"><?php echo e($row['admission_no']); ?></td>
                                <td class="fw-semibold"><?php echo e($row['student_name']); ?></td>
                                <td><?php echo e($row['subject_code'] . ' - ' . $row['subject_name']); ?></td>
                                <td class="text-end fw-bold"><?php echo number_format((float)$row['marks_obtained'], 2); ?></td>
                                <td class="text-end text-muted"><?php echo number_format((float)$row['max_marks'], 2); ?></td>
                                <td class="text-end fw-bold text-<?php echo e($g['badge']); ?>"><?php echo e($g['letter'] . ' - ' . $g['label']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>