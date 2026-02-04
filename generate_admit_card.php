<?php
// ALWAYS start with this
require_once 'config/session.php';

if(!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

if($_POST) {
    $student_id = $_POST['student_id'];
    $exam_id = $_POST['exam_id'];
    $exam_venue = $_POST['exam_venue'];
    $exam_time = $_POST['exam_time'];
    
    $query = "INSERT INTO admit_cards (student_id, exam_id, issue_date, exam_venue, exam_time, status) 
              VALUES (:student_id, :exam_id, CURDATE(), :exam_venue, :exam_time, 'generated')";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':student_id' => $student_id,
        ':exam_id' => $exam_id,
        ':exam_venue' => $exam_venue,
        ':exam_time' => $exam_time
    ])) {
        $_SESSION['success'] = "Admit card generated successfully!";
    } else {
        $_SESSION['error'] = "Failed to generate admit card!";
    }
    
    header("Location: download_admit_card.php");
    exit();
}
?>