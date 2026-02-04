<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    http_response_code(403);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

// In a real application, you might want to save progress to database
// For now, we'll just return success

header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>