<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get student attendance
$query = "SELECT a.*, c.course_name 
          FROM attendance a 
          JOIN courses c ON a.course_id = c.id 
          WHERE a.student_id = :student_id 
          ORDER BY a.attendance_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $_SESSION['student_id']);
$stmt->execute();
$attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate attendance statistics
$total_classes = count($attendance);
$present_count = 0;
foreach($attendance as $record) {
    if($record['status'] == 'present') {
        $present_count++;
    }
}
$attendance_percentage = $total_classes > 0 ? ($present_count / $total_classes) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - NSVT®-AEC</title>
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
                    <h3>My Attendance</h3>
                    <a href="student_dashboard.php" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <!-- Attendance Summary -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h1 class="display-4 text-success"><?php echo $present_count; ?></h1>
                                <p class="card-text">Present Days</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h1 class="display-4 text-danger"><?php echo $total_classes - $present_count; ?></h1>
                                <p class="card-text">Absent Days</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h1 class="display-4 text-primary"><?php echo number_format($attendance_percentage, 1); ?>%</h1>
                                <p class="card-text">Attendance Percentage</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Attendance Progress</h5>
                    </div>
                    <div class="card-body">
                        <div class="progress" style="height: 25px;">
                            <div class="progress-bar bg-success" role="progressbar" 
                                 style="width: <?php echo $attendance_percentage; ?>%" 
                                 aria-valuenow="<?php echo $attendance_percentage; ?>" 
                                 aria-valuemin="0" aria-valuemax="100">
                                <?php echo number_format($attendance_percentage, 1); ?>%
                            </div>
                        </div>
                        <small class="text-muted mt-2 d-block">
                            Minimum required attendance: 75%
                        </small>
                    </div>
                </div>

                <!-- Attendance Records -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Attendance History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Course</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($attendance as $record): ?>
                                    <tr>
                                        <td><?php echo date('d-M-Y', strtotime($record['attendance_date'])); ?></td>
                                        <td><?php echo $record['course_name']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $record['status'] == 'present' ? 'success' : 'danger'; ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if($record['status'] == 'present'): ?>
                                                <span class="text-success">On Time</span>
                                            <?php else: ?>
                                                <span class="text-danger">Absent</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>