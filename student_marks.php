<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get student internal marks
$query = "SELECT im.*, c.course_name 
          FROM internal_marks im 
          JOIN courses c ON im.course_id = c.id 
          WHERE im.student_id = :student_id 
          ORDER BY im.exam_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $_SESSION['student_id']);
$stmt->execute();
$marks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate overall performance
$total_marks = 0;
$obtained_marks = 0;
foreach($marks as $mark) {
    $total_marks += $mark['total_marks'];
    $obtained_marks += $mark['marks_obtained'];
}
$overall_percentage = $total_marks > 0 ? ($obtained_marks / $total_marks) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Internal Marks - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/student_sidebar.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'student_sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Internal Marks</h3>
                    <a href="student_dashboard.php" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <!-- Performance Summary -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card text-center bg-success text-white">
                            <div class="card-body">
                                <h1 class="display-4"><?php echo count($marks); ?></h1>
                                <p class="card-text">Exams Taken</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center bg-info text-white">
                            <div class="card-body">
                                <h1 class="display-4"><?php echo number_format($overall_percentage, 1); ?>%</h1>
                                <p class="card-text">Overall Percentage</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center bg-warning text-white">
                            <div class="card-body">
                                <h1 class="display-4"><?php echo $obtained_marks . '/' . $total_marks; ?></h1>
                                <p class="card-text">Total Marks</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Marks Table -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Marks Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Exam Date</th>
                                        <th>Course</th>
                                        <th>Subject</th>
                                        <th>Marks Obtained</th>
                                        <th>Total Marks</th>
                                        <th>Percentage</th>
                                        <th>Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($marks as $mark): 
                                        $percentage = ($mark['marks_obtained'] / $mark['total_marks']) * 100;
                                        $grade = getGrade($percentage);
                                    ?>
                                    <tr>
                                        <td><?php echo date('d-M-Y', strtotime($mark['exam_date'])); ?></td>
                                        <td><?php echo $mark['course_name']; ?></td>
                                        <td><?php echo $mark['subject']; ?></td>
                                        <td><?php echo $mark['marks_obtained']; ?></td>
                                        <td><?php echo $mark['total_marks']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo getPercentageColor($percentage); ?>">
                                                <?php echo number_format($percentage, 2); ?>%
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo getGradeColor($grade); ?>">
                                                <?php echo $grade; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Performance Chart Placeholder -->
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-line"></i> Performance Trend</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center py-4">
                            <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Performance chart will be displayed here</p>
                            <small class="text-muted">(Chart integration requires additional setup)</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Helper functions for grades and colors
function getGrade($percentage) {
    if ($percentage >= 90) return 'A+';
    if ($percentage >= 80) return 'A';
    if ($percentage >= 70) return 'B+';
    if ($percentage >= 60) return 'B';
    if ($percentage >= 50) return 'C';
    if ($percentage >= 40) return 'D';
    return 'F';
}

function getPercentageColor($percentage) {
    if ($percentage >= 75) return 'success';
    if ($percentage >= 60) return 'info';
    if ($percentage >= 40) return 'warning';
    return 'danger';
}

function getGradeColor($grade) {
    switch($grade) {
        case 'A+': case 'A': return 'success';
        case 'B+': case 'B': return 'info';
        case 'C': return 'warning';
        case 'D': return 'warning';
        default: return 'danger';
    }
}
?>