<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    http_response_code(403);
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$exam_id = $_GET['exam_id'];
$question_number = $_GET['question'];

$query = "SELECT * FROM exam_questions WHERE exam_id = :exam_id AND question_number = :qno";
$stmt = $db->prepare($query);
$stmt->bindParam(':exam_id', $exam_id);
$stmt->bindParam(':qno', $question_number);
$stmt->execute();

$question = $stmt->fetch(PDO::FETCH_ASSOC);

if($question) {
    header('Content-Type: application/json');
    echo json_encode($question);
} else {
    http_response_code(404);
}
?>