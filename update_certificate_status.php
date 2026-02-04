<?php
session_start();
require_once 'config/database.php';

if(!isset($_SESSION['student_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if(isset($_GET['certificate_id']) && isset($_GET['ajax'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $certificate_id = $_GET['certificate_id'];
    
    $query = "UPDATE certificates SET status = 'downloaded', download_date = NOW() WHERE id = :id AND student_id = :student_id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $certificate_id, ':student_id' => $_SESSION['student_id']])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database update failed']);
    }
    exit();
}
?>